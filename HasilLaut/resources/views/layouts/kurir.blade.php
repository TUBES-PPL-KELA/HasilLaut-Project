<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'HasilLaut | Kurir Internal')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        html, body {
            max-width: 100%;
            overflow-x: hidden;
        }

        /* Default (< 768px): sidebar tersembunyi di kiri sampai dibuka */
        #kurirSidebar {
            width: 16rem; /* 256px */
            transform: translateX(-100%);
            transition: transform 0.2s ease;
        }
        #kurirSidebar.is-open {
            transform: translateX(0);
        }
        #kurir-main-wrapper {
            padding-left: 0;
            min-width: 0;
        }

        /* Tablet & Desktop (>= 768px): sidebar selalu tampil di kiri, konten bergeser 256px */
        @media (min-width: 768px) {
            #kurirSidebar {
                transform: translateX(0) !important;
            }
            #kurirSidebarBackdrop {
                display: none !important;
            }
            #kurir-main-wrapper {
                padding-left: 16rem !important;
            }
        }
    </style>
    @stack('styles')
    @include('partials.pwa-head')
</head>
<body class="min-h-screen bg-[#f8fafc] font-sans text-slate-800 antialiased">

    {{-- Partial Sidebar Kurir --}}
    @include('partials.sidebar-kurir')

    {{-- Kolom Kanan Utama --}}
    <div id="kurir-main-wrapper" class="flex min-h-screen flex-col transition-[padding] duration-200">

        {{-- Partial Navbar / Breadcrumb Kurir --}}
        @include('partials.navbar-kurir')

        {{-- Konten Utama Halaman --}}
        <main class="mx-auto w-full max-w-[1440px] flex-1 px-4 sm:px-6 lg:px-8 py-6 min-w-0">
            @yield('content')
        </main>

        {{-- Partial Footer Kurir --}}
        @include('partials.footer-kurir')

    </div>

    <script>
        function toggleKurirSidebar(open) {
            const sidebar = document.getElementById('kurirSidebar');
            const backdrop = document.getElementById('kurirSidebarBackdrop');
            if (!sidebar) return;

            const shouldOpen = typeof open === 'boolean'
                ? open
                : !sidebar.classList.contains('is-open');

            sidebar.classList.toggle('is-open', shouldOpen);
            sidebar.classList.toggle('-translate-x-full', !shouldOpen);

            if (backdrop) {
                backdrop.classList.toggle('hidden', !shouldOpen);
            }
        }
    </script>

    @stack('scripts')
</body>
</html>