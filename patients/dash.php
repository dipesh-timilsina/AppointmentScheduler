
<?php
session_start();
require_once 'connectiondb.php';

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$user_query = "SELECT name FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();
$user_name = $user ? htmlspecialchars($user["name"]) : "User";
$stmt->close();

$notif_stmt = $conn->prepare("SELECT COUNT(*) AS count FROM notifications WHERE user_id = ? AND is_read = 0");
$notif_stmt->bind_param("i", $user_id);
$notif_stmt->execute();
$notif_stmt->bind_result($notif_count);
$notif_stmt->fetch();
$notif_stmt->close();

$appt_q = "SELECT * FROM booked_appointments WHERE user_id = ?";
$stmt = $conn->prepare($appt_q);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

$status_check_stmt = $conn->prepare("SELECT COUNT(*) AS active_count FROM booked_appointments WHERE user_id = ? AND status IN ('pending', 'accepted')");
$status_check_stmt->bind_param("i", $user_id);
$status_check_stmt->execute();
$status_check_stmt->bind_result($active_appointments_count);
$status_check_stmt->fetch();
$status_check_stmt->close();
$disable_book_button = ($active_appointments_count > 0);

$page = $_GET['page'] ?? 'appointments';
$view_appointment_id = $_GET['view'] ?? null;

