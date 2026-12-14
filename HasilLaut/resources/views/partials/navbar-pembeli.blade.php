@php
    $navUserId = auth()->id();
    $navCart = $navUserId ? \App\Models\Cart::where('users_id_users', $navUserId)->first() : null;
    $cartBadgeCount = $navCart ? (int) $navCart->cartItems()->sum('quantity') : 0;
@endphp

<nav class="bg-white/95 backdrop-blur-md shadow-xs sticky top-0 z-20 border-b border-[#C1D9DE]/60">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center gap-4">
            <!-- Kiri: Tombol Menu Mobile + Brand -->
            <div class="flex items-center gap-3">
                <button type="button" id="openPembeliSidebarBtn" aria-label="Buka Menu"
                        class="lg:hidden flex h-10 w-10 items-center justify-center rounded-xl border border-[#C1D9DE] text-[#013137] hover:bg-[#C1D9DE]/30 transition cursor-pointer">
                    <i class="bi bi-list text-xl"></i>
                </button>

                <a href="{{ route('welcome') }}" class="flex items-center gap-2 text-xl font-black tracking-tight text-[#013137] shrink-0 lg:hidden">
                    <img src="{{ asset('images/hasillaut-logo.png') }}" alt="HasilLaut" class="h-7 w-7 object-contain">
                    <span>HASILLAUT</span>
                </a>
            </div>

            <!-- Search Bar atau Indikator Area Pembeli Sesuai Halaman (Sesuai Figma) -->
            @if(!request()->routeIs('pembeli.katalog*'))
                <form action="{{ route('pembeli.katalog') }}" method="GET" class="relative w-full max-w-xl hidden sm:flex items-center">
                    <i class="bi bi-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="text"
                           name="search"
                           value="{{ request('search') ?? '' }}"
                           placeholder="Cari ikan segar, udang, kepiting, atau lokasi Hub pesisir..."
                           class="w-full bg-gray-50 border border-gray-200 rounded-full pl-11 pr-4 py-2 text-xs lg:text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#164E56] transition">
                </form>
            @else
                <div class="hidden sm:flex items-center gap-2 shrink-0">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-400">Area Pembeli &bull; Katalog Hasil Laut</span>
                </div>
            @endif

            <!-- Ikon Utilitas Kanan Sesuai Figma (Keranjang, Notifikasi, Pengaturan) -->
            <div class="flex items-center space-x-3 sm:space-x-4 shrink-0 ml-auto">
                <!-- Ikon Keranjang Belanja dengan Badge Dinamis -->
                <a href="{{ url('/pembeli/keranjang') }}" class="relative p-2 text-slate-600 hover:text-[#164E56] hover:bg-gray-100 rounded-full transition" title="Keranjang Belanja">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>

                    @if($cartBadgeCount > 0)
                        <span id="cart-badge-count" class="absolute top-0.5 right-0.5 inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-bold leading-none text-white bg-rose-600 rounded-full">
                            {{ $cartBadgeCount }}
                        </span>
                    @endif
                </a>

                <!-- Ikon Notifikasi -->
                <button type="button" class="relative p-2 text-slate-600 hover:text-[#164E56] hover:bg-gray-100 rounded-full transition" title="Notifikasi">
                    <i class="bi bi-bell text-lg"></i>
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-teal-500 rounded-full"></span>
                </button>

                <!-- Ikon Pengaturan Profil -->
                <a href="{{ route('pembeli.profile.edit') }}" class="p-2 text-slate-600 hover:text-[#164E56] hover:bg-gray-100 rounded-full transition" title="Pengaturan">
                    <i class="bi bi-gear text-lg"></i>
                </a>
            </div>
        </div>
    </div>
</nav>