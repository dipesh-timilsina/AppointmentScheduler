<?php
session_start();

ini_set('display_errors', 1);
error_reporting(E_ALL);

$merchant_id = "EPAYTEST";
$secret_key = "8gBm/:&EnhH.1/q"; 

file_put_contents('esewa_log.txt', "\n\n" . date('Y-m-d H:i:s') . " - Payment Notification Received\n", FILE_APPEND);
file_put_contents('esewa_log.txt', "GET: " . print_r($_GET, true) . "\n", FILE_APPEND);
file_put_contents('esewa_log.txt', "POST: " . print_r($_POST, true) . "\n", FILE_APPEND);

function verifyEsewaSignature($data, $secretKey) {
    if (!isset($data['signed_field_names'])) {
        throw new Exception("Missing signed_field_names in response");
    }

    $fields = explode(',', $data['signed_field_names']);
    $signatureData = "";
    
    foreach($fields as $field) {
        if (!isset($data[$field])) {
            throw new Exception("Missing required field: $field");
        }
        $signatureData .= $field . "=" . $data[$field] . ",";
    }
    
    $signatureData = rtrim($signatureData, ",");
    file_put_contents('esewa_log.txt', "Signature Base: $signatureData\n", FILE_APPEND);
    
    return base64_encode(hash_hmac('sha256', $signatureData, $secretKey, true));
}

try {
    $input_data = !empty($_POST) ? $_POST : $_GET;
    
    if (empty($input_data)) {
        throw new Exception("No payment data received");
    }

    if (isset($input_data['data'])) {
        $decoded = base64_decode($input_data['data']);
        $input_data = json_decode($decoded, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON data received");
        }
    }

    file_put_contents('esewa_log.txt', "Processing Data: " . print_r($input_data, true) . "\n", FILE_APPEND);

    // Required parameters
    $required_params = ['total_amount', 'transaction_uuid', 'product_code', 'signature', 'signed_field_names'];
    foreach ($required_params as $param) {
        if (!isset($input_data[$param])) {
            throw new Exception("Missing required parameter: $param");
        }
    }

    // Verify signature
    $generated_signature = verifyEsewaSignature($input_data, $secret_key);
    file_put_contents('esewa_log.txt', "Generated Sig: $generated_signature\nReceived Sig: {$input_data['signature']}\n", FILE_APPEND);

    if ($generated_signature !== $input_data['signature']) {
        throw new Exception("Signature verification failed");
    }

    // Database operations
    include('patients/connectiondb.php');
    // Validate session data
    $required_session = ['user_id', 'doctor', 'appointment_date', 'appointment_time', 'procedure_name'];
    foreach ($required_session as $field) {
        if (!isset($_SESSION[$field])) {
            throw new Exception("Missing session data: $field");
        }
    }

    // Insert appointment
$converted_time = date("H:i:s", strtotime($_SESSION['appointment_time']));

$stmt = $conn->prepare("INSERT INTO booked_appointments 
    (user_id, doctor, appointment_date, appointment_time, procedure_name, status, paid) 
    VALUES (?, ?, ?, ?, ?, 'Pending', 1)");

$stmt->bind_param("issss", 
    $_SESSION['user_id'], 
    $_SESSION['doctor'], 
    $_SESSION['appointment_date'], 
    $converted_time,  
    $_SESSION['procedure_name']
);

    
    if (!$stmt->execute()) {
        throw new Exception("Database error: " . $conn->error);
    }
    $stmt->close();

    foreach ($required_session as $field) {
        if ($field !== 'user_id') {
            unset($_SESSION[$field]);
        }
    }

  header("Location: patients/dash.php?payment=success&txn=" . urlencode($input_data['transaction_uuid']));

    exit();

} catch (Exception $e) {
    
    $error_msg = date('Y-m-d H:i:s') . " - ERROR: " . $e->getMessage() . "\n";
    $error_msg .= "Input Data: " . print_r($input_data ?? [], true) . "\n";
    $error_msg .= "Session Data: " . print_r($_SESSION, true) . "\n";
    file_put_contents('esewa_errors.log', $error_msg, FILE_APPEND);
    

    http_response_code(400);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="theme-color" content="#0b1730">
        <title>Payment Error | MyAppointment</title>
        <link rel="stylesheet" href="assets/myappointment-responsive.css">
        <style>
            body { font-family: system-ui, sans-serif; line-height: 1.6; max-width: 600px; width: calc(100% - 28px); margin: 40px auto; padding: 20px; color:#17233d; }
            .error-box { border: 1px solid #fecaca; background: #fef2f2; padding: clamp(18px,4vw,28px); border-radius: 16px; overflow-wrap:anywhere; }
        </style>
    </head>
    <body>
        <div class="error-box">
            <div class="stagezero-credit"><img src="assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>
            <h2>Payment Processing Error</h2>
            <p>We encountered an issue processing your payment. Please try again.</p>
            <p>Reference: <?= htmlspecialchars($input_data['transaction_uuid'] ?? 'N/A') ?></p>
            <?php if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false): ?>
                <hr>
                <small>Debug: <?= htmlspecialchars($e->getMessage()) ?></small>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
}
?>