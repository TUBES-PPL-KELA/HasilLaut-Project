<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'HasilLaut | Kurir Internal')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        html, body {
            max-width: 100%;
            overflow-x: hidden;
            font-family: 'Poppins', sans-serif;
            background-color: #F8FAFC;
            color: #013137;
        }
    </style>
    @stack('styles')
    @include('partials.pwa-head')
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#013137] antialiased">

    {{-- Partial Sidebar Kurir --}}
    @include('partials.sidebar-kurir')

    {{-- Kolom Kanan Utama --}}
    <div id="kurir-main-wrapper" class="flex min-h-screen flex-col">

        {{-- Partial Navbar / Breadcrumb Kurir --}}
        @include('partials.navbar-kurir')

        {{-- Konten Utama Halaman --}}
        <main class="mx-auto w-full max-w-[1440px] flex-1 px-4 sm:px-6 lg:px-7 py-5 min-w-0">
            @yield('content')
        </main>

        {{-- Partial Footer Kurir --}}
        @include('partials.footer-kurir')

    </div>

    @stack('scripts')
</body>
</html>
