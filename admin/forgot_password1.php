<?php
include('../patients/connectiondb.php');
session_start();

$error = '';
$success = '';

if (!isset($_SESSION['admin_id'])) {
    $error = "Please initiate password reset from the login page!";
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $admin_id = $_SESSION['admin_id'];

    if ($new_password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($new_password) < 8) {
        $error = "Password must be at least 8 characters long!";
    } else {
        if ($conn) {

            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admin_users SET password = ? WHERE id = ?");
            if ($stmt === false) {
                die("Error preparing statement: " . $conn->error);
            }

            $stmt->bind_param("si", $hashed_password, $admin_id);
            if ($stmt->execute()) {
                $success = "Password reset successfully! <a href='login.php' class='text-blue-600 font-semibold hover:underline'>Return to login</a>";
                session_destroy();
            } else {
                $error = "Error updating password: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = "Database connection failed!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/myappointment-responsive.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
    
        * { box-sizing: border-box; }
        @media (max-width: 640px) { nav { flex-wrap: wrap; gap: 10px; } nav > div:last-child { display:flex; flex-wrap:wrap; gap:10px; } body > div.bg-white { width:calc(100% - 24px); padding:24px !important; } }
    </style>
</head>
<body class="flex justify-center items-center min-h-screen bg-gradient-to-br from-slate-100 to-white">
    <nav class="bg-blue-600 p-4 text-white flex justify-between items-center fixed top-0 w-full z-10 shadow-md">
        <div class="flex items-center">
            <a href="../patients/index.php" class="text-xl font-bold mr-4 flex items-center">
                <i class="fa-solid fa-briefcase-medical text-2xl mr-2"></i> MyAppointment
            </a>
        </div>
        <div>
            <a href="../patients/index.php" class="mr-4 hover:text-blue-200">Home</a>
            <a href="login.php" class="mr-4 hover:text-blue-200">Login</a>
            <a class="mr-4 text-gray-400 cursor-not-allowed pointer-events-none">Register</a>
            <button class="bg-gray-300 text-gray-600 py-2 px-4 rounded-md font-semibold cursor-not-allowed" disabled>
                Book Appointment
            </button>
        </div>
    </nav>

    <div class="bg-white p-10 rounded-2xl shadow-xl w-full max-w-md mt-16">
        <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>
        <h2 class="text-3xl font-extrabold text-blue-600 mb-6 text-center">Reset Password</h2>
        <form method="POST" class="space-y-5">
            <input type="password" name="new_password" placeholder="New Password" required
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            <input type="password" name="confirm_password" placeholder="Confirm New Password" required
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                Reset Password
            </button>
            <p class="text-center text-gray-600">
                Back to <a href="login.php" class="text-blue-600 font-semibold hover:underline">Login</a>
            </p>
        </form>
        <?php if (!empty($error)): ?>
            <p class="mt-4 text-red-600 font-semibold text-center"><?php echo $error; ?></p>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <p class="mt-4 text-green-600 font-semibold text-center"><?php echo $success; ?></p>
        <?php endif; ?>
    </div>
</body>
</html>