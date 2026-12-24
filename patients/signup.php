<?php
include 'connectiondb.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';
require '../PHPMailer/src/Exception.php';

$error = "";
$success = "";
date_default_timezone_set('Asia/Kathmandu');
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    $sql = "SELECT id FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $error = "Email already registered!";
    } else {
        $otp = sprintf("%06d", mt_rand(100000, 999999));
        $expires = date("Y-m-d H:i:s", strtotime('+10 minutes'));

        $sql = "INSERT INTO otps (email, otp, expires) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $email, $otp, $expires);
        if ($stmt->execute()) {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = getenv('SMTP_USERNAME') ?: '';
                $mail->Password = getenv('SMTP_PASSWORD') ?: '';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->setFrom('clinicproject12@gmail.com', 'MyAppointment');
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'MyAppointment - Email Verification OTP';
                $mail->Body = "Hello " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ",<br><br>Your MyAppointment verification code is: <strong>$otp</strong><br><br>This code will expire in 10 minutes.<br><br>Regards,<br>MyAppointment Team";

                $mail->send();
                file_put_contents('debug.log', "OTP sent to $email at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);

                $_SESSION['signup_data'] = [
                    'name' => $name,
                    'gender' => $gender,
                    'email' => $email,
                    'phone' => $phone,
                    'password' => $password
                ];
                header("Location: verify_otp.php");
                exit();
            } catch (Exception $e) {
                $error = "Failed to send OTP. Please try again later.";
                file_put_contents('debug.log', "Email error: " . $mail->ErrorInfo . "\n", FILE_APPEND);
                $sql = "DELETE FROM otps WHERE email = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $email);
                $stmt->execute();
            }
        } else {
            $error = "Failed to store verification code. Please try again.";
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b1730">
    <title>Create Account | MyAppointment</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/myappointment-responsive.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #f3f6fc; color: #17233d; }
        .topbar { background: #0b1730; color: white; }
        .brand-mark { width: 38px; height: 38px; display: inline-grid; place-items: center; border-radius: 12px; background: #2563eb; }
        .page-wrap { min-height: calc(100vh - 72px); display: grid; place-items: center; padding: 42px 18px; }
        .signup-card { width: min(100%, 560px); background: white; border: 1px solid #e4eaf4; border-radius: 22px; padding: clamp(22px, 5vw, 38px); box-shadow: 0 18px 55px rgba(20, 42, 80, .09); }
        .field { width: 100%; border: 1px solid #d7dfeb; border-radius: 10px; padding: 12px 14px; background: #fff; color: #17233d; outline: none; }
        .field:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
        .primary-btn { width: 100%; border: 0; border-radius: 10px; padding: 13px 18px; background: #2563eb; color: white; font-weight: 700; cursor: pointer; }
        .primary-btn:hover { background: #1d4ed8; }
        .muted { color: #64748b; }
        @media (max-width: 520px) { .page-wrap { padding: 24px 12px; } .signup-card { border-radius: 16px; } }
    </style>
</head>
<body>
    <header class="topbar">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4">
            <a href="../index.php" class="flex items-center gap-3 text-lg font-bold text-white no-underline">
                <span class="brand-mark"><i class="fa-solid fa-calendar-check"></i></span>
                <span>MyAppointment</span>
            </a>
            <div class="flex items-center gap-5 text-sm font-semibold">
                <a href="../index.php" class="text-slate-200 hover:text-white no-underline">Home</a>
                <a href="login.php" class="text-slate-200 hover:text-white no-underline">Log in</a>
            </div>
        </nav>
    </header>

    <main class="page-wrap">
        <section class="signup-card">
        <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>

            <div class="mb-7 text-center">
                <div class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-2xl bg-blue-50 text-2xl text-blue-600">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <p class="mb-2 text-sm font-bold uppercase tracking-wider text-blue-600">Get started</p>
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Create your account</h1>
                <p class="muted mt-2 text-sm">Register to book and manage your appointments.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" id="signupForm" class="space-y-4">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-semibold text-slate-700">Full name</label>
                    <input class="field" type="text" id="name" name="name" autocomplete="name" required>
                    <small class="mt-1 hidden text-xs text-red-600" id="nameError">Please enter your name.</small>
                </div>

                <fieldset>
                    <legend class="mb-2 block text-sm font-semibold text-slate-700">Gender</legend>
                    <div class="flex flex-wrap gap-6">
                        <label class="flex items-center gap-2 text-sm text-slate-700"><input type="radio" id="male" name="gender" value="Male" required> Male</label>
                        <label class="flex items-center gap-2 text-sm text-slate-700"><input type="radio" id="female" name="gender" value="Female"> Female</label>
                    </div>
                </fieldset>

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">Email address</label>
                    <input class="field" type="email" id="email" name="email" autocomplete="email" required>
                    <small class="mt-1 hidden text-xs text-red-600" id="emailError">Enter a valid email address.</small>
                </div>

                <div>
                    <label for="phone" class="mb-1.5 block text-sm font-semibold text-slate-700">Phone number</label>
                    <input class="field" type="tel" id="phone" name="phone" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" autocomplete="tel" required>
                    <small class="mt-1 hidden text-xs text-red-600" id="phoneError">Phone number must contain exactly 10 digits.</small>
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-700">Password</label>
                    <input class="field" type="password" id="password" name="password" autocomplete="new-password" required>
                    <small class="mt-1 hidden text-xs text-red-600" id="passwordError">Use at least 6 characters and include one special character (@, #, %, _).</small>
                </div>

                <button type="submit" class="primary-btn">Create account <i class="fa-solid fa-arrow-right ml-2"></i></button>
            </form>

            <p class="muted mt-6 text-center text-sm">Already have an account? <a href="login.php" class="font-bold text-blue-600 hover:text-blue-800">Log in</a></p>
            <p class="mt-5 text-center text-xs text-slate-400"><i class="fa-solid fa-lock mr-1"></i> Your information is used to manage your appointments.</p>
        </section>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="all.js"></script>
</body>
</html>