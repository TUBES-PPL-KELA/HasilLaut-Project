{{-- Style & Script Responsif Sidebar Kurir (ramping & selaras dengan Sidebar Admin) --}}
<style>
    #kurirSidebar {
        width: 250px;
        translate: none !important;
        transform: translateX(-100%);
        transition: transform 0.25s ease, width 0.25s ease;
    }
    #kurir-main-wrapper {
        padding-left: 0;
        min-width: 0;
        transition: padding-left 0.25s ease;
    }
    #kurirSidebarBackdrop {
        display: none;
    }
    #kurirDesktopToggleBtn {
        display: none;
    }
    #kurirMobileCloseBtn {
        display: flex;
        position: absolute;
        right: 0.875rem;
        top: 50%;
        transform: translateY(-50%);
    }
    #kurirMobileOpenBtn {
        display: inline-flex;
    }

    /* Mobile (< 768px): buka drawer saat body punya class kurir-sidebar-open */
    body.kurir-sidebar-open #kurirSidebar {
        transform: translateX(0);
    }
    body.kurir-sidebar-open #kurirSidebarBackdrop {
        display: block;
    }

    /* Desktop (>= 768px): tampil ramping 250px, bisa di-collapse ke 76px via tombol << */
    @media (min-width: 768px) {
        #kurirSidebar {
            transform: translateX(0);
        }
        #kurirSidebarBackdrop {
            display: none !important;
        }
        #kurir-main-wrapper {
            padding-left: 250px;
        }
        #kurirDesktopToggleBtn {
            display: flex;
            position: absolute;
            right: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            z-index: 10;
        }
        #kurirMobileCloseBtn {
            display: none !important;
        }
        #kurirMobileOpenBtn {
            display: none !important;
        }

        body.kurir-sidebar-collapsed #kurirSidebar {
            width: 76px;
        }
        body.kurir-sidebar-collapsed #kurir-main-wrapper {
            padding-left: 76px;
        }
        body.kurir-sidebar-collapsed #kurirSidebar .kurir-sidebar-logo-wrap,
        body.kurir-sidebar-collapsed #kurirSidebar .kurir-sidebar-label,
        body.kurir-sidebar-collapsed #kurirSidebar .kurir-sidebar-group-title {
            display: none !important;
        }
        body.kurir-sidebar-collapsed #kurirSidebar .kurir-sidebar-link {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }
        body.kurir-sidebar-collapsed #kurirSidebar #kurirSidebarProfileCard {
            justify-content: center;
            padding: 0.375rem;
        }
        body.kurir-sidebar-collapsed #kurirDesktopToggleBtn {
            position: static;
            right: auto;
            top: auto;
            transform: none;
        }
        body.kurir-sidebar-collapsed #kurirDesktopToggleIcon {
            transform: rotate(180deg);
        }
    }
</style>

{{-- Backdrop Overlay Mobile (< 768px) --}}
<div id="kurirSidebarBackdrop"
     onclick="closeKurirMobileSidebar()"
     class="fixed inset-0 z-40 bg-gray-900/50 backdrop-blur-[1px] transition-opacity duration-300"></div>

