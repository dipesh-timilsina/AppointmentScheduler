<?php
session_start();

$_SESSION['doctor'] = $_POST['doctor'] ?? '';
$_SESSION['appointment_date'] = $_POST['appointment_date'] ?? '';
$_SESSION['appointment_time'] = $_POST['selected_time'] ?? '';
$_SESSION['procedure_name'] = $_POST['procedure'] ?? '';
$_SESSION['payment_method'] = $_POST['payment_method'] ?? '';
$_SESSION['amount'] = $_POST['amount'] ?? '';

function generateSignature($data, $secretKey) {
    $signatureData = "";
    foreach($data['signed_field_names'] as $field) {
        $signatureData .= $field . "=" . $data[$field] . ",";
    }
    $signatureData = rtrim($signatureData, ",");
    return base64_encode(hash_hmac('sha256', $signatureData, $secretKey, true));
}

$merchantId = "EPAYTEST";
$secretKey = "8gBm/:&EnhH.1/q";

$paymentData = [
    'amount' => '750',
    'tax_amount' => '0',
    'total_amount' => '750',
    'transaction_uuid' => 'TEST-' . uniqid(),
    'product_code' => 'EPAYTEST',
    'product_service_charge' => '0',
    'product_delivery_charge' => '0',
    'success_url' => 'http://localhost/project_appointment/success.php',
    'failure_url' => 'http://localhost/project_appointment/failure.php',
    'signed_field_names' => 'total_amount,transaction_uuid,product_code',
];

$paymentData['signature'] = generateSignature([
    'total_amount' => $paymentData['total_amount'],
    'transaction_uuid' => $paymentData['transaction_uuid'],
    'product_code' => $paymentData['product_code'],
    'signed_field_names' => explode(',', $paymentData['signed_field_names'])
], $secretKey);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b1730">
    <title>Redirecting to eSewa | MyAppointment</title>
    <style>body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:#f3f6fc;color:#17233d;font-family:system-ui,sans-serif;text-align:center}.redirect-card{width:min(100%,420px);padding:32px 24px;background:#fff;border:1px solid #e4eaf4;border-radius:18px;box-shadow:0 18px 55px rgba(20,42,80,.09)}.spinner{width:34px;height:34px;margin:0 auto 16px;border:3px solid #dbeafe;border-top-color:#2563eb;border-radius:50%;animation:spin .8s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}@media(prefers-reduced-motion:reduce){.spinner{animation:none}}</style>
    <link rel="stylesheet" href="assets/myappointment-responsive.css">
</head>
<body>
    <main class="redirect-card"><div class="stagezero-credit"><img src="assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div><div class="spinner" aria-hidden="true"></div><h1 style="font-size:20px;font-weight:800">Redirecting to eSewa</h1><p style="color:#64748b;font-size:14px">Please wait while we securely redirect you to the payment gateway.</p><noscript><p>Please enable JavaScript to continue with payment.</p></noscript></main>
    <form id="esewaForm" action="https://rc-epay.esewa.com.np/api/epay/main/v2/form" method="POST">
        <input type="hidden" name="amount" value="<?= $paymentData['amount'] ?>">
        <input type="hidden" name="tax_amount" value="<?= $paymentData['tax_amount'] ?>">
        <input type="hidden" name="total_amount" value="<?= $paymentData['total_amount'] ?>">
        <input type="hidden" name="transaction_uuid" value="<?= $paymentData['transaction_uuid'] ?>">
        <input type="hidden" name="product_code" value="<?= $paymentData['product_code'] ?>">
        <input type="hidden" name="product_service_charge" value="<?= $paymentData['product_service_charge'] ?>">
        <input type="hidden" name="product_delivery_charge" value="<?= $paymentData['product_delivery_charge'] ?>">
        <input type="hidden" name="success_url" value="<?= $paymentData['success_url'] ?>">
        <input type="hidden" name="failure_url" value="<?= $paymentData['failure_url'] ?>">
        <input type="hidden" name="signed_field_names" value="<?= $paymentData['signed_field_names'] ?>">
        <input type="hidden" name="signature" value="<?= $paymentData['signature'] ?>">
    </form>

    <script>
        document.getElementById("esewaForm").submit();
    </script>
</body>
</html>
