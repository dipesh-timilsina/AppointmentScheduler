<?php
$currentYear = date("Y");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#101d38">
    <meta name="description" content="Book healthcare appointments, connect with doctors, and manage your visits with MyAppointment.">
    <title>MyAppointment | Healthcare Made Simple</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="/assets/myappointment-responsive.css">
    <style>
        html { scroll-behavior: smooth; scroll-padding-top: 90px; }
        body { font-family: Inter, 'Segoe UI', Tahoma, sans-serif; }
        .site-nav { background: rgba(16,29,56,.96); backdrop-filter: blur(14px); }
        .nav-link { transition: color .2s ease; }
        .nav-link:hover { color: #93c5fd; }
        .dropdown-menu { display:none; }
        .dropdown-menu.open { display:block; }
        .hero-bg {
            background:
              radial-gradient(circle at 82% 22%, rgba(59,130,246,.17), transparent 28rem),
              radial-gradient(circle at 8% 85%, rgba(96,165,250,.13), transparent 25rem),
              linear-gradient(135deg,#f8fbff,#edf4ff);
        }
        .hero-panel { background: linear-gradient(145deg,#172554,#1e40af); }
        .soft-shadow { box-shadow: 0 24px 70px rgba(15,35,75,.14); }
        .float-card { animation: float 5s ease-in-out infinite; }
        @keyframes float { 0%,100% { transform:translateY(0) } 50% { transform:translateY(-9px) } }
        .feature-card { transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease; }
        .feature-card:hover { transform:translateY(-5px); border-color:#93c5fd; box-shadow:0 18px 40px rgba(30,64,175,.09); }
        .primary-btn { transition: transform .2s ease, box-shadow .2s ease, background .2s ease; }
        .primary-btn:hover { transform:translateY(-2px); box-shadow:0 12px 25px rgba(37,99,235,.24); }
        @media (max-width:767px) {
            .mobile-menu { display:none; }
            .mobile-menu.open { display:flex; }
            .hero-title { font-size:clamp(2.35rem, 10vw, 3.7rem); }
            .hero-panel { padding:1.25rem; }
        }
        @media (prefers-reduced-motion:reduce) {
            *,*::before,*::after { animation:none!important; transition:none!important; scroll-behavior:auto!important; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">

    <header class="site-nav fixed inset-x-0 top-0 z-50 text-white shadow-lg">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 md:px-8" aria-label="Main navigation">
            <a href="/" class="flex items-center gap-3 text-xl font-extrabold tracking-tight md:text-2xl" aria-label="MyAppointment home">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 shadow-lg">
                    <i class="fa-solid fa-heart-pulse text-lg" aria-hidden="true"></i>
                </span>
                <span>MyAppointment</span>
            </a>

            <button id="mobileMenuButton" type="button" class="flex h-11 w-11 items-center justify-center rounded-xl border border-white/15 text-xl hover:bg-white/10 md:hidden" aria-label="Open navigation menu" aria-expanded="false" aria-controls="siteMenu">
                <i id="mobileMenuIcon" class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>

            <div id="siteMenu" class="mobile-menu absolute left-0 right-0 top-full flex-col gap-1 border-t border-white/10 bg-[#101d38] px-5 py-4 shadow-xl md:static md:flex md:flex-row md:items-center md:gap-7 md:border-0 md:bg-transparent md:p-0 md:shadow-none">
                <a href="/" class="nav-link rounded-lg px-3 py-2 font-semibold text-blue-300">Home</a>

                <div class="relative">
                    <button id="loginMenuButton" type="button" class="nav-link flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left font-medium" aria-expanded="false" aria-controls="loginMenu">
                        Login <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                    </button>
                    <div id="loginMenu" class="dropdown-menu mt-1 overflow-hidden rounded-xl border border-white/10 bg-[#172554] shadow-xl md:absolute md:right-0 md:mt-3 md:w-56">
                        <a href="/patients/login.php" class="block px-4 py-3 text-sm hover:bg-blue-600"><i class="fa-solid fa-user mr-2 w-4"></i>Patient Login</a>
                        <a href="/doctor/login.php" class="block px-4 py-3 text-sm hover:bg-blue-600"><i class="fa-solid fa-user-doctor mr-2 w-4"></i>Doctor Login</a>
                        <a href="/admin/login.php" class="block px-4 py-3 text-sm hover:bg-blue-600"><i class="fa-solid fa-user-shield mr-2 w-4"></i>Admin Login</a>
                    </div>
                </div>

                <a href="/patients/signup.php" class="nav-link rounded-lg px-3 py-2 font-medium">Register</a>
                <a href="/patients/login.php" class="primary-btn mt-2 inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 font-bold text-white shadow-lg hover:bg-blue-500 md:mt-0">
                    Book Appointment <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i>
                </a>
            </div>
        </nav>
    </header>

    <main>
        <section class="hero-bg flex min-h-[760px] items-center px-5 pb-20 pt-32 md:min-h-screen md:px-8 md:pb-24">
            <div class="mx-auto grid w-full max-w-7xl items-center gap-14 lg:grid-cols-2 lg:gap-16">
                <div class="max-w-2xl">
                    <div class="mb-7 inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white/80 px-4 py-2 text-xs font-extrabold tracking-widest text-blue-700 shadow-sm">
                        <i class="fa-solid fa-heart-pulse" aria-hidden="true"></i> YOUR HEALTH, OUR PRIORITY
                    </div>
                    <h1 class="hero-title mb-6 text-5xl font-black leading-[1.08] tracking-tight text-slate-900 md:text-6xl">
                        Healthcare made <span class="text-blue-600">simpler.</span><br>
                        Appointments made <span class="text-blue-600">easier.</span>
                    </h1>
                    <p class="mb-9 max-w-xl text-base leading-8 text-slate-600 md:text-lg">
                        Your healthcare journey starts here. Book appointments, connect with doctors, and manage your visits through one convenient platform.
                    </p>
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <a href="/patients/login.php" class="primary-btn inline-flex items-center justify-center gap-3 rounded-xl bg-blue-600 px-7 py-4 font-bold text-white shadow-lg hover:bg-blue-700">
                            Book an Appointment <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                        <a href="/patients/signup.php" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white/70 px-7 py-4 font-bold text-slate-700 transition hover:border-blue-500 hover:text-blue-600">
                            Create Account
                        </a>
                    </div>
                    <div class="stagezero-credit stagezero-credit--hero"><img src="assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>
                    <div class="mt-9 flex flex-wrap gap-x-6 gap-y-3 text-sm font-medium text-slate-600">
                        <span class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-blue-600"></i> Easy booking</span>
                        <span class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-blue-600"></i> Convenient scheduling</span>
                        <span class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-blue-600"></i> Simple management</span>
                    </div>
                </div>

                <div class="relative mx-auto w-full max-w-lg">
                    <div class="absolute inset-8 rounded-full bg-blue-300/50 blur-3xl"></div>
                    <div class="hero-panel soft-shadow relative rounded-[2rem] p-5 text-white sm:p-8">
                        <div class="mb-6 flex items-center justify-between">
                            <div><p class="text-sm text-blue-200">Welcome to</p><h2 class="text-2xl font-extrabold">MyAppointment</h2></div>
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15"><i class="fa-solid fa-heart-pulse text-2xl"></i></span>
                        </div>
                        <div class="rounded-2xl bg-white p-5 text-slate-800 shadow-xl sm:p-6">
                            <div class="mb-5 flex items-center justify-between gap-3">
                                <div><p class="text-sm text-slate-400">Healthcare access</p><h3 class="text-xl font-extrabold">Made convenient</h3></div>
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-600"><i class="fa-solid fa-calendar-check text-2xl"></i></span>
                            </div>
                            <div class="space-y-3">
                                <div class="flex items-center gap-4 rounded-xl bg-blue-50 p-4"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white"><i class="fa-solid fa-user-doctor text-lg"></i></span><div><h4 class="font-bold">Connect with doctors</h4><p class="text-xs leading-5 text-slate-500">Access your healthcare professionals</p></div></div>
                                <div class="flex items-center gap-4 rounded-xl bg-indigo-50 p-4"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white"><i class="fa-solid fa-clock text-lg"></i></span><div><h4 class="font-bold">Manage appointments</h4><p class="text-xs leading-5 text-slate-500">Organize your visits conveniently</p></div></div>
                                <div class="flex items-center gap-4 rounded-xl bg-sky-50 p-4"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-600 text-white"><i class="fa-solid fa-shield-heart text-lg"></i></span><div><h4 class="font-bold">Simple experience</h4><p class="text-xs leading-5 text-slate-500">A convenient appointment platform</p></div></div>
                            </div>
                        </div>
                        <p class="mt-6 text-center text-sm font-medium text-blue-200"><i class="fa-solid fa-heart mr-2"></i>Your health matters.</p>
                    </div>
                    <div class="float-card absolute -bottom-6 -left-3 hidden rounded-2xl bg-white p-4 shadow-xl sm:block md:-left-8">
                        <div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600"><i class="fa-solid fa-check-circle text-xl"></i></span><div><p class="text-sm font-bold text-slate-800">Easy & convenient</p><p class="text-xs text-slate-500">Appointment management</p></div></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-white px-5 py-20 md:px-8 md:py-24">
            <div class="mx-auto max-w-7xl">
                <div class="mx-auto mb-14 max-w-2xl text-center">
                    <p class="mb-3 text-xs font-extrabold tracking-[.2em] text-blue-600">WHY MYAPPOINTMENT</p>
                    <h2 class="mb-4 text-3xl font-black tracking-tight text-slate-900 md:text-4xl">Everything you need in one place</h2>
                    <p class="leading-7 text-slate-500">A simple and convenient way to organize your healthcare appointments and connect with medical professionals.</p>
                </div>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <article class="feature-card rounded-2xl border border-slate-200 bg-slate-50 p-7 md:p-8">
                        <span class="mb-6 flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-100 text-blue-600"><i class="fa-solid fa-calendar-plus text-2xl"></i></span>
                        <h3 class="mb-3 text-xl font-extrabold text-slate-900">Easy appointment booking</h3>
                        <p class="text-sm leading-7 text-slate-500">Book your appointments through a simple and convenient online process.</p>
                    </article>
                    <article class="feature-card rounded-2xl border border-slate-200 bg-slate-50 p-7 md:p-8">
                        <span class="mb-6 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-100 text-indigo-600"><i class="fa-solid fa-user-doctor text-2xl"></i></span>
                        <h3 class="mb-3 text-xl font-extrabold text-slate-900">Doctor management</h3>
                        <p class="text-sm leading-7 text-slate-500">Connect with healthcare professionals and manage your consultation appointments.</p>
                    </article>
                    <article class="feature-card rounded-2xl border border-slate-200 bg-slate-50 p-7 md:p-8 sm:col-span-2 lg:col-span-1">
                        <span class="mb-6 flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-100 text-sky-600"><i class="fa-solid fa-clock text-2xl"></i></span>
                        <h3 class="mb-3 text-xl font-extrabold text-slate-900">Convenient scheduling</h3>
                        <p class="text-sm leading-7 text-slate-500">Keep your appointments organized and manage your scheduled visits easily.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="bg-[#101d38] px-5 py-20 text-center md:px-8">
            <div class="mx-auto max-w-3xl">
                <span class="mb-5 inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-500/15 text-3xl text-blue-400"><i class="fa-solid fa-heart-pulse"></i></span>
                <h2 class="mb-5 text-3xl font-black leading-tight text-white md:text-4xl">Take the first step towards better healthcare.</h2>
                <p class="mb-8 leading-7 text-slate-300">Make your healthcare appointments simpler and more convenient with MyAppointment.</p>
                <a href="/patients/login.php" class="primary-btn inline-flex items-center justify-center gap-3 rounded-xl bg-blue-600 px-8 py-4 font-bold text-white shadow-lg hover:bg-blue-500">Book Your Appointment <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </section>
    </main>

    <footer class="bg-[#0b1429] px-5 py-8 text-slate-400 md:px-8">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 text-center md:flex-row md:text-left">
            <a href="/" class="flex items-center gap-2 text-lg font-extrabold text-white"><i class="fa-solid fa-heart-pulse text-blue-500"></i>MyAppointment</a>
            <p class="text-sm">&copy; <?php echo $currentYear; ?> MyAppointment. All Rights Reserved.</p>
            <p class="text-xs">Your health, our priority.</p>
        </div>
    </footer>

    <script>
        const mobileMenuButton = document.getElementById('mobileMenuButton');
        const mobileMenu = document.getElementById('siteMenu');
        const mobileMenuIcon = document.getElementById('mobileMenuIcon');
        const loginMenuButton = document.getElementById('loginMenuButton');
        const loginMenu = document.getElementById('loginMenu');

        mobileMenuButton.addEventListener('click', () => {
            const isOpen = mobileMenu.classList.toggle('open');
            mobileMenuButton.setAttribute('aria-expanded', String(isOpen));
            mobileMenuButton.setAttribute('aria-label', isOpen ? 'Close navigation menu' : 'Open navigation menu');
            mobileMenuIcon.className = isOpen ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
            if (!isOpen) {
                loginMenu.classList.remove('open');
                loginMenuButton.setAttribute('aria-expanded', 'false');
            }
        });

        loginMenuButton.addEventListener('click', (event) => {
            event.stopPropagation();
            const isOpen = loginMenu.classList.toggle('open');
            loginMenuButton.setAttribute('aria-expanded', String(isOpen));
        });

        document.addEventListener('click', (event) => {
            if (!loginMenu.contains(event.target) && !loginMenuButton.contains(event.target)) {
                loginMenu.classList.remove('open');
                loginMenuButton.setAttribute('aria-expanded', 'false');
            }
            if (window.innerWidth < 768 && !mobileMenu.contains(event.target) && !mobileMenuButton.contains(event.target)) {
                mobileMenu.classList.remove('open');
                mobileMenuButton.setAttribute('aria-expanded', 'false');
                mobileMenuButton.setAttribute('aria-label', 'Open navigation menu');
                mobileMenuIcon.className = 'fa-solid fa-bars';
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                mobileMenu.classList.remove('open');
                mobileMenuButton.setAttribute('aria-expanded', 'false');
                mobileMenuIcon.className = 'fa-solid fa-bars';
            }
        });
    </script>
</body>
</html>
