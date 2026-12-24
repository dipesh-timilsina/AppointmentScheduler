
<?php
include('../patients/connectiondb.php');
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if ($conn) {
        $stmt = $conn->prepare("SELECT * FROM admin_users WHERE username = ?");
        if ($stmt === false) {
            die("Error preparing statement: " . $conn->error);
        }

        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result === false) {
            die("Error executing query: " . $stmt->error);
        }

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Incorrect password!";
            }
        } else {
            $error = "Admin not found!";
        }
    } else {
        $error = "Database connection failed!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login | MyAppointment</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f3f6fc;
        }

        .navbar {
            background: #0b1739;
        }

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background: #142d63;
            min-width: 190px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            z-index: 20;
            right: 0;
            top: 35px;
            border-radius: 10px;
            overflow: hidden;
        }

        .dropdown-content a {
            color: white;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            transition: background 0.2s;
        }

        .dropdown-content a:hover {
            background: #2563eb;
        }

        .show {
            display: block !important;
        }

        .login-background {
            background:
                radial-gradient(circle at 15% 20%, rgba(59,130,246,0.12), transparent 30%),
                radial-gradient(circle at 85% 85%, rgba(37,99,235,0.10), transparent 30%),
                #f3f6fc;
        }

        .login-card {
            box-shadow: 0 20px 60px rgba(15,35,75,0.10);
        }

        .login-btn {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            transition: all 0.25s ease;
        }

        .login-btn:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(37,99,235,0.25);
        }

        .input-field:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
            outline: none;
        }

        .password-wrapper {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 16px;
            transform: translateY(-50%);
            cursor: pointer;
            color: #718096;
            transition: color 0.2s;
        }

        .toggle-password:hover {
            color: #2563eb;
        }

        @media(max-width: 640px) {
            .nav-links .home-link,
            .nav-links .register-link,
            .nav-links .book-link {
                display: none;
            }

            .login-card {
                margin-top: 105px;
                margin-bottom: 30px;
            }
        }
    </style>
    <link rel="stylesheet" href="/assets/myappointment-responsive.css">
</head>

<body class="min-h-screen">

    <!-- Navigation -->
    <nav class="navbar fixed top-0 left-0 w-full z-50 px-5 md:px-10 py-4 text-white shadow-lg">

        <div class="max-w-7xl mx-auto flex justify-between items-center">

            <a href="../patients/index.php" class="text-xl md:text-2xl font-bold flex items-center gap-2">
                <i class="fa-solid fa-briefcase-medical text-blue-400"></i>
                <span>MyAppointment</span>
            </a>

            <div class="nav-links flex items-center gap-5 text-sm md:text-base">

                <a href="../patients/index.php" class="home-link hover:text-blue-300 transition">
                    Home
                </a>

                <div class="dropdown">
                    <button onclick="toggleDropdown(event)"
                            class="inline-flex items-center gap-2 hover:text-blue-300 transition">
                        Login
                        <i class="fa fa-caret-down"></i>
                    </button>

                    <div id="loginDropdown" class="dropdown-content">
                        <a href="/patients/login.php">
                            <i class="fas fa-user mr-2"></i> Login as Patient
                        </a>

                        <a href="/doctor/login.php">
                            <i class="fas fa-user-md mr-2"></i> Login as Doctor
                        </a>

                        <a href="/admin/login.php">
                            <i class="fas fa-user-shield mr-2"></i> Login as Admin
                        </a>
                    </div>
                </div>

                <span class="register-link text-gray-500 cursor-not-allowed">
                    Register
                </span>

                <button class="book-link bg-gray-600/50 text-gray-300 px-4 py-2 rounded-lg cursor-not-allowed"
                        disabled>
                    Book Appointment
                </button>

            </div>
        </div>
    </nav>


    <!-- Login Section -->
    <main class="login-background min-h-screen flex justify-center items-center px-5 pt-24 pb-10">

        <div class="login-card bg-white rounded-2xl p-7 sm:p-10 w-full max-w-md border border-gray-100">
            <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>


            <!-- Admin Icon -->
            <div class="flex justify-center mb-5">
                <div class="w-20 h-20 rounded-2xl bg-blue-50 flex items-center justify-center">
                    <i class="fas fa-user-shield text-4xl text-blue-600"></i>
                </div>
            </div>

            <!-- Heading -->
            <div class="text-center mb-8">

                <p class="text-blue-600 text-sm font-bold uppercase tracking-widest mb-2">
                    Administration Portal
                </p>

                <h1 class="text-3xl font-extrabold text-[#10234b]">
                    Welcome Back
                </h1>

                <p class="text-gray-500 text-sm mt-3">
                    Sign in to manage the MyAppointment platform.
                </p>

            </div>


            <!-- Login Form -->
            <form method="POST" class="space-y-5">

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Username
                    </label>

                    <div class="relative">
                        <i class="fas fa-user absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>

                        <input
                            type="text"
                            name="username"
                            placeholder="Enter your username"
                            required
                            class="input-field w-full pl-11 pr-4 py-3.5 border border-gray-200 rounded-xl text-gray-700 transition">
                    </div>
                </div>


                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Password
                    </label>

                    <div class="password-wrapper">
                        <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>

                        <input
                            type="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                            id="password"
                            class="input-field w-full pl-11 pr-12 py-3.5 border border-gray-200 rounded-xl text-gray-700 transition">

                        <i class="fa-solid fa-eye toggle-password"
                           id="togglePassword"
                           title="Show/Hide Password"
                           onclick="togglePasswordVisibility()"></i>
                    </div>
                </div>


                <button type="submit"
                        class="login-btn w-full text-white py-3.5 rounded-xl font-bold shadow-md">

                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Login to Admin Portal

                </button>

                <p class="text-center text-sm text-gray-500 pt-1">
                    Forgot your password?

                    <a href="forgot_password1.php"
                       class="text-blue-600 font-semibold hover:text-blue-800 hover:underline">
                        Reset Password
                    </a>
                </p>

            </form>


            <!-- Error Message -->
            <?php if (!empty($error)): ?>

                <div class="mt-5 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl text-sm font-semibold text-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>

            <?php endif; ?>


            <div class="mt-8 pt-5 border-t border-gray-100 text-center">

                <a href="../patients/index.php"
                   class="text-sm text-blue-600 hover:text-blue-800 font-semibold transition">

                    <i class="fas fa-arrow-left mr-1"></i>
                    Back to Homepage

                </a>

            </div>

        </div>

    </main>


    <!-- Footer -->
    <footer class="bg-[#0b1739] text-blue-200 text-center py-4 text-xs">
        © <?php echo date('Y'); ?> MyAppointment. All rights reserved.
    </footer>


    <script>
        function redirectToBooking() {
            window.location.href = "../login.php";
        }

        function toggleDropdown(event) {
            event.stopPropagation();
            document.getElementById("loginDropdown").classList.toggle("show");
        }

        // Close dropdown when clicking outside
        window.onclick = function(event) {
            if (!event.target.closest('.dropdown')) {
                var dropdowns = document.getElementsByClassName("dropdown-content");

                for (var i = 0; i < dropdowns.length; i++) {
                    dropdowns[i].classList.remove('show');
                }
            }
        };

        // Show / Hide Password
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('togglePassword');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>

</body>
</html>