{{-- Sidebar Utama Kurir --}}
<aside id="kurirSidebar" data-collapsed="false"
       class="fixed inset-y-0 left-0 z-50 h-screen bg-white border-r border-gray-200 flex flex-col flex-shrink-0">

    {{-- Header Logo & Tombol Collapse (<<) / Close Mobile --}}
    <div class="relative h-20 px-4 flex items-center justify-center border-b border-gray-100 flex-shrink-0">
        <a href="{{ route('kurir.tugas') }}"
           class="kurir-sidebar-logo-wrap flex items-center justify-center overflow-hidden pr-6">
            <img src="{{ asset('images/hasillaut-logo.png') }}"
                 onerror="this.onerror=null; this.src='{{ asset('images/logo.png') }}';"
                 alt="Logo HasilLaut"
                 class="h-12 w-auto object-contain transition-all duration-300">
        </a>

        {{-- Tombol Collapse Desktop (<<) seperti Sidebar Admin --}}
        <button type="button"
                id="kurirDesktopToggleBtn"
                onclick="toggleKurirDesktopSidebar()"
                title="Tutup / Buka Sidebar"
                class="items-center justify-center w-8 h-8 rounded-lg text-gray-500 hover:text-teal-800 hover:bg-teal-50 border border-gray-200 hover:border-teal-200 transition cursor-pointer">
            <svg id="kurirDesktopToggleIcon" class="w-4 h-4 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path>
            </svg>
        </button>

        {{-- Tombol Close Mobile Drawer --}}
        <button type="button"
                id="kurirMobileCloseBtn"
                onclick="closeKurirMobileSidebar()"
                aria-label="Tutup Menu"
                class="items-center justify-center w-8 h-8 rounded-lg text-gray-500 hover:text-red-600 hover:bg-red-50 transition cursor-pointer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    {{-- Navigasi Kurir --}}
    @php
        $isTugasActive = request()->routeIs('kurir.tugas*');
        $isRiwayatActive = request()->routeIs('kurir.riwayat*');
    @endphp
    <nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-5 space-y-5">
        {{-- Grup: Pengiriman --}}
        <div class="space-y-1">
            <h3 class="kurir-sidebar-group-title px-3 text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 whitespace-nowrap">
                Pengiriman
            </h3>

            <a href="{{ route('kurir.tugas') }}"
               title="Tugas Pengiriman"
               class="kurir-sidebar-link flex items-center gap-3 px-3 py-2 text-[13px] rounded-xl transition {{ $isTugasActive ? 'font-semibold text-[#013137] bg-[#215E68]/10 border border-[#215E68]/20' : 'font-medium text-gray-600 hover:bg-gray-50' }}">
                <i class="fas fa-motorcycle w-4 text-center flex-shrink-0 {{ $isTugasActive ? 'text-[#215E68]' : '' }}"></i>
                <span class="kurir-sidebar-label truncate">Tugas Pengiriman</span>
            </a>

            <a href="{{ route('kurir.riwayat') }}"
               title="Riwayat Tugas"
               class="kurir-sidebar-link flex items-center gap-3 px-3 py-2 text-[13px] rounded-xl transition {{ $isRiwayatActive ? 'font-semibold text-[#013137] bg-[#215E68]/10 border border-[#215E68]/20' : 'font-medium text-gray-600 hover:bg-gray-50' }}">
                <i class="fas fa-history w-4 text-center flex-shrink-0 {{ $isRiwayatActive ? 'text-[#215E68]' : '' }}"></i>
                <span class="kurir-sidebar-label truncate">Riwayat Tugas</span>
            </a>
        </div>

        {{-- Grup: Operasional --}}
        <div class="space-y-1">
            <h3 class="kurir-sidebar-group-title px-3 text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 whitespace-nowrap">
                Operasional
            </h3>

            <a href="#"
               title="Rekonsiliasi COD"
               class="kurir-sidebar-link flex items-center gap-3 px-3 py-2 text-[13px] rounded-xl font-medium text-gray-600 hover:bg-gray-50 transition">
                <i class="fas fa-wallet w-4 text-center flex-shrink-0"></i>
                <span class="kurir-sidebar-label truncate">Rekonsiliasi COD</span>
            </a>

            <a href="#"
               title="Profil & Kendaraan"
               class="kurir-sidebar-link flex items-center gap-3 px-3 py-2 text-[13px] rounded-xl font-medium text-gray-600 hover:bg-gray-50 transition">
                <i class="fas fa-id-card w-4 text-center flex-shrink-0"></i>
                <span class="kurir-sidebar-label truncate">Profil &amp; Kendaraan</span>
            </a>
        </div>
    </nav>

    {{-- Kartu Profil Kurir & Tombol Keluar (selaras dengan Sidebar Admin) --}}
    @php
        $kurirUser = auth()->user();
        $kurirName = $kurirUser->name ?? 'Kurir HasilLaut';
        $kurirUsername = $kurirUser->username ?? 'kurir';
        $kurirInitials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $kurirName) ?: 'KR', 0, 2));
    @endphp
    <div class="p-3 border-t border-gray-100 flex-shrink-0 space-y-2">
        <div id="kurirSidebarProfileCard"
             class="flex items-center gap-2.5 bg-slate-50 p-2 rounded-xl border border-gray-200 transition-all">
            <div class="w-9 h-9 rounded-full bg-[#013137] text-white flex items-center justify-center font-bold text-xs shadow-sm flex-shrink-0">
                {{ $kurirInitials }}
            </div>
            <div class="kurir-sidebar-label min-w-0">
                <p class="text-xs font-bold text-gray-900 leading-tight truncate">{{ $kurirName }}</p>
                <p class="text-[11px] font-medium text-gray-500 truncate">&#64;{{ $kurirUsername }} &bull; Hub Pangandaran</p>
            </div>
        </div>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit"
                    title="Keluar"
                    class="kurir-sidebar-link w-full flex items-center justify-center gap-2 px-3 py-2 text-xs font-semibold text-red-600 bg-white hover:bg-red-50 border border-red-200 rounded-xl transition cursor-pointer">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                </svg>
                <span class="kurir-sidebar-label truncate">Keluar</span>
            </button>
        </form>
    </div>
</aside>

<script>
    (function () {
        const STORAGE_KEY = 'hasillaut_kurir_sidebar_collapsed';

        function applyDesktopCollapse(collapsed) {
            document.body.classList.toggle('kurir-sidebar-collapsed', collapsed);
            const sidebar = document.getElementById('kurirSidebar');
            if (sidebar) {
                sidebar.dataset.collapsed = collapsed ? 'true' : 'false';
            }
            setTimeout(() => window.dispatchEvent(new Event('resize')), 260);
        }

        window.toggleKurirDesktopSidebar = function () {
            const nextState = !document.body.classList.contains('kurir-sidebar-collapsed');
            applyDesktopCollapse(nextState);
            try {
                localStorage.setItem(STORAGE_KEY, nextState ? 'true' : 'false');
            } catch (e) {}
        };

        window.openKurirMobileSidebar = function () {
            document.body.classList.add('kurir-sidebar-open');
        };

        window.closeKurirMobileSidebar = function () {
            document.body.classList.remove('kurir-sidebar-open');
        };

        window.toggleKurirSidebar = function (forceState) {
            if (window.innerWidth >= 768) {
                const nextCollapse = typeof forceState === 'boolean'
                    ? !forceState
                    : !document.body.classList.contains('kurir-sidebar-collapsed');
                applyDesktopCollapse(nextCollapse);
                try {
                    localStorage.setItem(STORAGE_KEY, nextCollapse ? 'true' : 'false');
                } catch (e) {}
            } else {
                const shouldOpen = typeof forceState === 'boolean'
                    ? forceState
                    : !document.body.classList.contains('kurir-sidebar-open');
                document.body.classList.toggle('kurir-sidebar-open', shouldOpen);
            }
        };

        document.addEventListener('DOMContentLoaded', function () {
            try {
                if (localStorage.getItem(STORAGE_KEY) === 'true') {
                    applyDesktopCollapse(true);
                }
            } catch (e) {}
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 768) {
                document.body.classList.remove('kurir-sidebar-open');
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && document.body.classList.contains('kurir-sidebar-open')) {
                window.closeKurirMobileSidebar();
            }
        });
    })();
</script>
