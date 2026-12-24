<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';
require_once '../PHPMailer/src/Exception.php';
require_once 'connectiondb.php';

date_default_timezone_set('Asia/Kathmandu');
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        if (!$stmt) {
            error_log('MyAppointment password reset lookup prepare failed: ' . $conn->error);
            $error = 'We could not process your request right now. Please try again later.';
        } else {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            // Use a generic response so the page does not reveal whether an email is registered.
            $success = 'If an account exists for that email, a password reset link will be sent shortly.';

            if ($user) {
                $userId = (int)$user['id'];
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + 3600);

                $insert = $conn->prepare("INSERT INTO password_resets (user_id, token, expires) VALUES (?, ?, ?)");
                if ($insert) {
                    $insert->bind_param('iss', $userId, $token, $expires);
                    if ($insert->execute()) {
                        $mail = new PHPMailer(true);
                        try {
                            $smtpUsername = getenv('SMTP_USERNAME') ?: '';
                            $smtpPassword = getenv('SMTP_PASSWORD') ?: '';
                            if ($smtpUsername === '' || $smtpPassword === '') {
                                throw new Exception('SMTP environment variables are not configured.');
                            }

                            $mail->isSMTP();
                            $mail->Host = 'smtp.gmail.com';
                            $mail->SMTPAuth = true;
                            $mail->Username = $smtpUsername;
                            $mail->Password = $smtpPassword;
                            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                            $mail->Port = 587;
                            $mail->setFrom($smtpUsername, 'MyAppointment');
                            $mail->addAddress($email);

                            $baseUrl = getenv('APP_BASE_URL');
                            if (!$baseUrl) {
                                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
                                $baseUrl = $scheme . ($_SERVER['HTTP_HOST'] ?? '');
                            }
                            $resetLink = rtrim($baseUrl, '/') . '/patients/reset_password.php?token=' . urlencode($token);

                            $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');
                            $mail->isHTML(true);
                            $mail->Subject = 'MyAppointment - Password Reset';
                            $mail->Body = "Hello,<br><br>We received a request to reset your MyAppointment password. <a href=\"{$safeLink}\">Reset your password</a>.<br><br>This link expires in one hour. If you did not request this, you can ignore this email.<br><br>Regards,<br>MyAppointment Team";
                            $mail->AltBody = "Reset your MyAppointment password using this link: {$resetLink}. This link expires in one hour.";
                            $mail->send();
                        } catch (Throwable $exception) {
                            error_log('MyAppointment password reset email failed: ' . $exception->getMessage());
                            $delete = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
                            if ($delete) {
                                $delete->bind_param('s', $token);
                                $delete->execute();
                                $delete->close();
                            }
                            $success = 'If an account exists for that email, a password reset link will be sent shortly.';
                        }
                    } else {
                        error_log('MyAppointment password reset token insert failed: ' . $insert->error);
                        $error = 'We could not process your request right now. Please try again later.';
                    }
                    $insert->close();
                } else {
                    error_log('MyAppointment password reset insert prepare failed: ' . $conn->error);
                    $error = 'We could not process your request right now. Please try again later.';
                }
            }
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
    <title>Forgot Password | MyAppointment</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/myappointment-responsive.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #f3f6fc; color: #17233d; }
        .topbar { background: #0b1730; color: #fff; }
        .brand-mark { width: 38px; height: 38px; display: inline-grid; place-items: center; border-radius: 12px; background: #2563eb; }
        .page-wrap { min-height: calc(100vh - 72px); display: grid; place-items: center; padding: 36px 16px; }
        .auth-card { width: min(100%, 470px); background: #fff; border: 1px solid #e4eaf4; border-radius: 22px; padding: clamp(24px, 5vw, 40px); box-shadow: 0 18px 55px rgba(20,42,80,.09); }
        .field { width: 100%; min-height: 48px; border: 1px solid #d7dfeb; border-radius: 10px; padding: 12px 14px; outline: none; }
        .field:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
        .primary-btn { width: 100%; border: 0; border-radius: 10px; padding: 13px 18px; background: #2563eb; color: #fff; font-weight: 700; cursor: pointer; }
        .primary-btn:hover { background: #1d4ed8; }
        @media(max-width:520px) { .page-wrap { padding: 22px 12px; } .auth-card { border-radius: 16px; } }
    </style>
</head>
<body>
<header class="topbar">
    <nav class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 py-4">
        <a href="../index.php" class="flex items-center gap-3 text-lg font-bold text-white no-underline">
            <span class="brand-mark"><i class="fa-solid fa-calendar-check"></i></span><span>MyAppointment</span>
        </a>
        <div class="flex items-center gap-4 text-sm font-semibold">
            <a href="../index.php" class="text-slate-200 hover:text-white no-underline">Home</a>
            <a href="login.php" class="text-slate-200 hover:text-white no-underline">Log in</a>
        </div>
    </nav>
</header>
<main class="page-wrap">
    <section class="auth-card">
        <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>

        <div class="mb-7 text-center">
            <div class="mx-auto mb-5 grid h-16 w-16 place-items-center rounded-2xl bg-blue-50 text-2xl text-blue-600"><i class="fa-solid fa-key"></i></div>
            <p class="mb-2 text-sm font-bold uppercase tracking-wider text-blue-600">Account recovery</p>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Forgot password?</h1>
            <p class="mt-3 text-sm leading-6 text-slate-500">Enter your registered email address and we'll send a secure reset link if an account exists.</p>
        </div>
        <?php if ($error !== ''): ?>
            <div role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div role="status" class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <form method="POST" class="space-y-5">
            <div>
                <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email address</label>
                <input class="field" type="email" id="email" name="email" autocomplete="email" placeholder="you@example.com" required>
            </div>
            <button type="submit" class="primary-btn">Send reset link <i class="fa-solid fa-arrow-right ml-2"></i></button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-500">Remembered your password? <a href="login.php" class="font-bold text-blue-600 hover:text-blue-800">Log in</a></p>
    </section>
</main>
</body>
</html>