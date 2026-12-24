
<?php
session_start();

// Check if the doctor is logged in
if (!isset($_SESSION['doctor_id'])) {
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">Unauthorized access. Please log in as a doctor.</div>';
    exit();
}

require_once '../patients/connectiondb.php';

$logged_in_doctor_id = $_SESSION['doctor_id'];
$user_id = $_GET['user_id'] ?? null;
$selected_doctor = $_GET['doctor'] ?? '';

// Validate user ID
if (!$user_id) {
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">Invalid patient ID!</div>';
    exit();
}

// Fetch logged-in doctor's name
$stmt_doctor_name = $conn->prepare(
    "SELECT doctor_name FROM doctors_info WHERE doctor_id = ?"
);

if (!$stmt_doctor_name) {
    die("Error preparing doctor name query: " . $conn->error);
}

$stmt_doctor_name->bind_param("i", $logged_in_doctor_id);
$stmt_doctor_name->execute();

$result_doctor_name = $stmt_doctor_name->get_result();
$doctor_row = $result_doctor_name->fetch_assoc();
$logged_in_doctor_name = $doctor_row['doctor_name'] ?? '';

$stmt_doctor_name->close();

// Verify that the patient has appointments with this doctor
$auth_query = "SELECT COUNT(id) AS count
               FROM booked_appointments
               WHERE user_id = ? AND (doctor = ? OR doctor = ?)";

$stmt_auth = $conn->prepare($auth_query);

if (!$stmt_auth) {
    die("Error preparing authorization query: " . $conn->error);
}

$stmt_auth->bind_param(
    "iss",
    $user_id,
    $logged_in_doctor_name,
    $logged_in_doctor_id
);

$stmt_auth->execute();

$auth_result = $stmt_auth->get_result();
$auth_data = $auth_result->fetch_assoc();

$stmt_auth->close();

if ($auth_data['count'] == 0) {
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">You are not authorized to view this patient\'s appointments or no appointments exist for this patient with you.</div>';
    exit();
}

// Fetch patient details
$user_query = "SELECT name, email FROM users WHERE id = ?";

$stmt = $conn->prepare($user_query);

if (!$stmt) {
    die("Error preparing user query: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();

$user_result = $stmt->get_result();

if (!$user_result || $user_result->num_rows == 0) {
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">Patient record not found.</div>';
    exit();
}

$user = $user_result->fetch_assoc();
$stmt->close();

// Fetch appointments and comments
$appointments_query = "SELECT
                           ba.id AS appointment_id,
                           ba.appointment_date,
                           ba.appointment_time,
                           ba.procedure_name,
                           ba.status,
                           ba.doctor,
                           c.comment
                       FROM booked_appointments ba
                       LEFT JOIN comments c ON ba.id = c.appointment_id
                       WHERE ba.user_id = ?
                         AND (ba.doctor = ? OR ba.doctor = ?)
                         AND ba.status != 'canceled'
                         AND ba.status != 'accepted'
                       ORDER BY ba.appointment_date, ba.appointment_time";

$stmt = $conn->prepare($appointments_query);

if (!$stmt) {
    die("Error preparing appointments query: " . $conn->error);
}

$stmt->bind_param(
    "iss",
    $user_id,
    $logged_in_doctor_name,
    $logged_in_doctor_id
);

$stmt->execute();

$result = $stmt->get_result();

$appointments = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
}

$stmt->close();
$conn->close();

$back_url = "dashboard.php?section=all_patients";

if ($selected_doctor) {
    $back_url .= "&doctor=" . urlencode($selected_doctor);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Patient Appointments | MyAppointment</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/myappointment-responsive.css">

    <style>
        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: #f3f6fc;
        }

        .main-card {
            box-shadow: 0 8px 30px rgba(15, 35, 75, 0.07);
        }

        .table-container {
            overflow-x: auto;
            scrollbar-width: thin;
        }

        .table-container::-webkit-scrollbar {
            height: 7px;
        }

        .table-container::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        .back-button {
            background: #2563eb;
            transition: all 0.2s ease;
        }

        .back-button:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }
    
        @media (max-width: 767px) { .container, main { width:100%; max-width:100%; padding-left:14px; padding-right:14px; } }
    </style>
