
<?php
session_start();

include('../patients/connectiondb.php');

date_default_timezone_set('Asia/Kathmandu');

$section = $_GET['section'] ?? 'dashboard';

if (!isset($_SESSION['admin_id']) && !in_array($section, ['login', 'logout'])) {
    header("Location: login.php");
    exit();
}

// Appointment filter handling
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['section']) && $_POST['section'] === 'appointments') {
    $type = $_POST['type'] ?? 'Today';
    $date = $_POST['date'] ?? '';

    if (isset($_POST['reset'])) {
        $type = 'Today';
        $date = '';
    }

    header("Location: dashboard.php?section=appointments&type=" . urlencode($type) . "&date=" . urlencode($date));
    exit();
}

// Update doctor timings
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['section']) && $_POST['section'] === 'timings' && isset($_POST['action']) && $_POST['action'] === 'update_general_timing') {
    $doctor_id = $conn->real_escape_string($_POST['doctor_id']);
    $start_time = $conn->real_escape_string($_POST['start_time']);
    $end_time = $conn->real_escape_string($_POST['end_time']);

    $stmt_update = $conn->prepare("UPDATE doctors_info SET start_time = ?, end_time = ? WHERE doctor_id = ?");

    if ($stmt_update) {
        $stmt_update->bind_param("ssi", $start_time, $end_time, $doctor_id);

        if ($stmt_update->execute()) {
            $_SESSION['timings_message'] = "Doctor's general hours updated successfully!";
            $_SESSION['timings_message_type'] = "success";
        } else {
            $_SESSION['timings_message'] = "Error updating general hours: " . $stmt_update->error;
            $_SESSION['timings_message_type'] = "error";
        }

        $stmt_update->close();
    } else {
        $_SESSION['timings_message'] = "Error preparing update statement: " . $conn->error;
        $_SESSION['timings_message_type'] = "error";
    }

    header("Location: dashboard.php?section=timings");
    exit();
}

// Patient filter handling
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['section']) && $_POST['section'] === 'patients') {
    $doctor = $_POST['doctor'] ?? '';
    header("Location: dashboard.php?section=patients&doctor=" . urlencode($doctor));
    exit();
}

// Doctor filter handling
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['section']) && $_POST['section'] === 'doctors') {
    $status = $_POST['status'] ?? 'all';
    header("Location: dashboard.php?section=doctors&status=" . urlencode($status));
    exit();
}


// Dashboard Analysis Queries
$current_date = date('Y-m-d');

// Today Appointments
$stmt_today = $conn->prepare("SELECT COUNT(*) as c FROM booked_appointments WHERE DATE(appointment_date) = ? AND status != 'cancel'");
$stmt_today->bind_param("s", $current_date);
$stmt_today->execute();
$today_appointments = $stmt_today->get_result()->fetch_assoc()['c'];
$stmt_today->close();

// Completed Appointments
$stmt_completed = $conn->prepare("SELECT COUNT(*) as c FROM booked_appointments WHERE status = 'completed'");
$stmt_completed->execute();
$completed_appointments = $stmt_completed->get_result()->fetch_assoc()['c'];
$stmt_completed->close();

// Future Appointments
$stmt_future = $conn->prepare("SELECT COUNT(*) as c FROM booked_appointments WHERE DATE(appointment_date) > ? AND status != 'cancel'");
$stmt_future->bind_param("s", $current_date);
$stmt_future->execute();
$future_appointments = $stmt_future->get_result()->fetch_assoc()['c'];
$stmt_future->close();

// Total Doctors
$stmt_doctors = $conn->prepare("SELECT COUNT(*) as c FROM doctors_info");
$stmt_doctors->execute();
$total_doctors = $stmt_doctors->get_result()->fetch_assoc()['c'];
$stmt_doctors->close();

