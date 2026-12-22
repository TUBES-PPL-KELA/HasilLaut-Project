<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Riwayat Tugas Kurir — HasilLaut</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased pb-20 md:pb-0">
<div class="min-h-screen flex">
    <!-- Sidebar Kurir (Desktop) -->
    @include('partials.sidebar-kurir')

    <!-- Wrapper Konten -->
    <div id="kurir-main-wrapper" class="flex-1 flex flex-col min-w-0">
        <!-- Navbar Kurir -->
        @include('partials.navbar-kurir')

        <main class="p-4 sm:p-6 space-y-5 max-w-7xl w-full mx-auto">
            <!-- Judul Halaman -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Riwayat Penugasan Kurir</h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                        Daftar riwayat pengiriman yang sudah selesai maupun dialihkan milik kurir yang sedang login.
                    </p>
                </div>
                @if($kurirDetail)
                    <div class="text-xs text-slate-500 bg-white border border-slate-200 rounded-lg px-3 py-2 self-start sm:self-auto">
                        <span class="font-semibold text-slate-800">{{ optional($kurirDetail->user)->name ?? 'Kurir' }}</span>
                        @if(!empty($kurirDetail->vehicle_number))
                            • {{ $kurirDetail->vehicle_number }}
                        @endif
                    </div>
                @endif
            </div>

            @if(!empty($errorMessage))
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errorMessage }}
                </div>
            @endif

            <!-- Ringkasan Statistik: Pengiriman Sudah Selesai & Dialihkan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5">
                    <p class="text-xs sm:text-sm font-medium text-slate-500">Total Pengiriman Sudah Selesai</p>
                    <p class="text-2xl sm:text-3xl font-bold text-emerald-700 mt-1.5">{{ $summary['completed'] ?? 0 }}</p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5">
                    <p class="text-xs sm:text-sm font-medium text-slate-500">Total Pengiriman Dialihkan</p>
                    <p class="text-2xl sm:text-3xl font-bold text-rose-600 mt-1.5">{{ $summary['reassigned'] ?? 0 }}</p>
                </div>
            </div>

            <!-- Form Filter & Pencarian -->
            <form method="GET" action="{{ route('kurir.riwayat') }}"
                  class="bg-white rounded-xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 sm:gap-4 items-end">
                <div class="sm:col-span-2 lg:col-span-4">
                    <label for="search" class="block text-xs font-semibold text-slate-600 mb-1">
                        Cari No. Pesanan / Nama Penerima
                    </label>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        placeholder="Contoh: #ORD-2026 atau Siti..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    >
                </div>

                <div class="lg:col-span-3">
                    <label for="status" class="block text-xs font-semibold text-slate-600 mb-1">
                        Status Pengiriman
                    </label>
                    <select
                        id="status"
                        name="status"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:border-teal-600 focus:outline-none"
                    >
                        <option value="all" @selected(($filters['status'] ?? 'all') === 'all')>Semua Status</option>
                        <option value="delivered" @selected(($filters['status'] ?? '') === 'delivered')>Selesai (Delivered)</option>
                        <option value="reassigned" @selected(($filters['status'] ?? '') === 'reassigned')>Dialihkan (Reassigned)</option>
                        <option value="picked_up" @selected(($filters['status'] ?? '') === 'picked_up')>Dalam Pengiriman (Picked Up)</option>
                        <option value="assigned" @selected(($filters['status'] ?? '') === 'assigned')>Ditugaskan (Assigned)</option>
                        <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Dibatalkan (Cancelled)</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="from_date" class="block text-xs font-semibold text-slate-600 mb-1">
                        Dari Tanggal
                    </label>
                    <input
                        type="date"
                        id="from_date"
                        name="from_date"
                        value="{{ $filters['from_date'] ?? '' }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    >
                </div>

                <div class="lg:col-span-2">
                    <label for="to_date" class="block text-xs font-semibold text-slate-600 mb-1">
                        Sampai Tanggal
                    </label>
                    <input
                        type="date"
                        id="to_date"
                        name="to_date"
                        value="{{ $filters['to_date'] ?? '' }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    >
                </div>

                <div class="sm:col-span-2 lg:col-span-1 flex gap-2">
                    <button
                        type="submit"
                        class="w-full rounded-lg bg-teal-800 hover:bg-teal-900 text-white text-sm font-semibold px-3 py-2 transition"
                    >
                        Filter
                    </button>
                </div>
            </form>

            <!-- Tampilan Kartu (Mobile / HP) -->
            <div class="space-y-3 md:hidden">
                @forelse($histories as $item)
                    @php
                        $status = $item['status'] ?? '-';
                        $badgeClass = match ($status) {
                            'delivered', 'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'reassigned', 'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
                            'picked_up' => 'bg-sky-50 text-sky-700 border-sky-200',
                            'assigned' => 'bg-amber-50 text-amber-700 border-amber-200',
                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                        };
                        $statusLabel = match ($status) {
                            'delivered', 'completed' => 'Selesai (Delivered)',
                            'reassigned' => 'Dialihkan',
                            'cancelled' => 'Dibatalkan',
                            'picked_up' => 'Dalam Pengiriman',
                            'assigned' => 'Ditugaskan',
                            default => strtoupper($status),
                        };
                        $displayTime = $status === 'reassigned'
                            ? ($item['delivered_at'] ?? $item['assigned_at'] ?? '-')
                            : ($item['delivered_at'] ?? $item['picked_up_at'] ?? $item['assigned_at'] ?? '-');
                    @endphp
                    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-2.5 shadow-2xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-sm text-slate-900">{{ $item['order_number'] }}</span>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                                {{ $statusLabel }}
                            </span>
                        </div>

                        <div class="text-xs text-slate-600 space-y-1">
                            <p>Penerima: <span class="font-semibold text-slate-800">{{ $item['buyer_name'] }}</span></p>
                            <p>Alamat: <span class="text-slate-700">{{ $item['buyer_address'] }}</span></p>
                            <p>Waktu: <span class="text-slate-700">{{ $displayTime }}</span></p>
                        </div>

                        <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                            <div>
                                <p class="text-[11px] text-slate-400">Total & Pembayaran</p>
                                <p class="text-xs font-bold text-teal-900">
                                    {{ strtoupper($item['payment_method']) }} • Rp {{ number_format($item['total_amount'], 0, ',', '.') }}
                                </p>
                            </div>
                            @if(!empty($item['detail_url']))
                                <a href="{{ $item['detail_url'] }}"
                                   class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-800 transition">
                                    Detail
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-xl border border-slate-200 p-6 text-center text-sm text-slate-500">
                        Belum ada riwayat penugasan pengiriman yang sesuai dengan filter saat ini.
                    </div>
                @endforelse
            </div>

            <!-- Tampilan Tabel (Tablet & Desktop) -->
            <div class="hidden md:block bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800">Daftar Riwayat Penugasan</h2>
                    <span class="text-xs text-slate-500">Menampilkan {{ $histories->count() }} data</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">No. Pesanan</th>
                                <th class="px-5 py-3">Penerima & Alamat</th>
                                <th class="px-5 py-3">Pembayaran</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Waktu Penting</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($histories as $item)
                                @php
                                    $status = $item['status'] ?? '-';
                                    $badgeClass = match ($status) {
                                        'delivered', 'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'reassigned', 'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        'picked_up' => 'bg-sky-50 text-sky-700 border-sky-200',
                                        'assigned' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                    $statusLabel = match ($status) {
                                        'reassigned' => 'DIALIHKAN',
                                        default => strtoupper($status),
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-5 py-4 font-semibold text-slate-900 whitespace-nowrap">
                                        {{ $item['order_number'] }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-slate-800">{{ $item['buyer_name'] }}</p>
                                        <p class="text-xs text-slate-500 line-clamp-1">{{ $item['buyer_address'] }}</p>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <p class="font-semibold text-slate-800">
                                            Rp {{ number_format($item['total_amount'], 0, ',', '.') }}
                                        </p>
                                        <p class="text-xs text-slate-500">
                                            {{ strtoupper($item['payment_method']) }} • {{ strtoupper($item['payment_status']) }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badgeClass }}">
                                            {{ $statusLabel }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-xs text-slate-600 space-y-0.5">
                                        @if($status === 'reassigned')
                                            <div>Dialihkan: <span class="font-medium text-rose-700">{{ $item['delivered_at'] ?? '-' }}</span></div>
                                            <div>Ditugaskan: <span class="font-medium text-slate-800">{{ $item['assigned_at'] ?? '-' }}</span></div>
                                        @else
                                            <div>Ditugaskan: <span class="font-medium text-slate-800">{{ $item['assigned_at'] ?? '-' }}</span></div>
                                            <div>Dijemput: <span class="font-medium text-slate-800">{{ $item['picked_up_at'] ?? '-' }}</span></div>
                                            <div>Selesai: <span class="font-medium text-slate-800">{{ $item['delivered_at'] ?? '-' }}</span></div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        @if(!empty($item['detail_url']))
                                            <a href="{{ $item['detail_url'] }}"
                                               class="inline-flex items-center px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                                                Lihat Detail
                                            </a>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">
                                        Belum ada riwayat penugasan pengiriman yang sesuai dengan filter saat ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Bottom Navigation Bar (Khusus Handphone) -->
<nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 px-2 py-1.5 flex items-center justify-around z-40">
    <a href="{{ route('kurir.tugas') }}" class="flex flex-col items-center py-1 px-3 text-xs text-slate-500 hover:text-teal-800">
        <span>Tugas</span>
    </a>
    <a href="{{ route('kurir.riwayat') }}" class="flex flex-col items-center py-1 px-3 text-xs font-semibold text-teal-800">
        <span>Riwayat</span>
    </a>
</nav>
</body>
</html>