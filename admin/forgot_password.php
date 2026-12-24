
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
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($doctor_id) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['password_message'] = "All fields are required!";
        $_SESSION['password_message_type'] = "error";
    } elseif ($new_password !== $confirm_password) {
        $_SESSION['password_message'] = "New passwords do not match!";
        $_SESSION['password_message_type'] = "error";
    } elseif (strlen($new_password) < 6) {
        $_SESSION['password_message'] = "New password must be at least 6 characters long!";
        $_SESSION['password_message_type'] = "error";
    } else {
        $stmt = $conn->prepare("SELECT id FROM doctors WHERE id = ?");
        $stmt->bind_param("i", $doctor_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            $stmt_update = $conn->prepare("UPDATE doctors SET password = ? WHERE id = ?");
            $stmt_update->bind_param("si", $hashed_password, $doctor_id);

            if ($stmt_update->execute()) {
                $_SESSION['password_message'] = "Password reset successfully!";
                $_SESSION['password_message_type'] = "success";
            } else {
                $_SESSION['password_message'] = "Error resetting password: " . $stmt_update->error;
                $_SESSION['password_message_type'] = "error";
            }

            $stmt_update->close();
        } else {
            $_SESSION['password_message'] = "Doctor not found!";
            $_SESSION['password_message_type'] = "error";
        }

        $stmt->close();
    }

    header("Location: forgot_password.php");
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
    <title>Reset Doctor Password | MyAppointment</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            overflow-x: hidden;
            font-family: Arial, sans-serif;
            background: #f3f6fc;
        }

        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: linear-gradient(180deg, #0b1739, #142d63);
            color: white;
            flex-shrink: 0;
        }

        .avatar-circle {
            width: 82px;
            height: 82px;
            border-radius: 50%;
            background: #263f73;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 14px;
            border: 3px solid #3b82f6;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .avatar-circle i {
            font-size: 32px;
            color: white;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            border-radius: 9px;
            color: #dbeafe;
            transition: 0.2s;
            text-decoration: none;
            font-size: 14px;
        }

        .nav-link:hover,
        .nav-link.active {
            background: #263f73;
            color: white;
        }

        .nav-link i:first-child {
            width: 22px;
            margin-right: 10px;
        }

        .dropdown-menu {
            display: none;
            position: static;
            margin-top: 5px;
            margin-left: 15px;
            border-left: 2px solid #3b82f6;
            padding-left: 10px;
        }

        .dropdown.open .dropdown-menu {
            display: block;
        }

        .dropdown-toggle {
            width: 100%;
            border: none;
            cursor: pointer;
            background: transparent;
            text-align: left;
        }

        .dropdown-arrow {
            transition: transform 0.2s;
        }

        .dropdown.open .dropdown-arrow {
            transform: rotate(180deg);
        }

        .dropdown-item {
            display: block;
            padding: 10px 12px;
            color: #cbd5e1;
            border-radius: 7px;
            text-decoration: none;
            font-size: 13px;
            transition: 0.2s;
        }

        .dropdown-item:hover,
        .dropdown-item.active {
            background: #263f73;
            color: white;
        }

        .main-content {
            flex: 1;
            min-width: 0;
            padding: 35px;
        }

        .content-card {
            background: white;
            border: 1px solid #e5eaf3;
            border-radius: 14px;
            padding: 28px;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
        }

        .form-input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #dbe2ee;
            border-radius: 8px;
            outline: none;
            background: #fff;
            transition: 0.2s;
        }

        .form-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }

        .primary-btn {
            background: #2563eb;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.2s;
        }

        .primary-btn:hover {
            background: #1d4ed8;
        }

        @media (max-width: 768px) {
            body {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-height: auto;
            }

            .sidebar-profile {
                display: flex;
                align-items: center;
                gap: 15px;
                text-align: left;
                margin-bottom: 20px;
            }

            .avatar-circle {
                width: 55px;
                height: 55px;
                margin: 0;
            }

            .avatar-circle i {
                font-size: 22px;
            }

            .main-content {
                padding: 20px;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/myappointment-responsive.css">
</head>

<body class="min-h-screen flex">

    <aside class="sidebar p-6">
        <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>


        <div class="sidebar-profile text-center mb-8">
            <div class="avatar-circle">
                <i class="fas fa-user-shield"></i>
            </div>

            <div>
                <h2 class="text-xl font-bold"><?php echo htmlspecialchars($admin_name_display); ?></h2>
                <p class="text-xs text-blue-200 mt-1">Administrator</p>
                <p class="text-xs text-blue-300 mt-2 font-semibold tracking-wider">MYAPPOINTMENT</p>
            </div>
        </div>

        <nav class="space-y-2">

            <a href="dashboard.php?section=dashboard" class="nav-link">
                <i class="fas fa-home"></i>
                Dashboard
            </a>

            <a href="dashboard.php?section=appointments" class="nav-link">
                <i class="fas fa-calendar-alt"></i>
                Appointments
            </a>

            <div class="dropdown open">

                <button type="button"
                    class="nav-link active dropdown-toggle"
                    id="doctorsDropdown"
                    aria-expanded="true">

                    <i class="fas fa-user-md"></i>
                    <span>Doctors</span>

                    <i class="fas fa-chevron-down ml-auto dropdown-arrow"></i>
                </button>

                <div class="dropdown-menu">

                    <a href="dashboard.php?section=doctors" class="dropdown-item">
                        <i class="fas fa-users-cog mr-2"></i>
                        Manage Doctors
                    </a>

                    <a href="change_password.php" class="dropdown-item">
                        <i class="fas fa-key mr-2"></i>
                        Change Password
                    </a>

                    <a href="forgot_password.php" class="dropdown-item active">
                        <i class="fas fa-lock mr-2"></i>
                        Forgot Password
                    </a>

                </div>
            </div>

            <a href="dashboard.php?section=patients" class="nav-link">
                <i class="fas fa-users"></i>
                Patients
            </a>

            <a href="dashboard.php?section=timings" class="nav-link">
                <i class="fas fa-clock"></i>
                Timings
            </a>

            <a href="logout.php" id="admin-logout-link"
                class="nav-link mt-8 bg-red-600 hover:bg-red-700 text-white justify-center">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>

        </nav>
    </aside>

    <main class="main-content">

        <div class="mb-8">
            <p class="text-sm text-gray-500 mb-2">
                Admin Panel / Doctors / Forgot Password
            </p>

            <h1 class="text-3xl font-bold text-gray-800">
                Reset Doctor Password
            </h1>

            <p class="text-gray-500 mt-2">
                Set a new password for an existing doctor account.
            </p>
        </div>

        <?php if ($password_message): ?>
            <div class="mb-6 p-4 rounded-lg border
                <?php echo $password_message_type === 'success'
                    ? 'bg-green-50 text-green-700 border-green-200'
                    : 'bg-red-50 text-red-700 border-red-200'; ?>">

                <i class="fas <?php echo $password_message_type === 'success'
                    ? 'fa-check-circle'
                    : 'fa-exclamation-circle'; ?> mr-2"></i>

                <?php echo htmlspecialchars($password_message); ?>
            </div>
        <?php endif; ?>

        <div class="content-card max-w-3xl">

            <div class="flex items-center gap-4 mb-7 pb-5 border-b border-gray-100">

                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                    <i class="fas fa-user-lock"></i>
                </div>

                <div>
                    <h2 class="text-xl font-bold text-gray-800">
                        Doctor Account Security
                    </h2>

                    <p class="text-sm text-gray-500 mt-1">
                        Choose a doctor and enter the new password.
                    </p>
                </div>

            </div>

            <form method="POST" action="forgot_password.php">

                <div class="mb-5">

                    <label for="doctor_id" class="block text-sm font-semibold text-gray-700 mb-2">
                        Select Doctor
                    </label>

                    <select name="doctor_id" id="doctor_id"
                        class="form-input" required>

                        <option value="">-- Select Doctor --</option>

                        <?php while ($doctor = mysqli_fetch_assoc($doctors_result)) : ?>

                            <option value="<?php echo htmlspecialchars($doctor['id']); ?>">
                                <?php echo htmlspecialchars($doctor['name']); ?>
                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="mb-5">

                    <label for="new_password" class="block text-sm font-semibold text-gray-700 mb-2">
                        New Password
                    </label>

                    <div class="relative">
                        <input type="password" name="new_password"
                            id="new_password" class="form-input pr-12"
                            placeholder="Enter new password" required>

                        <button type="button"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-blue-600"
                            onclick="togglePassword('new_password', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>

                </div>

                <div class="mb-7">

                    <label for="confirm_password" class="block text-sm font-semibold text-gray-700 mb-2">
                        Confirm Password
                    </label>

                    <div class="relative">
                        <input type="password" name="confirm_password"
                            id="confirm_password" class="form-input pr-12"
                            placeholder="Confirm new password" required>

                        <button type="button"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-blue-600"
                            onclick="togglePassword('confirm_password', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>

                </div>

                <div class="flex flex-wrap items-center gap-3">

                    <button type="submit" class="primary-btn">
                        <i class="fas fa-lock mr-2"></i>
                        Reset Password
                    </button>

                    <a href="dashboard.php?section=doctors"
                        class="px-5 py-3 rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 font-semibold text-sm">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Back to Doctors
                    </a>

                </div>

            </form>

        </div>

        <div class="mt-6 flex items-start gap-3 text-sm text-gray-500">
            <i class="fas fa-info-circle text-blue-500 mt-1"></i>
            <p>
                The new password must contain at least 6 characters.
                The password will be securely hashed before being saved.
            </p>
        </div>

    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            // Doctors dropdown
            const doctorsDropdown = document.getElementById('doctorsDropdown');
            const dropdownContainer = doctorsDropdown.closest('.dropdown');

            doctorsDropdown.addEventListener('click', function () {
                dropdownContainer.classList.toggle('open');

                const isOpen = dropdownContainer.classList.contains('open');
                doctorsDropdown.setAttribute('aria-expanded', isOpen);
            });

            // Logout confirmation
            const logoutLink = document.getElementById('admin-logout-link');

            if (logoutLink) {
                logoutLink.addEventListener('click', function (event) {
                    event.preventDefault();

                    if (confirm("Are you sure you want to log out?")) {
                        window.location.href = 'logout.php';
                    }
                });
            }

        });

        // Show/hide password
        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);
            const icon = button.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>

</body>
</html>
