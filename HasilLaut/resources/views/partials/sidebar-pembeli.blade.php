<!-- resources/views/partials/sidebar-pembeli.blade.php -->
<aside class="w-64 h-screen bg-white border-r border-gray-200 hidden lg:flex flex-col justify-between fixed top-0 left-0 z-30">
    
    <!-- Bagian Atas: Logo & Menu -->
    <div>
        <!-- Logo HasilLaut -->
        <a href="{{ url('/') }}" class="flex items-center justify-center h-20 border-b border-gray-100">
            <img src="{{ asset('images/hasillaut-logo.png') }}" alt="Logo HasilLaut" class="h-12 w-auto object-contain">
        </a>

        <!-- Navigasi Menu -->
        <nav class="mt-6 px-4 space-y-2">
            <!-- Beranda -->
            <a href="{{ url('/') }}" class="flex items-center px-4 py-3 rounded-lg transition-colors group {{ request()->routeIs('welcome') || request()->is('/') ? 'bg-teal-50 text-teal-800 font-bold' : 'text-gray-600 hover:bg-teal-50 hover:text-teal-800 font-medium' }}">
                <i class="fas fa-home w-5 h-5 {{ request()->routeIs('welcome') || request()->is('/') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }} mr-3"></i>
                <span>Beranda</span>
            </a>

            <!-- Katalog Ikan -->
            <a href="{{ route('pembeli.katalog') }}" class="flex items-center px-4 py-3 rounded-lg transition-colors group {{ request()->routeIs('pembeli.katalog') && !request()->routeIs('pembeli.produk*') ? 'bg-teal-50 text-teal-800 font-bold' : 'text-gray-600 hover:bg-teal-50 hover:text-teal-800 font-medium' }}">
                <i class="fas fa-store w-5 h-5 {{ request()->routeIs('pembeli.katalog') && !request()->routeIs('pembeli.produk*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }} mr-3"></i>
                <span>Katalog Ikan</span>
            </a>

            <!-- Pesanan Saya -->
            <a href="{{ route('pembeli.checkout.index') }}" class="flex items-center px-4 py-3 rounded-lg transition-colors group {{ request()->routeIs('pembeli.checkout*') ? 'bg-teal-50 text-teal-800 font-bold' : 'text-gray-600 hover:bg-teal-50 hover:text-teal-800 font-medium' }}">
                <i class="fas fa-receipt w-5 h-5 {{ request()->routeIs('pembeli.checkout*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }} mr-3"></i>
                <span>Pesanan Saya</span>
            </a>

            <!-- Pengaturan -->
            <a href="{{ route('pembeli.profile.edit') }}" class="flex items-center px-4 py-3 rounded-lg transition-colors group {{ request()->routeIs('*profile*') || request()->is('*profile*') ? 'bg-teal-50 text-teal-800 font-bold' : 'text-gray-600 hover:bg-teal-50 hover:text-teal-800 font-medium' }}">
                <i class="fas fa-cog w-5 h-5 {{ request()->routeIs('*profile*') || request()->is('*profile*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }} mr-3"></i>
                <span>Pengaturan</span>
            </a>
        </nav>
    </div>

    <!-- Bagian Bawah: Bantuan & Profil Pengguna Sesuai Figma -->
    <div class="p-4 mb-2 space-y-3">
        <!-- Card Butuh Bantuan Sesuai Mockup Figma -->
        <div class="bg-teal-50/70 border border-teal-100/90 rounded-2xl p-3.5 text-xs">
            <p class="font-bold text-slate-800 mb-0.5">Butuh bantuan?</p>
            <p class="text-[11px] text-slate-500 leading-relaxed mb-2">Tim HASILLAUT siap membantu pesanan Anda.</p>
            <a href="https://wa.me/6281234567890" target="_blank" class="text-[11px] font-bold text-[#164E56] hover:underline flex items-center gap-1">
                Hubungi kami &rarr;
            </a>
        </div>

        <!-- Profil Pengguna (Hilya Shafwa) -->
        <a href="{{ route('pembeli.profile.edit') }}" class="flex items-center p-2.5 bg-gray-50 border border-gray-100 rounded-xl cursor-pointer hover:bg-gray-100 transition">
            <div class="h-9 w-9 rounded-full bg-[#164E56] text-white flex items-center justify-center font-bold text-xs shrink-0">
                HS
            </div>
            <div class="ml-3 overflow-hidden">
                <p class="text-xs font-bold text-gray-800 truncate">{{ auth()->user()->name ?? 'Hilya Shafwa' }}</p>
                <p class="text-[10px] text-gray-500 truncate">Pembeli B2C</p>
            </div>
        </a>
    </div>
</aside>
