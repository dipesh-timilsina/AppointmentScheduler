
<?php
include('connectiondb.php');
session_start();

$error = ""; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email_or_phone = $_POST['email_or_phone'];
    $password = $_POST['password'];

    $sql_check = "SELECT * FROM users WHERE email = ? OR phone = ?";
    $stmt = $conn->prepare($sql_check);
    $stmt->bind_param("ss", $email_or_phone, $email_or_phone);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['name'];

            $user_id = $row['id'];
            $check_appointment_query = "SELECT id FROM booked_appointments WHERE user_id = ?";
            $stmt = $conn->prepare($check_appointment_query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                header("Location: dash.php");
            } else {
                header("Location: appoint.php");
            }
            exit();
        } else {
            $error = "Incorrect password!";
        }
    } else {
        $error = "User not found!";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>MyAppointment - Patient Login</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #07152e 0%, #102b55 55%, #164e86 100%);
            min-height: 100vh;
        }

        .navbar {
            background: rgba(7, 21, 46, 0.96);
            border-bottom: 1px solid rgba(255,255,255,0.1);
            backdrop-filter: blur(12px);
        }

        .brand {
            letter-spacing: 0.3px;
        }

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background: #102b55;
            min-width: 190px;
            box-shadow: 0 12px 30px rgba(0,0,0,0.3);
            z-index: 20;
            right: 0;
            top: 100%;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 10px;
            overflow: hidden;
            margin-top: 12px;
        }

        .dropdown-content a {
            color: white;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            transition: background 0.2s;
        }

        .dropdown-content a:hover {
            background: #2563a6;
        }

        .show {
            display: block !important;
        }

        .login-card {
            background: rgba(255,255,255,0.98);
            border: 1px solid rgba(255,255,255,0.2);
            box-shadow: 0 25px 70px rgba(0,0,0,0.3);
        }

        .input-field {
            transition: all 0.2s ease;
        }

        .input-field:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.13);
        }

        .login-button {
            background: linear-gradient(135deg, #173d78, #2563b5);
            transition: all 0.25s ease;
        }

        .login-button:hover {
            background: linear-gradient(135deg, #102d5b, #1d4f91);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(37,99,235,0.25);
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

        .password-wrapper {
            position: relative;
        }

        @media (max-width: 640px) {
            .navbar-links {
                gap: 12px;
                font-size: 13px;
            }

            .navbar-brand-text {
                font-size: 17px;
            }

            .login-card {
                padding: 28px 22px;
            }
        }
    </style>
    <link rel="stylesheet" href="/assets/myappointment-responsive.css">
</head>

<body class="min-h-screen">

    <!-- Navigation -->
    <nav class="navbar fixed top-0 left-0 w-full z-30 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-5 py-4 flex justify-between items-center">

            <a href="#" class="brand flex items-center font-bold text-xl navbar-brand-text">
                <i class="fa-solid fa-briefcase-medical text-blue-400 text-2xl mr-3"></i>
                MyAppointment
            </a>

            <div class="navbar-links flex items-center gap-5">

                <a href="index.php" class="hover:text-blue-300 transition">
                    Home
                </a>

                <div class="dropdown">
                    <button onclick="toggleDropdown(event)"
                        class="hover:text-blue-300 transition inline-flex items-center">
                        Login <i class="fa fa-caret-down ml-2"></i>
                    </button>

                    <div id="loginDropdown" class="dropdown-content">
                        <a href="/patients/login.php">
                            <i class="fa-solid fa-user mr-2"></i> Patient Login
                        </a>
                        <a href="/doctor/login.php">
                            <i class="fa-solid fa-user-doctor mr-2"></i> Doctor Login
                        </a>
                        <a href="/admin/login.php">
                            <i class="fa-solid fa-user-shield mr-2"></i> Admin Login
                        </a>
                    </div>
                </div>

                <a href="signup.php" class="hover:text-blue-300 transition hidden sm:inline">
                    Register
                </a>

                <button onclick="redirectToBooking()"
                    class="bg-white text-blue-900 py-2 px-4 rounded-lg font-semibold hover:bg-blue-100 transition hidden sm:inline">
                    Book Appointment
                </button>

            </div>
        </div>
    </nav>

    <!-- Login Section -->
    <main class="min-h-screen flex justify-center items-center px-5 pt-28 pb-12">

        <div class="w-full max-w-md">

            <div class="text-center mb-7">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-blue-500/20 border border-blue-300/30 mb-4">
                    <i class="fa-solid fa-user text-3xl text-blue-200"></i>
                </div>

                <h1 class="text-3xl font-bold text-white mb-2">
                    Welcome Back
                </h1>

                <p class="text-blue-100 text-sm">
                    Sign in to manage your appointments
                </p>
            </div>

            <div class="login-card rounded-2xl p-9 w-full">
            <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>


                <h2 class="text-2xl font-bold text-gray-800 text-center mb-2">
                    Patient Login
                </h2>

                <p class="text-gray-500 text-sm text-center mb-7">
                    Access your MyAppointment account
                </p>

                <?php if (!empty($error)): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm text-center mb-5">
                        <i class="fa-solid fa-circle-exclamation mr-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-5" id="loginForm">

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Email or Phone
                        </label>

                        <div class="relative">
                            <i class="fa-solid fa-user absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>

                            <input
                                type="text"
                                name="email_or_phone"
                                placeholder="Enter your email or phone"
                                required
                                value="<?php echo htmlspecialchars($email_or_phone ?? ''); ?>"
                                class="input-field w-full pl-11 pr-4 py-3 border border-gray-300 rounded-lg focus:outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Password
                        </label>

                        <div class="password-wrapper">
                            <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>

                            <input
                                type="password"
                                name="password"
                                placeholder="Enter your password"
                                required
                                id="password"
                                class="input-field w-full pl-11 pr-12 py-3 border border-gray-300 rounded-lg focus:outline-none"
                            />

                            <i class="fa-solid fa-eye toggle-password"
                               id="togglePassword"
                               title="Show/Hide Password"
                               onclick="togglePasswordVisibility()"></i>
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="login-button w-full text-white py-3 rounded-lg font-semibold shadow-md">
                        <i class="fa-solid fa-right-to-bracket mr-2"></i>
                        Login to Account
                    </button>

                    <div class="text-center pt-2 space-y-3">

                        <p class="text-gray-600 text-sm">
                            Don't have an account?
                            <a href="signup.php" class="text-blue-700 font-semibold hover:underline">
                                Sign Up
                            </a>
                        </p>

                        <p class="text-gray-600 text-sm">
                            Forgot your password?
                            <a href="forgot_password.php" class="text-blue-700 font-semibold hover:underline">
                                Reset Password
                            </a>
                        </p>

                    </div>

                </form>
            </div>

            <p class="text-center text-blue-100/70 text-xs mt-6">
                <i class="fa-solid fa-shield-halved mr-1"></i>
                Your account and appointment information are protected.
            </p>

        </div>
    </main>

    <!-- Scripts -->
    <script>
        function redirectToBooking() {
            window.location.href = "login.php";
        }

        function toggleDropdown(event) {
            event.stopPropagation();
            document.getElementById("loginDropdown").classList.toggle("show");
        }

        window.onclick = function (event) {
            if (!event.target.matches('.dropdown button')) {
                var dropdowns = document.getElementsByClassName("dropdown-content");
                for (var i = 0; i < dropdowns.length; i++) {
                    var openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        };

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