</head>

<body class="min-h-screen p-4 sm:p-6 lg:p-8">

    <div class="max-w-7xl mx-auto">

        <!-- Top Navigation -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">

            <div>
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-blue-600 flex items-center justify-center text-white shadow-md">
                        <i class="fas fa-calendar-check text-lg"></i>
                    </div>

                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-800">
                            MyAppointment
                        </h1>
                        <p class="text-sm text-slate-500">
                            Doctor Portal
                        </p>
                    </div>
                </div>
            </div>

            <a href="<?= htmlspecialchars($back_url) ?>"
               class="back-button inline-flex items-center justify-center gap-2 text-white px-5 py-2.5 rounded-lg font-medium shadow-sm">
                <i class="fas fa-arrow-left"></i>
                Back to Patients
            </a>

        </div>

        <!-- Main Content -->
        <div class="main-card bg-white rounded-2xl border border-slate-200 overflow-hidden">

            <!-- Header -->
            <div class="bg-gradient-to-r from-blue-900 to-blue-700 px-5 sm:px-8 py-6 text-white">

                <div class="flex items-center gap-3 mb-3">
                    <div class="w-12 h-12 rounded-xl bg-white bg-opacity-15 flex items-center justify-center">
                        <i class="fas fa-user-injured text-xl"></i>
                    </div>

                    <div>
                        <p class="text-blue-200 text-sm">
                            Patient Appointment History
                        </p>

                        <h2 class="text-xl sm:text-2xl font-bold">
                            <?= htmlspecialchars($user['name']) ?>
                        </h2>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-sm text-blue-100">
                    <i class="fas fa-envelope"></i>
                    <span><?= htmlspecialchars($user['email']) ?></span>
                </div>

            </div>

            <!-- Content -->
            <div class="p-5 sm:p-8">

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">

                    <div>
                        <h3 class="text-lg font-bold text-slate-800">
                            Appointment Records
                        </h3>

                        <p class="text-sm text-slate-500 mt-1">
                            View this patient's appointment history and your comments.
                        </p>
                    </div>

                    <?php if (!empty($appointments)): ?>
                        <div class="inline-flex items-center gap-2 bg-blue-50 text-blue-700 px-4 py-2 rounded-lg text-sm font-semibold">
                            <i class="fas fa-calendar-alt"></i>
                            <?= count($appointments) ?> Appointments
                        </div>
                    <?php endif; ?>

                </div>

                <?php if (empty($appointments)): ?>

                    <!-- Empty State -->
                    <div class="border border-yellow-200 bg-yellow-50 rounded-xl p-8 text-center">

                        <div class="w-16 h-16 rounded-full bg-yellow-100 text-yellow-600 flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-calendar-times text-2xl"></i>
                        </div>

                        <h3 class="text-lg font-bold text-slate-800 mb-2">
                            No Appointments Found
                        </h3>

                        <p class="text-sm text-slate-600 max-w-lg mx-auto">
                            No appointments found for this patient with you
                            (excluding canceled and accepted appointments).
                        </p>

                        <a href="<?= htmlspecialchars($back_url) ?>"
                           class="back-button inline-flex items-center gap-2 text-white px-5 py-2.5 rounded-lg font-medium mt-6">
                            <i class="fas fa-arrow-left"></i>
                            Back to Patients
                        </a>

                    </div>

                <?php else: ?>

                    <!-- Appointment Table -->
                    <div class="table-container border border-slate-200 rounded-xl">

                        <table class="min-w-full divide-y divide-slate-200">

                            <thead class="bg-slate-50">

                                <tr class="text-xs uppercase tracking-wider text-slate-500">

                                    <th class="px-5 py-4 text-left font-bold whitespace-nowrap">
                                        Appointment ID
                                    </th>

                                    <th class="px-5 py-4 text-left font-bold whitespace-nowrap">
                                        Date
                                    </th>

                                    <th class="px-5 py-4 text-left font-bold whitespace-nowrap">
                                        Time
                                    </th>

                                    <th class="px-5 py-4 text-left font-bold whitespace-nowrap">
                                        Procedure
                                    </th>

                                    <th class="px-5 py-4 text-left font-bold whitespace-nowrap">
                                        Status
                                    </th>

                                    <th class="px-5 py-4 text-left font-bold whitespace-nowrap">
                                        Doctor
                                    </th>

                                    <th class="px-5 py-4 text-left font-bold min-w-56">
                                        Doctor Comment
                                    </th>

                                </tr>

                            </thead>

                            <tbody class="divide-y divide-slate-100">

                                <?php foreach ($appointments as $appointment): ?>

                                    <tr class="hover:bg-blue-50 transition-colors">

                                        <td class="px-5 py-4 text-sm font-semibold text-blue-700 whitespace-nowrap">
                                            #<?= htmlspecialchars($appointment['appointment_id']) ?>
                                        </td>

                                        <td class="px-5 py-4 text-sm text-slate-700 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <i class="far fa-calendar text-blue-500"></i>
                                                <?= htmlspecialchars($appointment['appointment_date']) ?>
                                            </div>
                                        </td>

                                        <td class="px-5 py-4 text-sm text-slate-700 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <i class="far fa-clock text-blue-500"></i>
                                                <?= htmlspecialchars($appointment['appointment_time']) ?>
                                            </div>
                                        </td>

                                        <td class="px-5 py-4 text-sm text-slate-700 whitespace-nowrap">
                                            <?= htmlspecialchars($appointment['procedure_name']) ?>
                                        </td>

                                        <td class="px-5 py-4 whitespace-nowrap">

                                            <?php
                                            $status = strtolower($appointment['status']);

                                            $status_class = 'bg-slate-100 text-slate-700';

                                            if ($status === 'completed') {
                                                $status_class = 'bg-green-100 text-green-700';
                                            } elseif ($status === 'pending') {
                                                $status_class = 'bg-yellow-100 text-yellow-700';
                                            } elseif ($status === 'confirmed') {
                                                $status_class = 'bg-blue-100 text-blue-700';
                                            } elseif ($status === 'accepted') {
                                                $status_class = 'bg-indigo-100 text-indigo-700';
                                            }
                                            ?>

                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold <?= $status_class ?>">
                                                <?= htmlspecialchars(ucfirst($appointment['status'])) ?>
                                            </span>

                                        </td>

                                        <td class="px-5 py-4 text-sm text-slate-700 whitespace-nowrap">
                                            <?= htmlspecialchars($appointment['doctor']) ?>
                                        </td>

                                        <td class="px-5 py-4 text-sm text-slate-600 min-w-56">
                                            <?php if (!empty($appointment['comment'])): ?>

                                                <div class="bg-blue-50 border border-blue-100 rounded-lg p-3">
                                                    <i class="fas fa-comment-dots text-blue-500 mr-1"></i>
                                                    <?= htmlspecialchars($appointment['comment']) ?>
                                                </div>

                                            <?php else: ?>

                                                <span class="text-slate-400 italic">
                                                    No comment available
                                                </span>

                                            <?php endif; ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- Bottom Navigation -->
                    <div class="flex justify-end mt-6">

                        <a href="<?= htmlspecialchars($back_url) ?>"
                           class="back-button inline-flex items-center gap-2 text-white px-5 py-2.5 rounded-lg font-medium shadow-sm">
                            <i class="fas fa-arrow-left"></i>
                            Back to Patients
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </div>

        <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>
        <!-- Footer -->
        <div class="text-center text-xs text-slate-400 mt-6">
            &copy; <?= date('Y') ?> MyAppointment. All rights reserved.
        </div>

    </div>

</body>
</html>
