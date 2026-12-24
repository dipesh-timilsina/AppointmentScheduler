
<?php
session_start();

if (!isset($_SESSION['doctor_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once '../patients/connectiondb.php';

$doctor_id = $_SESSION['doctor_id'];
$doctor_name_display = htmlspecialchars($_SESSION['doctor_name'] ?? 'Doctor');

$stmt = $conn->prepare("SELECT doctor_name FROM doctors_info WHERE doctor_id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor_row = $result->fetch_assoc();
$doctor_name = $doctor_row['doctor_name'] ?? '';
$stmt->close();

$today = date('Y-m-d');

$stmt_today = $conn->prepare("SELECT COUNT(*) AS today_count
    FROM booked_appointments
    WHERE doctor = ?
    AND appointment_date = ?
    AND status IN ('pending', 'booked', 'accepted')");

$stmt_today->bind_param("ss", $doctor_name, $today);
$stmt_today->execute();
$stmt_today->store_result();
$stmt_today->bind_result($today_appointments);
$stmt_today->fetch();
$stmt_today->close();

$stmt_total = $conn->prepare("SELECT COUNT(DISTINCT user_id) AS total_patients FROM booked_appointments WHERE (doctor = ? OR doctor = ?) AND status IN ('completed')");
$stmt_total->bind_param("si", $doctor_name, $doctor_id);
$stmt_total->execute();
$res_total = $stmt_total->get_result();
$total_patients = $res_total->fetch_assoc()['total_patients'] ?? 0;
$stmt_total->close();

$stmt_future = $conn->prepare("SELECT COUNT(*) AS future_count FROM booked_appointments WHERE doctor = ? AND appointment_date > ? AND status != 'canceled'");

$stmt_future->bind_param("ss", $doctor_name, $today);
$stmt_future->execute();
$res_future = $stmt_future->get_result();
$future_appointments = $res_future->fetch_assoc()['future_count'] ?? 0;
$stmt_future->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard | MyAppointment</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f3f6fc;
        }

        .sidebar {
            background: linear-gradient(180deg, #0b1739 0%, #142d63 100%);
        }

        .avatar-circle {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2563eb, #60a5fa);
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 1rem;
            border: 3px solid rgba(255,255,255,0.3);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .avatar-circle i {
            font-size: 2.5rem;
            color: white;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 13px 15px;
            border-radius: 11px;
            color: #dbeafe;
            transition: all 0.25s ease;
            font-weight: 500;
        }

        .nav-link:hover {
            background: rgba(255,255,255,0.12);
            transform: translateX(3px);
        }

        .nav-link.active {
            background: linear-gradient(90deg, #2563eb, #3b82f6);
            color: white;
            box-shadow: 0 5px 15px rgba(37,99,235,0.25);
        }

        .stat-card {
            background: white;
            border: 1px solid #e5eaf3;
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(15,23,42,0.04);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 25px rgba(15,23,42,0.08);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .section-card {
            background: white;
            border: 1px solid #e5eaf3;
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(15,23,42,0.04);
        }

        .logout-link {
            background: rgba(239,68,68,0.15);
            color: #fecaca;
        }

        .logout-link:hover {
            background: #dc2626;
            color: white;
        }

        @media(max-width: 767px) {
            .dashboard-layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .sidebar-nav {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }

            .sidebar-nav a {
                font-size: 13px;
                padding: 12px 9px;
            }

            .sidebar-nav .logout-link {
                grid-column: span 2;
                justify-content: center;
            }

            main {
                padding: 20px !important;
            }
        }
    </style>
    <link rel="stylesheet" href="/assets/myappointment-responsive.css">
</head>

<body class="min-h-screen">

<div class="dashboard-layout flex min-h-screen">

    <!-- Sidebar -->
    <aside class="sidebar w-64 shrink-0 text-white shadow-xl p-6">
        <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>


        <div class="text-center mb-9">

            <div class="avatar-circle">
                <i class="fas fa-user-md"></i>
            </div>

            <h2 class="text-lg font-bold break-words">
                <?= $doctor_name_display ?>
            </h2>

            <p class="text-blue-200 text-xs mt-1">Doctor Account</p>

        </div>

        <div class="mb-4">
            <p class="text-xs uppercase tracking-widest text-blue-300 font-semibold px-3">
                Doctor Portal
            </p>
        </div>

        <nav class="sidebar-nav space-y-3">

            <a href="dashboard.php?section=dashboard"
               data-section="dashboard"
               class="nav-link active">

                <i class="fas fa-home w-6"></i>
                Dashboard

            </a>

            <a href="dashboard.php?section=today_appointments"
               data-section="today_appointments"
               class="nav-link">

                <i class="fas fa-calendar-day w-6"></i>
                Today Appointments

            </a>

            <a href="dashboard.php?section=future_appointments"
               data-section="future_appointments"
               class="nav-link">

                <i class="fas fa-calendar-alt w-6"></i>
                Future Appointments

            </a>

            <a href="dashboard.php?section=all_patients"
               data-section="all_patients"
               class="nav-link">

                <i class="fas fa-users w-6"></i>
                All Patients

            </a>

            <a href="../logout.php"
               id="logout-link"
               class="nav-link logout-link mt-7">

                <i class="fas fa-sign-out-alt w-6"></i>
                Logout

            </a>

        </nav>

        <div class="mt-10 pt-5 border-t border-white/10 text-center">
            <p class="text-sm font-semibold text-blue-100">MyAppointment</p>
            <p class="text-xs text-blue-300/60 mt-1">Doctor Portal</p>
        </div>

    </aside>


    <!-- Main Content -->
    <main class="flex-1 min-w-0 p-8">

        <!-- Dashboard Section -->
        <div id="dashboard" class="section">

            <div class="flex flex-wrap justify-between items-center gap-4 mb-8">

                <div>
                    <p class="text-sm text-gray-500 mb-1">Doctor Portal</p>

                    <h1 class="text-2xl md:text-3xl font-bold text-[#10234b]">
                        Welcome, <?= $doctor_name_display ?>
                    </h1>

                    <p class="text-gray-500 text-sm mt-2">
                        Here's an overview of your appointments and patients.
                    </p>
                </div>

                <div class="bg-white border border-gray-200 rounded-xl px-4 py-3 shadow-sm">
                    <p class="text-xs text-gray-500">Today's Date</p>
                    <p class="text-sm font-bold text-[#10234b]">
                        <?= date('F d, Y') ?>
                    </p>
                </div>

            </div>


            <!-- Statistics -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">

                <!-- Today's Appointments -->
                <div class="stat-card p-6">

                    <div class="flex justify-between items-start mb-5">

                        <div>
                            <p class="text-sm text-gray-500 font-medium">
                                Today's Appointments
                            </p>

                            <p class="text-3xl font-extrabold text-[#10234b] mt-3">
                                <?= $today_appointments ?>
                            </p>
                        </div>

                        <div class="stat-icon bg-blue-50 text-blue-600">
                            <i class="fas fa-calendar-day"></i>
                        </div>

                    </div>

                    <p class="text-xs text-gray-400">
                        <i class="fas fa-clock mr-1 text-blue-500"></i>
                        Scheduled for today
                    </p>

                </div>


                <!-- Future Appointments -->
                <div class="stat-card p-6">

                    <div class="flex justify-between items-start mb-5">

                        <div>
                            <p class="text-sm text-gray-500 font-medium">
                                Future Appointments
                            </p>

                            <p class="text-3xl font-extrabold text-[#10234b] mt-3">
                                <?= $future_appointments ?>
                            </p>
                        </div>

                        <div class="stat-icon bg-indigo-50 text-indigo-600">
                            <i class="fas fa-calendar-alt"></i>
                        </div>

                    </div>

                    <p class="text-xs text-gray-400">
                        <i class="fas fa-calendar-check mr-1 text-indigo-500"></i>
                        Upcoming appointments
                    </p>

                </div>


                <!-- Total Patients -->
                <div class="stat-card p-6">

                    <div class="flex justify-between items-start mb-5">

                        <div>
                            <p class="text-sm text-gray-500 font-medium">
                                Total Patients
                            </p>

                            <p class="text-3xl font-extrabold text-[#10234b] mt-3">
                                <?= $total_patients ?>
                            </p>
                        </div>

                        <div class="stat-icon bg-cyan-50 text-cyan-600">
                            <i class="fas fa-users"></i>
                        </div>

                    </div>

                    <p class="text-xs text-gray-400">
                        <i class="fas fa-user-check mr-1 text-cyan-500"></i>
                        Patients with completed appointments
                    </p>

                </div>

            </div>


            <!-- Quick Navigation -->
            <div class="mt-9">

                <h2 class="text-lg font-bold text-[#10234b] mb-4">
                    Quick Access
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                    <a href="dashboard.php?section=today_appointments"
                       data-section="today_appointments"
                       class="quick-link section-card p-5 flex items-center gap-4 hover:border-blue-300 transition">

                        <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                            <i class="fas fa-calendar-day text-lg"></i>
                        </div>

                        <div>
                            <p class="font-semibold text-[#10234b] text-sm">Today's Schedule</p>
                            <p class="text-xs text-gray-500 mt-1">View today's appointments</p>
                        </div>

                    </a>

                    <a href="dashboard.php?section=future_appointments"
                       data-section="future_appointments"
                       class="quick-link section-card p-5 flex items-center gap-4 hover:border-blue-300 transition">

                        <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <i class="fas fa-calendar-alt text-lg"></i>
                        </div>

                        <div>
                            <p class="font-semibold text-[#10234b] text-sm">Upcoming Schedule</p>
                            <p class="text-xs text-gray-500 mt-1">View future appointments</p>
                        </div>

                    </a>

                    <a href="dashboard.php?section=all_patients"
                       data-section="all_patients"
                       class="quick-link section-card p-5 flex items-center gap-4 hover:border-blue-300 transition">

                        <div class="w-11 h-11 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                            <i class="fas fa-users text-lg"></i>
                        </div>

                        <div>
                            <p class="font-semibold text-[#10234b] text-sm">Patient Records</p>
                            <p class="text-xs text-gray-500 mt-1">View all patients</p>
                        </div>

                    </a>

                </div>

            </div>

        </div>


        <!-- Today's Appointments -->
        <div id="today_appointments" class="section hidden section-card p-6">

            <div class="flex items-center gap-3 mb-6">

                <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                    <i class="fas fa-calendar-day text-xl"></i>
                </div>

                <div>
                    <h2 class="text-xl font-bold text-[#10234b]">
                        Today's Appointments
                    </h2>

                    <p class="text-sm text-gray-500">
                        Manage your scheduled appointments for today.
                    </p>
                </div>

            </div>

            <div id="today_appointments_content"></div>

        </div>


        <!-- Future Appointments -->
        <div id="future_appointments" class="section hidden section-card p-6">

            <div class="flex items-center gap-3 mb-6">

                <div class="w-12 h-12 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center">
                    <i class="fas fa-calendar-alt text-xl"></i>
                </div>

                <div>
                    <h2 class="text-xl font-bold text-[#10234b]">
                        Future Appointments
                    </h2>

                    <p class="text-sm text-gray-500">
                        Review your upcoming appointments.
                    </p>
                </div>

            </div>

            <div id="future_appointments_content"></div>

        </div>


        <!-- All Patients -->
        <div id="all_patients" class="section hidden section-card p-6">

            <div class="flex items-center gap-3 mb-6">

                <div class="w-12 h-12 rounded-xl bg-cyan-100 text-cyan-600 flex items-center justify-center">
                    <i class="fas fa-users text-xl"></i>
                </div>

                <div>
                    <h2 class="text-xl font-bold text-[#10234b]">
                        All Patients
                    </h2>

                    <p class="text-sm text-gray-500">
                        View your patient records.
                    </p>
                </div>

            </div>

            <div id="all_patients_content"></div>

        </div>


        <footer class="mt-10 pt-5 border-t border-gray-200 text-center text-xs text-gray-400">
            © <?= date('Y') ?> MyAppointment. All rights reserved.
        </footer>

    </main>

</div>


<script>
    const navLinks = document.querySelectorAll("aside nav a[data-section]");
    const sections = document.querySelectorAll(".section");

    function loadSection(sectionId, targetId) {
        fetch(sectionId + '.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.text();
            })
            .then(data => {
                const target = document.getElementById(targetId);
                if (target) {
                    target.innerHTML = data;
                }
            })
            .catch(error => {
                console.error('Error loading section:', error);
                const target = document.getElementById(targetId);
                if (target) {
                    target.innerHTML = `<div class="text-red-500">Failed to load ${sectionId.replace(/_/g, ' ')}. Please try again.</div>`;
                }
            });
    }

    function activateSection(sectionId) {

        navLinks.forEach(link => {
            link.classList.remove("active");
        });

        const activeLink = document.querySelector(
            `aside nav a[data-section="${sectionId}"]`
        );

        if (activeLink) {
            activeLink.classList.add("active");
        }

        sections.forEach(section => {
            section.classList.add("hidden");
        });

        const target = document.getElementById(sectionId);

        if (target) {
            target.classList.remove("hidden");
        }

        if (sectionId === 'today_appointments') {
            loadSection('today_appointments', 'today_appointments_content');
        } else if (sectionId === 'future_appointments') {
            loadSection('future_appointments', 'future_appointments_content');
        } else if (sectionId === 'all_patients') {
            loadSection('all_patients', 'all_patients_content');
        }
    }

    function navigateToSection(sectionId) {
        activateSection(sectionId);
        history.pushState(null, '', `dashboard.php?section=${sectionId}`);
    }

    navLinks.forEach(link => {
        link.addEventListener("click", (e) => {
            e.preventDefault();
            navigateToSection(link.dataset.section);
        });
    });

    // Quick access cards
    document.querySelectorAll(".quick-link[data-section]").forEach(link => {
        link.addEventListener("click", (e) => {
            e.preventDefault();
            navigateToSection(link.dataset.section);
        });
    });

    // Restore selected section from URL
    window.addEventListener("load", () => {
        const urlParams = new URLSearchParams(window.location.search);
        const sectionId = urlParams.get('section') || 'dashboard';

        if (document.getElementById(sectionId)) {
            activateSection(sectionId);
        } else {
            activateSection('dashboard');
        }
    });

    // Handle browser back and forward
    window.addEventListener("popstate", () => {
        const urlParams = new URLSearchParams(window.location.search);
        const sectionId = urlParams.get('section') || 'dashboard';

        if (document.getElementById(sectionId)) {
            activateSection(sectionId);
        }
    });

    // Logout confirmation
    document.addEventListener('DOMContentLoaded', function() {
        const logoutLink = document.getElementById('logout-link');

        if (logoutLink) {
            logoutLink.addEventListener('click', function(event) {
                event.preventDefault();

                const confirmation = confirm("Are you sure you want to log out?");

                if (confirmation) {
                    window.location.href = 'login.php';
                } else {
                    console.log("Logout canceled");
                }
            });
        }
    });
</script>

</body>
</html>
