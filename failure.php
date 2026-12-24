<?php
session_start();
ini_set('display_errors', 0);
error_reporting(E_ALL);

file_put_contents('esewa_failures.log', date('Y-m-d H:i:s') . " - Payment failed: " . print_r($_POST, true) . PHP_EOL, FILE_APPEND);
$transactionId = htmlspecialchars($_POST['transaction_uuid'] ?? '', ENT_QUOTES, 'UTF-8');
$failureMessage = trim($_POST['failure_message'] ?? '');
$displayMessage = $failureMessage !== '' ? htmlspecialchars($failureMessage, ENT_QUOTES, 'UTF-8') : 'Your payment could not be processed at this time. Please try again.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b1730">
    <title>Payment Failed | MyAppointment</title>
    <link rel="stylesheet" href="assets/myappointment-responsive.css">
    <style>
        * { box-sizing: border-box; }
        body { margin:0; min-height:100vh; padding:24px 14px; display:grid; place-items:center; background:#f3f6fc; color:#17233d; font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif; }
        .result-card { width:min(100%,520px); padding:clamp(24px,5vw,40px); background:#fff; border:1px solid #e4eaf4; border-radius:22px; box-shadow:0 18px 55px rgba(20,42,80,.09); text-align:center; }
        .result-icon { width:64px;height:64px;margin:0 auto 20px;display:grid;place-items:center;border-radius:18px;background:#fef2f2;color:#dc2626;font-size:28px; }
        .retry-btn { display:inline-flex;align-items:center;justify-content:center;gap:9px;width:100%;min-height:48px;margin-top:22px;padding:12px 18px;border-radius:10px;background:#2563eb;color:#fff;text-decoration:none;font-weight:700; }
        .retry-btn:hover { background:#1d4ed8; }
        .info { margin-top:18px;padding:14px;border:1px solid #fee2e2;border-radius:12px;background:#fef2f2;color:#991b1b;overflow-wrap:anywhere; }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>
<body>
    <main class="result-card">
        <div class="stagezero-credit"><img src="assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>
        <div class="result-icon"><i class="fa-solid fa-circle-xmark"></i></div>
        <p class="text-sm font-bold uppercase tracking-wider text-red-600">Payment unsuccessful</p>
        <h1 style="font-size:clamp(1.6rem,5vw,2rem);font-weight:800;margin:8px 0 0;">Payment failed</h1>
        <div class="info"><p><?php echo $displayMessage; ?></p>
            <?php if ($transactionId !== ''): ?><p class="mt-2 text-sm"><strong>Transaction ID:</strong> <?php echo $transactionId; ?></p><?php endif; ?>
        </div>
        <p style="margin-top:18px;color:#64748b;font-size:14px;">Your appointment has not been confirmed by this payment attempt.</p>
        <a href="patients/appoint.php" class="retry-btn"><i class="fa-solid fa-rotate-right"></i> Return to booking</a>
        <a href="patients/dash.php" style="display:inline-block;margin-top:14px;color:#2563eb;font-size:14px;font-weight:600;text-decoration:none;">Go to my dashboard</a>
        <p style="margin-top:28px;color:#94a3b8;font-size:12px;">&copy; <?php echo date('Y'); ?> MyAppointment</p>
    </main>
</body>
</html>