$appointment = null;
if ($page === 'appointments' && $view_appointment_id) {
    $query = "SELECT * FROM booked_appointments WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $view_appointment_id, $user_id);
    $stmt->execute();
    $view_result = $stmt->get_result();
    $appointment = $view_result->fetch_assoc();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Patient Dashboard | MyAppointment</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f7fc;
        }

        .sidebar {
            background: linear-gradient(180deg, #0b1739 0%, #142d63 100%);
        }

        .nav-link {
            transition: all 0.25s ease;
        }

        .nav-link:hover {
            background: rgba(255,255,255,0.12);
            transform: translateX(3px);
        }

        .nav-link.active {
            background: linear-gradient(90deg, #2563eb, #3b82f6);
            box-shadow: 0 5px 15px rgba(37,99,235,0.25);
        }

        .avatar-circle {
            width: 76px;
            height: 76px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2563eb, #60a5fa);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
            border: 3px solid rgba(255,255,255,0.25);
        }

        .avatar-circle i {
            color: white;
            font-size: 2rem;
        }

        .notif-dot {
            position: absolute;
            top: 6px;
            right: 8px;
            width: 9px;
            height: 9px;
            background-color: #f87171;
            border: 2px solid #142d63;
            border-radius: 50%;
        }

        .content-card {
            background: white;
            border: 1px solid #e5eaf3;
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(15, 23, 42, 0.04);
        }

        .primary-btn {
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            transition: all 0.25s ease;
        }

        .primary-btn:hover {
            background: linear-gradient(135deg, #1d4ed8, #2563eb);
            transform: translateY(-1px);
            box-shadow: 0 5px 14px rgba(37,99,235,0.2);
        }

        .table-row:hover {
            background: #f3f7ff;
        }

        @media (max-width: 767px) {
            .dashboard-layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .sidebar-menu {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }

            .sidebar-menu li {
                padding-top: 0 !important;
            }

            .sidebar-menu .logout-item {
                grid-column: span 2;
            }

            main {
                padding: 18px !important;
            }
        }
    </style>
    <link rel="stylesheet" href="/assets/myappointment-responsive.css">
</head>

<body class="min-h-screen">

<div class="dashboard-layout flex min-h-screen">

    <!-- Sidebar -->
    <aside class="sidebar w-64 shrink-0 text-white p-6 shadow-xl">
        <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>


        <div class="text-center mb-9">
            <div class="avatar-circle">
                <i class="fas fa-user"></i>
            </div>

            <h3 class="text-lg font-bold break-words"><?= $user_name ?></h3>
            <p class="text-blue-200 text-xs mt-1">Patient Account</p>
        </div>

        <div class="mb-4">
            <p class="text-xs uppercase tracking-widest text-blue-300 font-semibold px-4">
                Dashboard Menu
            </p>
        </div>

        <ul class="sidebar-menu space-y-3 relative">

            <li>
                <a href="dash.php?page=appointments"
                   class="nav-link flex items-center px-4 py-3 rounded-xl font-medium
                   <?= $page==='appointments' ? 'active' : 'text-blue-100' ?>">

                    <i class="fas fa-calendar-check w-6"></i>
                    <span>My Appointments</span>
                </a>
            </li>

            <li>
                <a href="dash.php?page=my_profile"
                   class="nav-link flex items-center px-4 py-3 rounded-xl font-medium
                   <?= $page==='my_profile' ? 'active' : 'text-blue-100' ?>">

                    <i class="fas fa-user w-6"></i>
                    <span>My Profile</span>
                </a>
            </li>

            <li>
                <a href="dash.php?page=change_password"
                   class="nav-link flex items-center px-4 py-3 rounded-xl font-medium
                   <?= $page==='change_password' ? 'active' : 'text-blue-100' ?>">

                    <i class="fas fa-lock w-6"></i>
                    <span>Change Password</span>
                </a>
            </li>

            <li class="relative">
                <a href="dash.php?page=notifications"
                   class="nav-link flex items-center px-4 py-3 rounded-xl font-medium
                   <?= $page==='notifications' ? 'active' : 'text-blue-100' ?>">

                    <i class="fas fa-bell w-6"></i>
                    <span>Notifications</span>

                    <?php if ($notif_count > 0): ?>
                        <span class="notif-dot"></span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="logout-item pt-8">
                <a href="index.php"
                   onclick="return confirm('Are you sure you want to log out?')"
                   class="flex items-center justify-center gap-2 px-4 py-3 bg-red-500/15 hover:bg-red-500 rounded-xl font-semibold text-red-100 hover:text-white transition">

                    <i class="fas fa-sign-out-alt"></i>
                    Log Out
                </a>
            </li>

        </ul>

        <div class="mt-12 pt-5 border-t border-white/10 text-center">
            <p class="text-xs text-blue-200">MyAppointment</p>
            <p class="text-xs text-blue-300/60 mt-1">Patient Portal</p>
        </div>

    </aside>

    <!-- Main Content -->
    <main class="flex-1 min-w-0 p-8">

        <!-- Top Header -->
        <div class="flex flex-wrap justify-between items-center gap-4 mb-8">

            <div>
                <p class="text-sm text-gray-500 mb-1">Patient Portal</p>

                <h1 class="text-2xl md:text-3xl font-bold text-[#10234b]">
                    <?php
                    if ($page === 'appointments') {
                        echo $view_appointment_id ? 'Appointment Details' : 'My Appointments';
                    } elseif ($page === 'my_profile') {
                        echo 'My Profile';
                    } elseif ($page === 'change_password') {
                        echo 'Change Password';
                    } elseif ($page === 'notifications') {
                        echo 'Notifications';
                    } else {
                        echo 'Dashboard';
                    }
                    ?>
                </h1>
            </div>

            <div class="flex items-center gap-2 bg-white border border-gray-200 rounded-full px-4 py-2 shadow-sm">
                <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600">
                    <i class="fas fa-user text-sm"></i>
                </div>

                <span class="text-sm font-semibold text-gray-700">
                    <?= $user_name ?>
                </span>
            </div>

        </div>

        <?php if ($page === 'appointments'): ?>

            <?php if ($view_appointment_id && $appointment): ?>

                <!-- Appointment Details -->
                <div class="content-card p-6 md:p-8 max-w-3xl">

                    <div class="flex items-center gap-3 mb-7">
                        <div class="w-12 h-12 rounded-xl bg-blue-100 flex items-center justify-center text-blue-600">
                            <i class="fas fa-calendar-check text-xl"></i>
                        </div>

                        <div>
                            <h2 class="text-xl font-bold text-[#10234b]">Appointment Details</h2>
                            <p class="text-sm text-gray-500">Review your appointment information</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                        <div class="bg-gray-50 rounded-xl p-4">
                            <p class="text-sm text-gray-500 mb-2">
                                <i class="fas fa-user-md mr-2 text-blue-500"></i>Doctor
                            </p>
                            <p class="font-semibold text-gray-800">
                                <?= htmlspecialchars($appointment["doctor"]) ?>
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-4">
                            <p class="text-sm text-gray-500 mb-2">
                                <i class="fas fa-stethoscope mr-2 text-blue-500"></i>Procedure
                            </p>
                            <p class="font-semibold text-gray-800">
                                <?= isset($appointment["procedure_name"]) ? htmlspecialchars($appointment["procedure_name"]) : "Not available" ?>
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-4">
                            <p class="text-sm text-gray-500 mb-2">
                                <i class="fas fa-calendar mr-2 text-blue-500"></i>Date
                            </p>
                            <p class="font-semibold text-gray-800">
                                <?= htmlspecialchars($appointment["appointment_date"]) ?>
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-4">
                            <p class="text-sm text-gray-500 mb-2">
                                <i class="fas fa-clock mr-2 text-blue-500"></i>Time
                            </p>
                            <p class="font-semibold text-gray-800">
                                <?= htmlspecialchars($appointment["appointment_time"]) ?>
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-4">
                            <p class="text-sm text-gray-500 mb-2">
                                <i class="fas fa-info-circle mr-2 text-blue-500"></i>Status
                            </p>
                            <p class="font-semibold text-gray-800">
                                <?= htmlspecialchars($appointment["status"]) ?>
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-4">
                            <p class="text-sm text-gray-500 mb-2">
                                <i class="fas fa-credit-card mr-2 text-blue-500"></i>Payment Status
                            </p>

                            <?php if ($appointment['paid'] == 1): ?>
                                <span class="inline-block px-3 py-1 text-xs font-semibold bg-green-100 text-green-700 rounded-full">Paid</span>
                            <?php else: ?>
                                <span class="inline-block px-3 py-1 text-xs font-semibold bg-red-100 text-red-700 rounded-full">Unpaid</span>
                            <?php endif; ?>
                        </div>

                    </div>

                    <div class="mt-7 pt-5 border-t border-gray-100">
                        <a href="dash.php?page=appointments"
                           class="primary-btn inline-flex items-center gap-2 px-6 py-3 text-white rounded-xl font-semibold">

                            <i class="fas fa-arrow-left"></i>
                            Back to Appointments
                        </a>
                    </div>

                </div>

            <?php elseif ($view_appointment_id): ?>

                <div class="content-card p-6 border-l-4 border-red-500">
                    <p class="text-red-700 font-semibold">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        Appointment not found!
                    </p>
                </div>

                <a href="dash.php?page=appointments"
                   class="primary-btn inline-flex mt-5 px-6 py-3 text-white rounded-xl font-semibold">
                    Back to Appointments
                </a>

            <?php else: ?>

                <!-- Appointment List -->
                <div class="content-card overflow-hidden">

                    <div class="p-6 border-b border-gray-100 flex flex-wrap justify-between items-center gap-4">

                        <div>
                            <h2 class="text-lg font-bold text-[#10234b]">Appointment History</h2>
                            <p class="text-sm text-gray-500 mt-1">View and manage your appointments</p>
                        </div>

                        <a href="appoint.php"
                           class="<?= $disable_book_button ? 'cursor-not-allowed opacity-50' : '' ?> primary-btn inline-flex items-center gap-2 px-5 py-3 text-white rounded-xl font-semibold text-sm"
                           <?= $disable_book_button ? 'disabled' : '' ?>>

                            <i class="fas fa-plus"></i>
                            Book New Appointment
                        </a>

                    </div>

                    <div class="overflow-x-auto">

                        <table class="w-full text-sm text-left">

                            <thead class="bg-[#f4f7fc] text-gray-600 uppercase text-xs">
                                <tr>
                                    <th class="p-4 font-semibold">Apt. No.</th>
                                    <th class="p-4 font-semibold">Date</th>
                                    <th class="p-4 font-semibold">Time</th>
                                    <th class="p-4 font-semibold">Status</th>
                                    <th class="p-4 font-semibold">Payment</th>
                                    <th class="p-4 font-semibold">Action</th>
                                </tr>
                            </thead>

                            <tbody class="text-gray-700">

                                <?php while ($row = $result->fetch_assoc()): ?>

                                    <tr class="table-row border-t border-gray-100 transition">

                                        <td class="p-4 font-semibold text-[#10234b]">
                                            #<?= htmlspecialchars($row['id']) ?>
                                        </td>

                                        <td class="p-4 whitespace-nowrap">
                                            <?= htmlspecialchars($row['appointment_date']) ?>
                                        </td>

                                        <td class="p-4 whitespace-nowrap">
                                            <?= date('g:i A', strtotime($row['appointment_time'])) ?>
                                        </td>

                                        <td class="p-4">
                                            <?php
                                            $status = $row['status'];
                                            $colors = [
                                                'canceled'  => 'bg-red-100 text-red-700',
                                                'completed' => 'bg-green-100 text-green-700',
                                                'accepted'  => 'bg-blue-100 text-blue-700',
                                                'pending'   => 'bg-yellow-100 text-yellow-700',
                                            ];
                                            $cls = $colors[$status] ?? 'bg-gray-100 text-gray-700';
                                            ?>

                                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $cls ?>">
                                                <?= ucfirst(htmlspecialchars($status)) ?>
                                            </span>
                                        </td>

                                        <td class="p-4">
                                            <?php if ($row['paid'] == 1): ?>
                                                <span class="px-3 py-1 text-xs font-semibold bg-green-100 text-green-700 rounded-full">Paid</span>
                                            <?php else: ?>
                                                <span class="px-3 py-1 text-xs font-semibold bg-red-100 text-red-700 rounded-full">Unpaid</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="p-4 whitespace-nowrap">

                                            <a href="dash.php?page=appointments&view=<?= $row['id'] ?>"
                                               class="inline-block px-3 py-2 bg-blue-600 text-white text-xs font-semibold rounded-lg hover:bg-blue-700 transition">
                                                <i class="fas fa-eye mr-1"></i> View
                                            </a>

                                            <?php if (!in_array($status, ['canceled','completed'])): ?>

                                                <button onclick="if(confirm('Cancel this appointment?')) location='cancel_appointment.php?id=<?= $row['id'] ?>'"
                                                        class="px-3 py-2 bg-red-500 text-white text-xs font-semibold rounded-lg hover:bg-red-600 transition">
                                                    <i class="fas fa-times mr-1"></i> Cancel
                                                </button>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            <?php endif; ?>

        <?php elseif ($page === 'my_profile'): ?>

            <?php require 'profile.php'; ?>

        <?php elseif ($page === 'change_password'): ?>

            <?php require 'change_password.php'; ?>

        <?php elseif ($page === 'notifications'): ?>

            <div class="content-card overflow-hidden">

                <div class="p-6 border-b border-gray-100">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-xl bg-blue-100 flex items-center justify-center text-blue-600">
                            <i class="fas fa-bell text-lg"></i>
                        </div>

                        <div>
                            <h2 class="text-lg font-bold text-[#10234b]">Notifications</h2>
                            <p class="text-sm text-gray-500">Your latest appointment updates</p>
                        </div>
                    </div>
                </div>

                <div class="p-6 space-y-4">

                    <?php
                    $update_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
                    if ($update_stmt === false) {
                        die("Prepare failed: " . $conn->error);
                    }

                    $update_stmt->bind_param("i", $user_id);
                    $update_stmt->execute();
                    $update_stmt->close();

                    $read_stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
                    $read_stmt->bind_param("i", $user_id);
                    $read_stmt->execute();
                    $read_result = $read_stmt->get_result();

                    while ($notif = $read_result->fetch_assoc()):
                        $badge = $notif['is_read'] ? 'bg-gray-50' : 'bg-blue-50';
                    ?>

                        <div class="p-5 rounded-xl border border-gray-100 <?= $badge ?>">

                            <div class="flex items-start gap-3">

                                <div class="w-9 h-9 shrink-0 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center">
                                    <i class="fas fa-bell text-sm"></i>
                                </div>

                                <div class="flex-1">
                                    <p class="text-sm text-gray-800">
                                        <?= $notif['message'] ?>
                                    </p>

                                    <p class="text-xs text-gray-500 mt-2">
                                        <i class="far fa-clock mr-1"></i>
                                        <?= date('M d, Y h:i A', strtotime($notif['created_at'])) ?>
                                    </p>
                                </div>

                            </div>

                        </div>

                    <?php endwhile; $read_stmt->close(); ?>

                </div>

            </div>

        <?php endif; ?>

        <footer class="mt-10 pt-5 border-t border-gray-200 text-center text-xs text-gray-400">
            © <?= date('Y') ?> MyAppointment. All rights reserved.
        </footer>

    </main>

</div>

</body>
</html>
