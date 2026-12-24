<?php
session_start();
require_once 'connectiondb.php';

if (!isset($_SESSION['user_id'])) { 
    http_response_code(403);
    exit('Unauthorized');
}

$appointment_id = intval($_GET['id'] ?? 0);

if ($appointment_id > 0) {
    $stmt = $conn->prepare("SELECT comment FROM comments WHERE appointment_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $comment = $row['comment'] ?? 'No comment available.';
    $stmt->close();
} else {
    $comment = 'Invalid appointment ID.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor's Comment | MyAppointment</title>
    <meta name="theme-color" content="#0b1730">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/myappointment-responsive.css">
</head>
<body class="bg-slate-50 p-4 sm:p-6">
    <div class="max-w-4xl mx-auto">
        <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>

        <h1 class="text-2xl font-bold text-gray-800 mb-6">Doctor's Comment</h1>
        <div class="bg-white rounded-lg shadow-md p-6">
            <p class="text-gray-700"><?= htmlspecialchars($comment) ?></p>
            <a href="dash.php?page=notifications" class="mt-4 inline-block bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded text-sm">Back to Notifications</a>
        </div>
    </div>
</body>
</html>

<?php
$conn->close();
?>