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
    @stack('styles')
</head>
<body class="min-h-screen bg-[#f8fafc] font-sans text-slate-800 antialiased">

    {{-- Partial Sidebar Kurir --}}
    @include('partials.sidebar-kurir')

    {{-- Kolom Kanan Utama --}}
    <div class="flex min-h-screen flex-col lg:pl-64">
        
        {{-- Partial Navbar / Breadcrumb Kurir --}}
        @include('partials.navbar-kurir')

        {{-- Konten Utama Halaman --}}
        <main class="mx-auto w-full max-w-[1440px] flex-1 px-6 lg:px-8 py-6">
            @yield('content')
        </main>

        {{-- Partial Footer Kurir --}}
        @include('partials.footer-kurir')
        
    </div>

    @stack('scripts')
</body>
</html>