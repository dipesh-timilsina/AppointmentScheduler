<?php
require_once 'connectiondb.php';
date_default_timezone_set('Asia/Kathmandu');

$error = '';
$success = '';
$token = trim($_POST['token'] ?? $_GET['token'] ?? '');
$validReset = false;
$userId = null;

if ($token !== '' && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = $conn->prepare("SELECT user_id, expires FROM password_resets WHERE token = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $resetRecord = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($resetRecord && strtotime($resetRecord['expires']) >= time()) {
            $validReset = true;
            $userId = (int)$resetRecord['user_id'];
        } elseif ($resetRecord) {
            $delete = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
            if ($delete) {
                $delete->bind_param('s', $token);
                $delete->execute();
                $delete->close();
            }
            $error = 'This password reset link has expired. Please request a new one.';
        } else {
            $error = 'This password reset link is invalid or has already been used.';
        }
    } else {
        error_log('MyAppointment reset token lookup prepare failed: ' . $conn->error);
        $error = 'We could not verify this link. Please try again later.';
    }
} else {
    $error = 'This password reset link is invalid or missing.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validReset) {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $conn->begin_transaction();
        try {
            $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            if (!$update) {
                throw new RuntimeException('Could not prepare password update.');
            }
            $update->bind_param('si', $hashedPassword, $userId);
            $update->execute();
            if ($update->affected_rows < 0) {
                throw new RuntimeException('Password update failed.');
            }
            $update->close();

            $delete = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
            if (!$delete) {
                throw new RuntimeException('Could not prepare reset token deletion.');
            }
            $delete->bind_param('s', $token);
            $delete->execute();
            $delete->close();

            $conn->commit();
            $validReset = false;
            $success = 'Your password has been reset successfully. You can now log in.';
        } catch (Throwable $exception) {
            $conn->rollback();
            error_log('MyAppointment password reset failed: ' . $exception->getMessage());
            $error = 'We could not update your password. Please try again.';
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
    <title>Reset Password | MyAppointment</title>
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
        .password-wrap { position: relative; }
        .password-wrap input { padding-right: 48px; }
        .toggle-password { position: absolute; top: 50%; right: 16px; transform: translateY(-50%); color: #64748b; cursor: pointer; }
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
            <div class="mx-auto mb-5 grid h-16 w-16 place-items-center rounded-2xl bg-blue-50 text-2xl text-blue-600"><i class="fa-solid fa-lock"></i></div>
            <p class="mb-2 text-sm font-bold uppercase tracking-wider text-blue-600">Account security</p>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Set a new password</h1>
            <p class="mt-3 text-sm leading-6 text-slate-500">Choose a new password for your MyAppointment account.</p>
        </div>
        <?php if ($error !== ''): ?>
            <div role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div role="status" class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
            <a href="login.php" class="primary-btn mt-5 block text-center no-underline">Go to login</a>
        <?php elseif ($validReset): ?>
            <form method="POST" class="space-y-4" id="resetPasswordForm">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="password-wrap">
                    <label for="newPassword" class="mb-2 block text-sm font-semibold text-slate-700">New password</label>
                    <input class="field" type="password" name="new_password" id="newPassword" autocomplete="new-password" minlength="6" required>
                    <i class="fa-solid fa-eye toggle-password" data-target="newPassword" aria-label="Show password" role="button" tabindex="0"></i>
                </div>
                <div class="password-wrap">
                    <label for="confirmPassword" class="mb-2 block text-sm font-semibold text-slate-700">Confirm new password</label>
                    <input class="field" type="password" name="confirm_password" id="confirmPassword" autocomplete="new-password" minlength="6" required>
                    <i class="fa-solid fa-eye toggle-password" data-target="confirmPassword" aria-label="Show password" role="button" tabindex="0"></i>
                </div>
                <button type="submit" class="primary-btn">Update password <i class="fa-solid fa-arrow-right ml-2"></i></button>
            </form>
        <?php else: ?>
            <a href="forgot_password.php" class="primary-btn mt-5 block text-center no-underline">Request a new reset link</a>
        <?php endif; ?>
        <p class="mt-6 text-center text-sm text-slate-500">Remembered your password? <a href="login.php" class="font-bold text-blue-600 hover:text-blue-800">Log in</a></p>
    </section>
</main>
<script>
document.querySelectorAll('.toggle-password').forEach(function(toggle) {
    function flip() {
        const input = document.getElementById(toggle.dataset.target);
        if (!input) return;
        input.type = input.type === 'password' ? 'text' : 'password';
        toggle.classList.toggle('fa-eye');
        toggle.classList.toggle('fa-eye-slash');
    }
    toggle.addEventListener('click', flip);
    toggle.addEventListener('keydown', function(event) {
        if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); flip(); }
    });
});
</script>
</body>
</html>