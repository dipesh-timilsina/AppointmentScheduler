<?php
session_start();
date_default_timezone_set('Asia/Kathmandu');

if (!isset($_SESSION['signup_data']) || !is_array($_SESSION['signup_data'])) {
    header("Location: signup.php");
    exit();
}

require_once 'connectiondb.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enteredOtp = trim($_POST['otp'] ?? '');
    $signup = $_SESSION['signup_data'];
    $email = trim($signup['email'] ?? '');

    if (!preg_match('/^[0-9]{6}$/', $enteredOtp)) {
        $error = 'Please enter the 6-digit verification code.';
    } else {
        $stmt = $conn->prepare("SELECT otp, expires FROM otps WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $otpRow = $result->fetch_assoc();
        $stmt->close();

        if (!$otpRow) {
            $error = 'Verification code not found. Please register again.';
        } elseif (strtotime($otpRow['expires']) < time()) {
            $error = 'This verification code has expired. Please register again.';
        } elseif (!hash_equals((string)$otpRow['otp'], $enteredOtp)) {
            $error = 'Incorrect verification code. Please try again.';
        } else {
            $name = trim($signup['name'] ?? '');
            $gender = $signup['gender'] ?? '';
            $phone = trim($signup['phone'] ?? '');
            $plainPassword = $signup['password'] ?? '';

            if ($name === '' || $email === '' || $phone === '' || $plainPassword === '') {
                $error = 'Your registration details are incomplete. Please register again.';
            } else {
                $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);
                $conn->begin_transaction();

                try {
                    $deleteOtp = $conn->prepare("DELETE FROM otps WHERE email = ?");
                    $deleteOtp->bind_param("s", $email);
                    $deleteOtp->execute();
                    $deleteOtp->close();

                    $insertUser = $conn->prepare("INSERT INTO users (name, email, phone, gender, password) VALUES (?, ?, ?, ?, ?)");
                    $insertUser->bind_param("sssss", $name, $email, $phone, $gender, $hashedPassword);
                    $insertUser->execute();
                    $insertUser->close();

                    $conn->commit();
                    unset($_SESSION['signup_data']);
                    header("Location: login.php?signup=success");
                    exit();
                } catch (Throwable $exception) {
                    $conn->rollback();
                    error_log("MyAppointment account creation failed: " . $exception->getMessage());
                    $error = 'We could not create your account. The email may already be registered. Please try logging in or register again.';
                }
            }
        }
    }
}

$conn->close();
$emailForDisplay = htmlspecialchars($_SESSION['signup_data']['email'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b1730">
    <title>Verify Email | MyAppointment</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/myappointment-responsive.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #f3f6fc; color: #17233d; }
        .topbar { background: #0b1730; color: #fff; }
        .brand-mark { width: 38px; height: 38px; display: inline-grid; place-items: center; border-radius: 12px; background: #2563eb; }
        .page-wrap { min-height: calc(100vh - 72px); display: grid; place-items: center; padding: 36px 16px; }
        .verify-card { width: min(100%, 470px); background: #fff; border: 1px solid #e4eaf4; border-radius: 22px; padding: clamp(24px, 5vw, 40px); box-shadow: 0 18px 55px rgba(20, 42, 80, .09); }
        .otp-input { width: 100%; border: 1px solid #d7dfeb; border-radius: 12px; padding: 15px; background: #fff; color: #17233d; outline: none; text-align: center; font-size: 1.5rem; font-weight: 700; letter-spacing: .55rem; }
        .otp-input:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
        .primary-btn { width: 100%; border: 0; border-radius: 10px; padding: 13px 18px; background: #2563eb; color: #fff; font-weight: 700; cursor: pointer; }
        .primary-btn:hover { background: #1d4ed8; }
        @media (max-width: 520px) { .page-wrap { padding: 22px 12px; } .verify-card { border-radius: 16px; } }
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
        <section class="verify-card">
        <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>

            <div class="mb-7 text-center">
                <div class="mx-auto mb-5 grid h-16 w-16 place-items-center rounded-2xl bg-blue-50 text-2xl text-blue-600">
                    <i class="fa-solid fa-envelope-circle-check"></i>
                </div>
                <p class="mb-2 text-sm font-bold uppercase tracking-wider text-blue-600">One last step</p>
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Verify your email</h1>
                <p class="mt-3 text-sm leading-6 text-slate-500">We sent a 6-digit verification code to</p>
                <p class="mt-1 break-all text-sm font-bold text-slate-800"><?php echo $emailForDisplay; ?></p>
            </div>

            <?php if ($error !== ''): ?>
                <div role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <div>
                    <label for="otp" class="mb-2 block text-sm font-semibold text-slate-700">Verification code</label>
                    <input class="otp-input" type="text" id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" minlength="6" placeholder="------" required autofocus>
                    <p class="mt-2 text-xs text-slate-400">The code is valid for 10 minutes.</p>
                </div>
                <button type="submit" class="primary-btn">Verify and create account <i class="fa-solid fa-arrow-right ml-2"></i></button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-500">Entered the wrong email? <a href="signup.php" class="font-bold text-blue-600 hover:text-blue-800">Register again</a></p>
            <p class="mt-5 text-center text-xs text-slate-400"><i class="fa-solid fa-shield-halved mr-1"></i> Your verification code is private. Never share it with anyone.</p>
        </section>
    </main>
    <script>
        const otpInput = document.getElementById('otp');
        otpInput.addEventListener('input', () => {
            otpInput.value = otpInput.value.replace(/\D/g, '').slice(0, 6);
        });
    </script>
</body>
</html>
