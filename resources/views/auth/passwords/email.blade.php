<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* Apply Montserrat font globally */
        body {
            font-family: 'Montserrat', sans-serif;
        }

        /* Outline pill button used on landing page hero */
        .btn-outline-safe {
            border: 4px solid #c7da30;
            color: #38b6ff;
            border-radius: 9999px;
            transition: transform 0.2s ease;
        }

        /* Custom thick border and large rounding for the "Outer Square" effect */
        .outer-square {
            border: 3px solid #c7da30;
            border-radius: 1.5rem;
        }

        /* ============================================================
           DESKTOP ONLY (900px+): match the admin login page
           ============================================================ */
        @media (min-width: 900px) {
            /* Header + logo */
            .admin-header-wrap { position: relative; height: 100px; min-height: 100px; padding: 0 !important; container-type: inline-size; }
            .admin-logo-link { position: absolute !important; left: 30px !important; top: 16px !important; z-index: 40; display: block !important; margin-left: 1rem; }
            .admin-logo { width: 260px !important; height: auto !important; object-fit: contain !important; object-position: left center !important; display: block !important; }

            /* Navigation */
            .admin-nav { display: block !important; position: absolute; left: 0; top: 67px; width: 100%; height: 1.786cqw; font-family: Montserrat, sans-serif; font-size: 1.462cqw; line-height: 1.786cqw; font-weight: 400; z-index: 30; gap: 0; }
            .admin-nav a { position: absolute; top: 0; color: #000; text-decoration: none; white-space: nowrap; cursor: pointer; }
            .admin-nav a:hover { color: #c7da30; }
            .admin-nav .back { left: 56.003cqw; }
            .admin-nav .home { left: 62.328cqw; }
            .admin-nav .about { left: 68.521cqw; }
            .admin-nav .workshops { left: 76.852cqw; }
            .admin-nav .contact { left: 86.574cqw; }

            /* Page title + green box */
            .forgot-main { min-height: 100vh; padding-top: 130px !important; padding-bottom: 80px; }
            .forgot-wrap { max-width: 42rem !important; padding: 0 1rem !important; }
            .forgot-title { font-size: 1.875rem; letter-spacing: 2px; }
            .forgot-box { border-width: 4px !important; padding: 2rem !important; box-shadow: none !important; }

            /* Footer */
            .page-footer { padding-top: 25px !important; padding-bottom: 22px !important; }
        }
        @media (min-width: 1024px) {
            .admin-logo-link { margin-left: 2.5rem; }
            .forgot-main { padding-top: 150px !important; }
            .page-footer p { position: relative !important; left: 50px !important; }
        }
        @media (min-width: 1440px) {
            .page-footer img { position: relative !important; left: -15px !important; }
        }
    </style>
</head>

<body class="bg-white flex flex-col min-h-screen">

    <!-- Header -->
    <header class="admin-header fixed top-0 left-0 w-full bg-white z-50 ">

        <div class="flex justify-between items-center w-full px-6 lg:px-8 py-2 admin-header-wrap">

            <!-- Logo -->
            <div class="flex items-center admin-logo-link">
                <img
                    src="{{ asset('images/logo.png') }}"
                    alt="Safe Space Logo"
                    class="
                        w-[120px]
                        sm:w-[140px]
                        md:w-[170px]
                        lg:w-[190px]
                        xl:w-[200px]
                        2xl:w-[300px]
                        h-auto
                        object-contain
                        flex-shrink-0 admin-logo">
            </div>

            <!-- Top Right Links -->
            <div class="flex items-center gap-4">

                <!-- Desktop Navigation -->
                <nav class="hidden md:flex items-center gap-6 lg:gap-8 xl:gap-10
                    font-[Montserrat]
                    text-[18px]
                    lg:text-[18px]
                    xl:text-[20px] admin-nav" aria-label="Primary">

                    <a href="javascript:void(0);" onclick="window.history.back();"
                        class="back transition-colors hover:!text-[#c7da30]" style="color: black; text-decoration: none;">
                        Back
                    </a>

                    <a href="{{ route('landing-page') }}"
                        class="home text-black transition-colors hover:!text-[#c7da30]">
                        Home
                    </a>

                    <a href="{{ route('about-us') }}"
                        class="about text-black transition-colors hover:!text-[#c7da30]">
                        About Us
                    </a>

                    <a href="{{ rtrim(config('tekete.workshop_booking_url'), '/') }}/workshops"
                        class="workshops text-black transition-colors hover:!text-[#c7da30]">
                        Workshops
                    </a>

                    <a href="{{ route('contact-us') }}"
                        class="contact text-black transition-colors hover:!text-[#c7da30]">
                        Contact Us
                    </a>

                </nav>

                <!-- Mobile Hamburger Menu -->
                <div class="md:hidden">
                    <button id="mobile-menu-button"
                        onclick="toggleMobileMenu()"
                        class="p-2 rounded-md text-[#c7da30] hover:bg-gray-100">

                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16" />
                        </svg>

                    </button>
                </div>

            </div>

        </div>
    </header>

    <!-- Mobile Menu -->
    <div id="mobile-menu" class="fixed inset-0 z-[200] hidden">
        <div class="fixed inset-0 bg-black bg-opacity-50" onclick="toggleMobileMenu()"></div>

        <div id="mobile-menu-slide"
            class="fixed top-0 right-0 h-full w-64 bg-white shadow-2xl translate-x-full transition-transform duration-300 ease-in-out">
            <div class="flex items-center justify-start px-4 pt-16 pb-4">
                <button type="button" onclick="toggleMobileMenu()" class="p-2 rounded-md text-[#c7da30] hover:bg-gray-100 focus:outline-none">
                    <svg class="h-8 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="mt-8 px-6 space-y-2 pb-8 text-[17px]">
                <a href="javascript:void(0);"
                    onclick="window.history.back(); toggleMobileMenu();" class="block py-3 text-[#38b6ff]"> Back</a>

                <a href="{{ route('landing-page') }}" onclick="toggleMobileMenu()" class="block py-3 text-[#38b6ff] hover:text-[#c7da30] transition-colors">Home</a>
                <a href="{{ route('about-us') }}" onclick="toggleMobileMenu()" class="block py-3 text-[#38b6ff] hover:text-[#c7da30] transition-colors">About Us</a>
                <a href="{{ rtrim(config('tekete.workshop_booking_url'), '/') }}/workshops" onclick="toggleMobileMenu()" class="block py-3 text-[#38b6ff] hover:text-[#c7da30] transition-colors">Workshops</a>
                <a href="{{ route('contact-us') }}" onclick="toggleMobileMenu()" class="block py-3 text-[#38b6ff] hover:text-[#c7da30] transition-colors">Contact Us</a>

            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <main class="flex-grow flex items-center justify-center pt-32 px-4 forgot-main">
        <div class="w-full mx-auto p-4 forgot-wrap" style="max-width: 650px;">
            <h2 class="text-2xl sm:text-3xl font-bold mb-8 text-black uppercase text-center forgot-title">
                Forgot Your Password
            </h2>

            <!-- Outer Square -->
            <div class="bg-white p-8 sm:p-10 shadow-2xl w-full outer-square forgot-box">
                @if (session('status'))
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4 rounded-md"
                        role="alert">
                        {{ session('status') }}
                    </div>
                @endif

                <!-- Form -->
                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="mb-6">
                        <label for="email" class="block text-gray-700 text-sm font-bold mb-2 text-left">
                            Email Address
                        </label>
                        <input id="email" type="email"
                            class="shadow appearance-none rounded-md w-full py-4 px-4 text-gray-700 leading-tight focus:outline-none focus:shadow-outline bg-white border-[3px] border-[#c7da30] @error('email') border-red-500 @enderror"
                            name="email" value="{{ old('email') }}" required autocomplete="email" autofocus
                            placeholder="Enter your email address"
                            style="border-color: #c7da30; font-size: 13px; color: rgb(128 128 128 / 0.63);" />
                        @error('email')
                            <span class="text-red-500 text-xs mt-1 block text-left">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex flex-col space-y-4 pt-2">
                        <!-- Submit button -->
                        <button type="submit"
                            class="w-full mx-auto block shadow-md text-center focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#c7da30] btn-outline-safe"
                            style="height: 60px; font-size: 15px; display: flex; align-items: center; justify-content: center;">
                            Send Password Reset Link
                        </button>

                        <!-- Back button (KEEP as secondary option) -->
                        <a href="{{ route('school-admin') }}"
                            class="w-full mx-auto block shadow-md text-center focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#c7da30] btn-outline-safe"
                            style="height: 60px; font-size: 15px; display: flex; align-items: center; justify-content: center;">
                            Back to Login
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <x-site-footer class="page-footer" />

    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            const slide = document.getElementById('mobile-menu-slide');

            if (!menu || !slide) return;

            const isHidden = menu.classList.contains('hidden');

            if (isHidden) {
                menu.classList.remove('hidden');
                document.body.style.overflow = 'hidden';

                setTimeout(() => {
                    slide.classList.remove('translate-x-full');
                    slide.classList.add('translate-x-0');
                }, 10);
            } else {
                slide.classList.remove('translate-x-0');
                slide.classList.add('translate-x-full');
                document.body.style.overflow = '';

                setTimeout(() => {
                    menu.classList.add('hidden');
                }, 300);
            }
        }
    </script>
</body>

</html>