// Total Admins
$stmt_admins = $conn->prepare("SELECT COUNT(*) as c FROM admin_users");
$stmt_admins->execute();
$total_admins = $stmt_admins->get_result()->fetch_assoc()['c'];
$stmt_admins->close();

// Total Patients
$total_patients = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) AS c FROM booked_appointments WHERE status IN ('completed','accepted')"))['c'];

// Report Data: Procedures
$stmt_procedures = $conn->prepare("SELECT procedure_name, COUNT(*) as count FROM booked_appointments WHERE procedure_name IS NOT NULL AND status != 'cancel' GROUP BY procedure_name");
$stmt_procedures->execute();
$result_procedures = $stmt_procedures->get_result();

$procedure_counts = [];

while ($row = $result_procedures->fetch_assoc()) {
    $procedure_counts[$row['procedure_name']] = $row['count'];
}

$stmt_procedures->close();

$admin_name_display = "Admin";

$timings_message = $_SESSION['timings_message'] ?? '';
$timings_message_type = $_SESSION['timings_message_type'] ?? '';


// CSV Download Logic
if (isset($_GET['download_csv'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="patient_procedure_report_' . date('Ymd_His') . '.csv"');

    $output = fopen('php://output', 'w');

    fputcsv($output, ['Category', 'Count']);
    fputcsv($output, ['Total Patients', $total_patients]);

    foreach ($procedure_counts as $procedure => $count) {
        fputcsv($output, [$procedure, $count]);
    }

    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | MyAppointment</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            overflow-x: hidden;
            background: #f3f6fc;
            font-family: Arial, Helvetica, sans-serif;
        }

        aside {
            background: linear-gradient(180deg, #0b1739 0%, #142d63 100%);
            min-height: 100vh;
        }

        .sidebar-logo {
            width: 66px;
            height: 66px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
            border-radius: 20px;
            color: white;
            font-size: 28px;
            background: linear-gradient(135deg, #2563eb, #60a5fa);
            box-shadow: 0 8px 22px rgba(37, 99, 235, 0.3);
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 12px 15px;
            margin-bottom: 7px;
            border-radius: 10px;
            color: #cbd5e1;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            cursor: pointer;
            width: 100%;
        }

        .sidebar-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.10);
        }

        .sidebar-link.active {
            color: #ffffff;
            background: linear-gradient(90deg, #2563eb, #3b82f6);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.25);
        }

        .sidebar-link i {
            width: 19px;
            text-align: center;
            font-size: 15px;
        }

        /* Doctors dropdown */
        .dropdown {
            position: relative;
            width: 100%;
            margin-bottom: 7px;
        }

        .dropdown-trigger {
            margin-bottom: 0;
            border: none;
            background: transparent;
            text-align: left;
            font-family: inherit;
        }

        .dropdown-trigger .dropdown-arrow {
            margin-left: auto;
            width: auto;
            font-size: 11px;
            transition: transform 0.25s ease;
        }

        .dropdown.open .dropdown-arrow {
            transform: rotate(180deg);
        }

        .dropdown-menu {
            display: none;
            position: static;
            width: 100%;
            padding: 7px 0 7px 32px;
            margin-top: 5px;
            background: rgba(4, 15, 43, 0.35);
            border-radius: 10px;
            overflow: hidden;
        }

        .dropdown.open .dropdown-menu {
            display: block;
        }

        .dropdown-menu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 12px;
            margin: 2px 0;
            border-radius: 8px;
            color: #cbd5e1;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.2s ease;
        }

        .dropdown-menu a i {
            width: 15px;
            font-size: 12px;
            text-align: center;
        }

        .dropdown-menu a:hover {
            background: rgba(59, 130, 246, 0.25);
            color: #ffffff;
        }

        .dropdown-menu a.active {
            background: #2563eb;
            color: #ffffff;
            font-weight: 600;
        }

        .avatar-circle {
            width: 76px;
            height: 76px;
            border-radius: 22px;
            background: linear-gradient(135deg, #2563eb, #60a5fa);
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 14px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .avatar-circle i {
            font-size: 30px;
            color: white;
        }

        .page-heading {
            color: #142d63;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .stat-card {
            position: relative;
            overflow: hidden;
            background: white;
            border: 1px solid #e5eaf3;
            border-radius: 16px;
            padding: 23px;
            min-height: 145px;
            box-shadow: 0 4px 15px rgba(15, 35, 75, 0.04);
            transition: all 0.25s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(15, 35, 75, 0.09);
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            margin-bottom: 16px;
        }

        .stat-number {
            color: #142d63;
            font-size: 29px;
            font-weight: 700;
            line-height: 1.2;
        }

        .stat-label {
            color: #64748b;
            font-size: 13px;
            font-weight: 500;
        }

        .content-card {
            background: white;
            border: 1px solid #e5eaf3;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 15px rgba(15, 35, 75, 0.04);
        }

        .chart-container {
            margin-top: 20px;
            max-width: 100%;
            background: white;
            border: 1px solid #e5eaf3;
            border-radius: 14px;
            padding: 20px;
        }

        canvas {
            max-width: 100%;
        }

        .logout-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 12px;
            margin-top: 22px;
            border-radius: 10px;
            color: white;
            background: #dc3545;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.2s;
        }

        .logout-link:hover {
            background: #b91c1c;
        }

        @media (max-width: 768px) {
            body {
                display: block;
            }

            aside {
                width: 100% !important;
                min-height: auto;
                padding: 20px !important;
            }

            aside nav {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 5px;
            }

            .sidebar-link {
                margin-bottom: 0;
                padding: 10px;
                font-size: 12px;
            }

            .dropdown {
                grid-column: span 2;
            }

            .dropdown-menu {
                position: static;
                width: 100%;
            }

            main {
                padding: 22px !important;
            }

            .page-heading {
                font-size: 24px;
            }
        }
    </style>
    <link rel="stylesheet" href="/assets/myappointment-responsive.css">
</head>

<body class="min-h-screen flex font-sans">

    <!-- Sidebar -->
    <aside class="w-64 shrink-0 text-white shadow-xl p-6">
        <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>


        <div class="text-center mb-9">
            <div class="sidebar-logo">
                <i class="fas fa-calendar-check"></i>
            </div>

            <h1 class="text-xl font-bold tracking-wide">
                My<span class="text-blue-400">Appointment</span>
            </h1>

            <p class="text-xs text-blue-200 mt-1">
                Administration Panel
            </p>
        </div>

        <div class="text-center mb-8">
            <div class="avatar-circle">
                <i class="fas fa-user-shield"></i>
            </div>

            <h2 class="text-base font-semibold text-white">
                <?php echo htmlspecialchars($admin_name_display); ?>
            </h2>

            <p class="text-xs text-blue-200 mt-1">
                Administrator
            </p>
        </div>

        <div class="text-xs uppercase tracking-widest text-blue-300 font-semibold mb-3 px-3">
            Main Menu
        </div>

        <nav class="space-y-1">

            <!-- Dashboard -->
            <a href="dashboard.php?section=dashboard"
               class="sidebar-link <?php echo $section === 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i>
                Dashboard
            </a>

            <!-- Appointments -->
            <a href="dashboard.php?section=appointments"
               class="sidebar-link <?php echo $section === 'appointments' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-day"></i>
                Appointments
            </a>

            <!-- Doctors Dropdown -->
            <div class="dropdown <?php echo in_array($section, ['doctors', 'change_password', 'forgot_password']) ? 'open' : ''; ?>">

                <button type="button"
                        class="sidebar-link dropdown-trigger <?php echo in_array($section, ['doctors', 'change_password', 'forgot_password']) ? 'active' : ''; ?>"
                        aria-expanded="<?php echo in_array($section, ['doctors', 'change_password', 'forgot_password']) ? 'true' : 'false'; ?>">

                    <i class="fas fa-user-md"></i>

                    <span>Doctors</span>

                    <i class="fas fa-chevron-down dropdown-arrow"></i>

                </button>

                <div class="dropdown-menu">

                    <a href="dashboard.php?section=doctors"
                       class="<?php echo $section === 'doctors' ? 'active' : ''; ?>">

                        <i class="fas fa-users-cog"></i>
                        Manage Doctors

                    </a>

                    <a href="change_password.php">

                        <i class="fas fa-key"></i>
                        Change Password

                    </a>

                    <a href="forgot_password.php">

                        <i class="fas fa-unlock-alt"></i>
                        Forgot Password

                    </a>

                </div>

            </div>

            <!-- Patients -->
            <a href="dashboard.php?section=patients"
               class="sidebar-link <?php echo $section === 'patients' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                Patients
            </a>

            <!-- Timings -->
            <a href="dashboard.php?section=timings"
               class="sidebar-link <?php echo $section === 'timings' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i>
                Timings
            </a>

            <!-- Reports -->
            <a href="dashboard.php?section=reports"
               class="sidebar-link <?php echo $section === 'reports' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i>
                Reports
            </a>

            <div class="border-t border-blue-800 my-5"></div>

            <!-- Logout -->
            <a href="logout.php" id="logout-link" class="logout-link">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>

        </nav>

        <div class="text-center text-xs text-blue-300 mt-8">
            MyAppointment Admin
        </div>

    </aside>


    <!-- Main Content -->
    <main class="flex-1 min-w-0 p-8">

        <div class="max-w-7xl mx-auto">

            <!-- Top Header -->
            <div class="flex flex-wrap justify-between items-center gap-3 mb-8">

                <div>
                    <p class="text-sm text-gray-500 mb-1">
                        Administration / <?php echo htmlspecialchars(ucfirst($section)); ?>
                    </p>

                    <h1 class="page-heading">
                        <?php
                        echo $section === 'dashboard'
                            ? 'Dashboard Overview'
                            : htmlspecialchars(ucfirst(str_replace('_', ' ', $section)));
                        ?>
                    </h1>
                </div>

                <div class="bg-white border border-gray-200 rounded-xl px-4 py-3 flex items-center gap-3 shadow-sm">

                    <div class="w-9 h-9 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center">
                        <i class="fas fa-user-shield"></i>
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-gray-800">Administrator</p>
                        <p class="text-xs text-gray-500">Control Panel</p>
                    </div>

                </div>

            </div>


            <!-- Timing Notification -->
            <?php if ($timings_message && $section !== 'timings'): ?>

                <div class="mb-6 p-4 rounded-xl border <?php echo $timings_message_type === 'success' ? 'bg-green-50 text-green-700 border-green-200' : 'bg-red-50 text-red-700 border-red-200'; ?>">

                    <div class="flex items-center gap-2">
                        <i class="fas <?php echo $timings_message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>

                        <?php echo htmlspecialchars($timings_message); ?>
                    </div>

                </div>

                <?php
                unset($_SESSION['timings_message']);
                unset($_SESSION['timings_message_type']);
                ?>

            <?php endif; ?>


            <!-- Dashboard -->
            <?php if ($section === 'dashboard') : ?>

                <div id="dashboard" class="section">

                    <div class="mb-7">
                        <h2 class="text-lg font-semibold text-gray-800">
                            Welcome to MyAppointment
                        </h2>

                        <p class="text-sm text-gray-500 mt-1">
                            Here's an overview of your appointment system.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">

                        <div class="stat-card">
                            <div class="stat-icon bg-blue-100 text-blue-600">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                            <p class="stat-label mb-2">Today Appointments</p>
                            <p class="stat-number"><?php echo $today_appointments; ?></p>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon bg-green-100 text-green-600">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <p class="stat-label mb-2">Completed Appointments</p>
                            <p class="stat-number"><?php echo $completed_appointments; ?></p>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon bg-purple-100 text-purple-600">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <p class="stat-label mb-2">Future Appointments</p>
                            <p class="stat-number"><?php echo $future_appointments; ?></p>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon bg-indigo-100 text-indigo-600">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <p class="stat-label mb-2">Total Doctors</p>
                            <p class="stat-number"><?php echo $total_doctors; ?></p>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon bg-orange-100 text-orange-600">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <p class="stat-label mb-2">Total Admins</p>
                            <p class="stat-number"><?php echo $total_admins; ?></p>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon bg-cyan-100 text-cyan-600">
                                <i class="fas fa-users"></i>
                            </div>
                            <p class="stat-label mb-2">Total Patients</p>
                            <p class="stat-number"><?php echo $total_patients; ?></p>
                        </div>

                    </div>

                    <div class="content-card mt-7">

                        <div class="flex items-center gap-3 mb-2">

                            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                                <i class="fas fa-chart-line"></i>
                            </div>

                            <div>
                                <h3 class="font-semibold text-gray-800">System Overview</h3>
                                <p class="text-xs text-gray-500">
                                    Quick summary of your clinic management system
                                </p>
                            </div>

                        </div>

                        <p class="text-sm text-gray-600 mt-4 leading-6">
                            Use the navigation menu to manage appointments, doctors, patients,
                            doctor timings, and system reports.
                        </p>

                    </div>

                </div>


            <!-- Appointments -->
            <?php elseif ($section === 'appointments') : ?>

                <?php include('appointments.php'); ?>


            <!-- Doctors -->
            <?php elseif ($section === 'doctors') : ?>

                <?php include('doctors.php'); ?>


            <!-- Patients -->
            <?php elseif ($section === 'patients') : ?>

                <?php include('patients.php'); ?>


            <!-- Timings -->
            <?php elseif ($section === 'timings') : ?>

                <?php include('timings.php'); ?>


            <!-- Patient Appointments -->
            <?php elseif ($section === 'patient_appointments') : ?>

                <?php include('view_appointment.php'); ?>


            <!-- Reports -->
            <?php elseif ($section === 'reports') : ?>

                <div id="reports" class="section">

                    <div class="content-card mb-6">

                        <div class="flex items-center gap-3 mb-6">

                            <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                                <i class="fas fa-chart-pie text-lg"></i>
                            </div>

                            <div>
                                <h2 class="text-xl font-bold text-[#142d63]">
                                    Patient Statistics
                                </h2>

                                <p class="text-sm text-gray-500">
                                    Overview of patient and procedure records
                                </p>
                            </div>

                        </div>

                        <div class="bg-blue-50 border border-blue-100 rounded-xl p-5 mb-7">

                            <p class="text-sm text-blue-700 font-medium mb-2">
                                Total Patients
                            </p>

                            <p class="text-3xl font-bold text-[#142d63]">
                                <?php echo $total_patients; ?>
                            </p>

                        </div>

                        <div class="flex flex-wrap justify-between items-center gap-3 mb-4">

                            <h3 class="text-lg font-semibold text-gray-800">
                                Procedure Statistics
                            </h3>

                            <a href="?download_csv=1"
                               class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-lg text-sm font-semibold transition">

                                <i class="fas fa-download"></i>
                                Download CSV

                            </a>

                        </div>

                        <div class="overflow-x-auto rounded-xl border border-gray-200">

                            <table class="w-full text-left border-collapse">

                                <thead>
                                    <tr class="bg-[#142d63] text-white">
                                        <th class="p-4 text-sm font-semibold">Procedure</th>
                                        <th class="p-4 text-sm font-semibold">Count</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php if (empty($procedure_counts)): ?>

                                        <tr>
                                            <td colspan="2" class="p-5 text-center text-gray-500">
                                                No procedure records available.
                                            </td>
                                        </tr>

                                    <?php else: ?>

                                        <?php foreach ($procedure_counts as $procedure => $count): ?>

                                            <tr class="border-b border-gray-100 hover:bg-blue-50 transition">

                                                <td class="p-4 text-sm text-gray-700">
                                                    <?php echo htmlspecialchars($procedure); ?>
                                                </td>

                                                <td class="p-4 text-sm font-semibold text-[#142d63]">
                                                    <?php echo $count; ?>
                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    <?php endif; ?>

                                </tbody>

                            </table>

                        </div>

                    </div>


                    <div class="chart-container">

                        <h3 class="text-lg font-semibold text-[#142d63] mb-1">
                            Statistics Chart
                        </h3>

                        <p class="text-sm text-gray-500 mb-5">
                            Visual representation of patient and procedure statistics
                        </p>

                        <?php if (empty($procedure_counts) && $total_patients == 0): ?>

                            <p class="text-red-500 text-sm">
                                No data available to display the chart.
                            </p>

                        <?php else: ?>

                            <canvas id="statsChart" width="400" height="200"></canvas>

                        <?php endif; ?>

                    </div>

                </div>


            <!-- Other Sections -->
            <?php else : ?>

                <div id="<?php echo htmlspecialchars($section); ?>" class="section content-card">

                    <h2 class="text-xl font-bold text-[#142d63] mb-4">
                        <?php echo ucfirst(htmlspecialchars($section)); ?>
                    </h2>

                    <div class="text-red-600 p-4 bg-red-50 border border-red-200 rounded-xl text-sm">
                        Section '<?php echo htmlspecialchars($section); ?>' is not fully implemented yet.
                    </div>

                </div>

            <?php endif; ?>

        </div>

    </main>


    <!-- JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // Doctors dropdown
            const dropdowns = document.querySelectorAll('.dropdown');

            dropdowns.forEach(function(dropdown) {

                const trigger = dropdown.querySelector('.dropdown-trigger');

                if (!trigger) return;

                trigger.addEventListener('click', function(event) {

                    event.preventDefault();

                    const isOpen = dropdown.classList.contains('open');

                    // Close other dropdowns
                    dropdowns.forEach(function(otherDropdown) {
                        otherDropdown.classList.remove('open');

                        const otherTrigger = otherDropdown.querySelector('.dropdown-trigger');

                        if (otherTrigger) {
                            otherTrigger.setAttribute('aria-expanded', 'false');
                        }
                    });

                    // Toggle clicked dropdown
                    if (!isOpen) {
                        dropdown.classList.add('open');
                        trigger.setAttribute('aria-expanded', 'true');
                    }

                });

            });


            // Statistics Chart
            const ctx = document.getElementById('statsChart');

            if (ctx) {

                new Chart(ctx.getContext('2d'), {

                    type: 'bar',

                    data: {

                        labels: ["Total Patients", <?php echo implode(',', array_map(function($proc) {
                            return '"' . addslashes($proc) . '"';
                        }, array_keys($procedure_counts))); ?>],

                        datasets: [{

                            label: 'Count',

                            data: [<?php echo $total_patients . ',' . implode(',', array_values($procedure_counts)); ?>],

                            backgroundColor: [
                                '#2563eb',
                                '#50e3c2',
                                '#b8e986',
                                '#f5a623',
                                '#d0021b',
                                '#9013fe'
                            ],

                            borderRadius: 6

                        }]

                    },

                    options: {

                        responsive: true,
                        maintainAspectRatio: true,

                        plugins: {
                            legend: {
                                display: false
                            }
                        },

                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                }
                            }
                        }

                    }

                });

            }


            // Logout confirmation
            const logoutLink = document.getElementById('logout-link');

            if (logoutLink) {

                logoutLink.addEventListener('click', function(event) {

                    event.preventDefault();

                    const confirmation = confirm("Are you sure you want to log out?");

                    if (confirmation) {
                        window.location.href = logoutLink.href;
                    }

                });

            }

        });
    </script>

</body>
</html>
