<header class="bg-white border-b border-slate-200/80 px-4 sm:px-6 lg:px-7 py-2.5 sticky top-0 z-20 flex items-center justify-between gap-3">
    {{-- Tombol Hamburger Mobile + Breadcrumb Halaman --}}
    <div class="flex items-center gap-2.5 text-xs sm:text-sm min-w-0">
        <button id="kurirMobileOpenBtn"
                type="button"
                onclick="openKurirMobileSidebar()"
                aria-label="Buka Menu"
                class="items-center justify-center w-9 h-9 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 shrink-0 cursor-pointer">
            <i class="bi bi-list text-lg"></i>
        </button>
        <div class="flex items-center gap-2 truncate">
            @hasSection('breadcrumb')
                @yield('breadcrumb')
            @else
                <span class="font-bold text-[#114b4f]">Tugas Pengiriman</span>
            @endif
        </div>
    </div>

    {{-- Aksi Kanan Navbar --}}
    <div class="flex items-center gap-3 shrink-0">
        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-teal-800 bg-teal-50 px-3 py-1.5 rounded-full">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            Hub Pangandaran
        </span>
    </div>
</header>
