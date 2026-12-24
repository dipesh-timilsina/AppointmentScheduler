
<?php
session_start();

include('../patients/connectiondb.php');

date_default_timezone_set('Asia/Kathmandu');

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $doctor_id = $conn->real_escape_string($_POST['doctor_id']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($doctor_id) || empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['password_message'] = "All fields are required!";
        $_SESSION['password_message_type'] = "error";
    } elseif ($new_password !== $confirm_password) {
        $_SESSION['password_message'] = "New passwords do not match!";
        $_SESSION['password_message_type'] = "error";
    } elseif (strlen($new_password) < 6) {
        $_SESSION['password_message'] = "New password must be at least 6 characters long!";
        $_SESSION['password_message_type'] = "error";
    } else {
        $stmt = $conn->prepare("SELECT password FROM doctors WHERE id = ?");
        $stmt->bind_param("i", $doctor_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();

            if (password_verify($current_password, $row['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                $stmt_update = $conn->prepare("UPDATE doctors SET password = ? WHERE id = ?");
                $stmt_update->bind_param("si", $hashed_password, $doctor_id);

                if ($stmt_update->execute()) {
                    $_SESSION['password_message'] = "Password updated successfully!";
                    $_SESSION['password_message_type'] = "success";
                } else {
                    $_SESSION['password_message'] = "Error updating password: " . $stmt_update->error;
                    $_SESSION['password_message_type'] = "error";
                }

                $stmt_update->close();

            } else {
                $_SESSION['password_message'] = "Current password is incorrect!";
                $_SESSION['password_message_type'] = "error";
            }

        } else {
            $_SESSION['password_message'] = "Doctor not found!";
            $_SESSION['password_message_type'] = "error";
        }

        $stmt->close();
    }

    header("Location: change_password.php");
    exit();
}

$doctors_query = "SELECT id, name FROM doctors ORDER BY name";
$doctors_result = mysqli_query($conn, $doctors_query);

$password_message = $_SESSION['password_message'] ?? '';
$password_message_type = $_SESSION['password_message_type'] ?? '';

unset($_SESSION['password_message']);
unset($_SESSION['password_message_type']);

$admin_name_display = "Admin";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Doctor Password | MyAppointment</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f6fc;
            font-family: Arial, Helvetica, sans-serif;
            overflow-x: hidden;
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
            width: 100%;
            cursor: pointer;
        }

        .sidebar-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.10);
        }

        .sidebar-link i {
            width: 19px;
            text-align: center;
            font-size: 15px;
        }

        .sidebar-link.active {
            color: #ffffff;
            background: linear-gradient(90deg, #2563eb, #3b82f6);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.25);
        }

        /* Doctors Dropdown */
        .dropdown {
            position: relative;
            width: 100%;
            margin-bottom: 7px;
        }

        .dropdown-trigger {
            border: none;
            background: transparent;
            text-align: left;
            font-family: inherit;
        }

        .dropdown-arrow {
            margin-left: auto;
            width: auto !important;
            font-size: 11px !important;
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

        .dropdown-menu a:hover {
            background: rgba(59, 130, 246, 0.25);
            color: #ffffff;
        }

        .dropdown-menu a.active {
            background: #2563eb;
            color: white;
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

        .content-card {
            background: white;
            border: 1px solid #e5eaf3;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 4px 15px rgba(15, 35, 75, 0.04);
        }

        .form-label {
            display: block;
            color: #334155;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #dbe3ef;
            border-radius: 9px;
            background: #ffffff;
            color: #1e293b;
            font-size: 14px;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }

        .submit-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            background: #2563eb;
            color: white;
            padding: 12px 22px;
            border: none;
            border-radius: 9px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .submit-button:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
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

        .message {
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 22px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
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

            .dropdown {
                grid-column: span 2;
            }

            main {
                padding: 22px !important;
            }

            .page-heading {
                font-size: 23px;
            }

            .content-card {
                padding: 20px;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/myappointment-responsive.css">
</head>

<body class="min-h-screen flex">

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

            <a href="dashboard.php?section=dashboard"
               class="sidebar-link">
                <i class="fas fa-th-large"></i>
                Dashboard
            </a>

            <a href="dashboard.php?section=appointments"
               class="sidebar-link">
                <i class="fas fa-calendar-day"></i>
                Appointments
            </a>

            <!-- Doctors Dropdown -->
            <div class="dropdown open">

                <button type="button"
                        class="sidebar-link dropdown-trigger active"
                        aria-expanded="true">

                    <i class="fas fa-user-md"></i>

                    <span>Doctors</span>

                    <i class="fas fa-chevron-down dropdown-arrow"></i>

                </button>

                <div class="dropdown-menu">

                    <a href="dashboard.php?section=doctors">
                        <i class="fas fa-users-cog"></i>
                        Manage Doctors
                    </a>

                    <a href="change_password.php" class="active">
                        <i class="fas fa-key"></i>
                        Change Password
                    </a>

                    <a href="forgot_password.php">
                        <i class="fas fa-unlock-alt"></i>
                        Forgot Password
                    </a>

                </div>

            </div>

            <a href="dashboard.php?section=patients"
               class="sidebar-link">
                <i class="fas fa-users"></i>
                Patients
            </a>

            <a href="dashboard.php?section=timings"
               class="sidebar-link">
                <i class="fas fa-clock"></i>
                Timings
            </a>

            <a href="dashboard.php?section=reports"
               class="sidebar-link">
                <i class="fas fa-chart-bar"></i>
                Reports
            </a>

            <div class="border-t border-blue-800 my-5"></div>

            <a href="logout.php"
               id="admin-logout-link"
               class="logout-link">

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

        <div class="max-w-5xl mx-auto">

            <!-- Page Header -->
            <div class="mb-8">

                <p class="text-sm text-gray-500 mb-2">
                    Administration / Doctors / Change Password
                </p>

                <h1 class="page-heading">
                    Change Doctor Password
                </h1>

                <p class="text-sm text-gray-500 mt-2">
                    Update the login password of a registered doctor.
                </p>

            </div>


            <!-- Notification -->
            <?php if ($password_message): ?>

                <div class="message <?php echo $password_message_type === 'success' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'; ?>">

                    <i class="fas <?php echo $password_message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> text-lg"></i>

                    <span>
                        <?php echo htmlspecialchars($password_message); ?>
                    </span>

                </div>

            <?php endif; ?>


            <!-- Form Card -->
            <div class="content-card">

                <div class="flex items-center gap-4 mb-7 pb-6 border-b border-gray-100">

                    <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                        <i class="fas fa-lock text-xl"></i>
                    </div>

                    <div>
                        <h2 class="text-lg font-bold text-[#142d63]">
                            Doctor Password Settings
                        </h2>

                        <p class="text-sm text-gray-500 mt-1">
                            Complete the fields below to change a doctor's password.
                        </p>
                    </div>

                </div>


                <form method="POST" action="change_password.php">

                    <!-- Select Doctor -->
                    <div class="mb-5">

                        <label for="doctor_id" class="form-label">
                            <i class="fas fa-user-md text-blue-600 mr-2"></i>
                            Select Doctor
                        </label>

                        <select name="doctor_id"
                                id="doctor_id"
                                class="form-control"
                                required>

                            <option value="">-- Select Doctor --</option>

                            <?php while ($doctor = mysqli_fetch_assoc($doctors_result)) : ?>

                                <option value="<?php echo $doctor['id']; ?>">
                                    <?php echo htmlspecialchars($doctor['name']); ?>
                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <!-- Current Password -->
                    <div class="mb-5">

                        <label for="current_password" class="form-label">
                            <i class="fas fa-key text-blue-600 mr-2"></i>
                            Current Password
                        </label>

                        <input type="password"
                               name="current_password"
                               id="current_password"
                               class="form-control"
                               placeholder="Enter current password"
                               required>

                    </div>


                    <!-- New Password -->
                    <div class="mb-5">

                        <label for="new_password" class="form-label">
                            <i class="fas fa-lock text-blue-600 mr-2"></i>
                            New Password
                        </label>

                        <input type="password"
                               name="new_password"
                               id="new_password"
                               class="form-control"
                               placeholder="Enter new password"
                               required>

                        <p class="text-xs text-gray-400 mt-2">
                            Password must contain at least 6 characters.
                        </p>

                    </div>


                    <!-- Confirm Password -->
                    <div class="mb-7">

                        <label for="confirm_password" class="form-label">
                            <i class="fas fa-check-circle text-blue-600 mr-2"></i>
                            Confirm New Password
                        </label>

                        <input type="password"
                               name="confirm_password"
                               id="confirm_password"
                               class="form-control"
                               placeholder="Re-enter new password"
                               required>

                    </div>


                    <!-- Submit -->
                    <div class="flex flex-wrap items-center gap-3">

                        <button type="submit" class="submit-button">
                            <i class="fas fa-save"></i>
                            Change Password
                        </button>

                        <a href="dashboard.php?section=doctors"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 font-semibold text-sm transition">

                            <i class="fas fa-arrow-left"></i>
                            Back to Doctors

                        </a>

                    </div>

                </form>

            </div>


            <!-- Security Information -->
            <div class="mt-6 bg-blue-50 border border-blue-100 rounded-xl p-5">

                <div class="flex items-start gap-3">

                    <i class="fas fa-shield-alt text-blue-600 text-xl mt-1"></i>

                    <div>

                        <h3 class="font-semibold text-blue-900 text-sm">
                            Security Reminder
                        </h3>

                        <p class="text-sm text-blue-800 mt-1 leading-6">
                            Always verify the doctor's current password before updating it.
                            The new password will be securely hashed before being stored.
                        </p>

                    </div>

                </div>

            </div>


            <!-- Footer -->
            <div class="text-center text-xs text-gray-400 mt-8">
                &copy; <?php echo date('Y'); ?> MyAppointment. All rights reserved.
            </div>

        </div>

    </main>


    <!-- JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // Doctors dropdown
            const dropdown = document.querySelector('.dropdown');
            const dropdownTrigger = document.querySelector('.dropdown-trigger');

            if (dropdown && dropdownTrigger) {

                dropdownTrigger.addEventListener('click', function() {

                    const isOpen = dropdown.classList.contains('open');

                    dropdown.classList.toggle('open');

                    dropdownTrigger.setAttribute(
                        'aria-expanded',
                        isOpen ? 'false' : 'true'
                    );

                });

            }

            // Logout confirmation
            const logoutLink = document.getElementById('admin-logout-link');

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
