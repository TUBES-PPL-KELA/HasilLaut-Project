{{-- Backdrop Mobile (< md) --}}
<div id="kurirSidebarBackdrop"
     onclick="toggleKurirSidebar(false)"
     class="fixed inset-0 bg-slate-900/50 z-30 hidden md:hidden"></div>

<aside id="kurirSidebar"
       class="w-64 h-screen bg-white border-r border-slate-200 flex flex-col justify-between fixed top-0 left-0 z-40 -translate-x-full md:translate-x-0 transition-transform duration-200">
    <div>
        {{-- Logo HasilLaut + Tombol Tutup Mobile --}}
        <div class="flex items-center justify-between px-4 h-20 border-b border-slate-100">
            <a href="{{ route('kurir.tugas') }}" class="flex items-center justify-center flex-1">
                <img src="{{ asset('images/hasillaut-logo.png') }}"
                     onerror="this.onerror=null; this.src='{{ asset('images/logo.png') }}';"
                     alt="Logo HasilLaut"
                     class="h-12 w-auto object-contain">
            </a>
            <button type="button"
                    onclick="toggleKurirSidebar(false)"
                    aria-label="Tutup Menu"
                    class="md:hidden p-2 rounded-lg text-slate-500 hover:bg-slate-100">
                <i class="bi bi-x-lg text-base"></i>
            </button>
        </div>

        {{-- Menu Navigasi Kurir --}}
        <nav class="mt-6 px-4 space-y-2 text-sm">
            <a href="{{ route('kurir.tugas') }}"
               class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('kurir.tugas*') ? 'bg-[#e6f2f1] text-[#114b4f] font-bold' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800 font-medium' }}">
                <i class="fas fa-motorcycle w-5 text-center"></i>
                <span>Tugas Pengiriman</span>
            </a>

            <a href="#"
               class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-500 hover:bg-slate-50 hover:text-slate-800 font-medium transition">
                <i class="fas fa-history w-5 text-center"></i>
                <span>Riwayat Tugas</span>
            </a>

            <a href="#"
               class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-500 hover:bg-slate-50 hover:text-slate-800 font-medium transition">
                <i class="fas fa-wallet w-5 text-center"></i>
                <span>Rekonsiliasi COD</span>
            </a>

            <a href="#"
               class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-500 hover:bg-slate-50 hover:text-slate-800 font-medium transition">
                <i class="fas fa-id-card w-5 text-center"></i>
                <span>Profil & Kendaraan</span>
            </a>
        </nav>
    </div>

    {{-- Kartu Profil Kurir Bawah --}}
    <div class="p-4">
        <div class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-100 rounded-2xl">
            <div class="h-10 w-10 rounded-full bg-[#114b4f] text-white flex items-center justify-center font-bold text-xs shrink-0">
                {{ strtoupper(substr(auth()->user()->name ?? 'AR', 0, 2)) }}
            </div>
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-800 truncate">{{ auth()->user()->name ?? 'Asep Rahmat' }}</p>
                <p class="text-[11px] text-teal-700 leading-tight">Kurir Hub<br>Pangandaran</p>
            </div>
        </div>
    </div>
</aside>

<script>
    function toggleKurirSidebar(open) {
        const sidebar = document.getElementById('kurirSidebar');
        const backdrop = document.getElementById('kurirSidebarBackdrop');
        if (!sidebar || !backdrop) return;

        const shouldOpen = typeof open === 'boolean'
            ? open
            : sidebar.classList.contains('-translate-x-full');

        if (shouldOpen) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }
    }
</script>