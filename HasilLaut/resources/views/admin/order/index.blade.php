<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pesanan Masuk & Operasional Hub - HasilLaut</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#F8FAFC] text-slate-800 antialiased">
    <div class="min-h-screen flex">
        {{-- Sidebar Admin (gunakan partial jika tersedia) --}}
        @if(View::exists('partials.sidebar-admin'))
            @include('partials.sidebar-admin')
        @else
            <aside class="w-64 bg-white border-r border-slate-200 flex flex-col justify-between shrink-0">
                <div>
                    <div class="p-6 border-b border-slate-100 flex items-center gap-2">
                        <span class="text-xl font-extrabold tracking-tight text-[#013137]">HasilLaut</span>
                    </div>

                    <nav class="p-4 space-y-6 text-xs font-semibold text-slate-500">
                        <div>
                            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Beranda</p>
                            <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-slate-50 text-slate-600">
                                <span>📊</span>
                                <span>Analitik & Grafik</span>
                            </a>
                        </div>

                        <div>
                            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Gudang & Katalog</p>
                            <div class="space-y-1">
                                <a href="{{ route('admin.product.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-slate-50 text-slate-600">
                                    <span>📦</span>
                                    <span>Stok Gudang</span>
                                </a>
                                <a href="{{ route('admin.flash_sale.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-slate-50 text-slate-600">
                                    <span>⚡</span>
                                    <span>Flash Sale & Diskon</span>
                                </a>
                                <a href="{{ route('admin.stok.penyesuaian') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-slate-50 text-slate-600">
                                    <span>⚠️</span>
                                    <span>Penyesuaian Defect / Rusak</span>
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Transaksi & Armada</p>
                            <a href="{{ route('admin.orders.index') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-slate-100 text-[#013137] font-bold">
                                <span>📥</span>
                                <span>Pesanan Masuk</span>
                            </a>
                        </div>
                    </nav>
                </div>

                <div class="p-4 border-t border-slate-100">
                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50">
                        <div class="w-9 h-9 rounded-full bg-[#013137] text-white flex items-center justify-center text-xs font-bold shrink-0">
                            AM
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 truncate">Andi M. (Admin)</p>
                            <p class="text-[11px] text-slate-400 truncate">Hub Pangandaran</p>
                        </div>
                    </div>
                </div>
            </aside>
        @endif

        {{-- Konten Utama --}}
        <main class="flex-1 p-6 lg:p-8 max-w-7xl mx-auto w-full">
            {{-- Header Halaman --}}
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Penugasan Kurir Internal Hub</h1>
                <p class="text-sm text-slate-500 mt-1">Tugaskan kurir yang tersedia untuk pesanan yang telah selesai dikemas di menu Pesanan Masuk.</p>
            </div>

            {{-- Notifikasi Inline Ringkas --}}
            @if(session('success_popup'))
                <div class="mb-5 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between">
                    <span>{{ session('success_popup') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold ml-4">✕</button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    <p class="font-semibold mb-1">Periksa kembali input Anda:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Tab Filter Status --}}
            @php
                $tabs = [
                    'ready'     => ['label' => '1. Siap Ditugaskan', 'count' => $counts['ready'] ?? 0, 'badge' => 'bg-sky-500 text-white', 'active' => 'bg-white text-[#013137] border-sky-400 ring-1 ring-sky-400'],
                    'assigned'  => ['label' => '2. Menunggu Kurir / Dikirim', 'count' => $counts['assigned'] ?? 0, 'badge' => 'bg-purple-600 text-white', 'active' => 'bg-white text-[#013137] border-purple-400 ring-1 ring-purple-400'],
                    'completed' => ['label' => '3. Riwayat Selesai', 'count' => $counts['completed'] ?? 0, 'badge' => 'bg-emerald-500 text-white', 'active' => 'bg-white text-[#013137] border-emerald-400 ring-1 ring-emerald-400'],
                    'all'       => ['label' => 'Semua Antrean', 'count' => $counts['all'] ?? 0, 'badge' => 'bg-slate-600 text-white', 'active' => 'bg-[#1E3A44] text-white border-[#1E3A44]'],
                ];
            @endphp

            <div class="flex flex-wrap items-center gap-3 mb-6">
                @foreach($tabs as $key => $tab)
                    @php
                        $isActive = ($activeTab ?? 'all') === $key;
                    @endphp
                    <a href="{{ route('admin.orders.index', ['tab' => $key]) }}"
                       class="inline-flex items-center gap-2.5 px-4 py-2 rounded-full text-xs font-semibold border transition {{ $isActive ? $tab['active'] : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                        <span>{{ $tab['label'] }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $isActive && $key === 'all' ? 'bg-slate-500 text-white' : $tab['badge'] }}">
                            {{ $tab['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- Tabel Daftar Seluruh Pesanan Masuk Hub --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-base">📋</span>
                        <h2 class="text-sm font-bold text-slate-800">Daftar Seluruh Pesanan Masuk Hub</h2>
                    </div>
                    <span class="text-xs text-slate-400">Menampilkan pesanan masuk hub</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                <th class="py-3.5 px-5">ID Order & Waktu</th>
                                <th class="py-3.5 px-5">Pembeli & Alamat</th>
                                <th class="py-3.5 px-5">Produk & Total Berat</th>
                                <th class="py-3.5 px-5">Total Bayar / Metode</th>
                                <th class="py-3.5 px-5">Status Operasional</th>
                                <th class="py-3.5 px-5 text-right">Aksi Admin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($orders as $order)
                                @php
                                    $isSelected = isset($selectedOrder) && $selectedOrder && (int) $selectedOrder->id_orders === (int) $order->id_orders;
                                    $shipmentStatus = optional($order->shipment)->status;
                                    $assignedAt = optional($order->shipment)->assigned_at;
                                    $hasAssignedCourierRow = !empty(optional($order->shipment)->kurir_detail_id);

                                    if ($order->status_pesanan === 'Selesai' || $shipmentStatus === 'delivered') {
                                        $opLabel = 'Selesai';
                                        $opClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                        $opIcon = '✓';
                                    } elseif ($order->status_pesanan === 'Sedang Dikirim' || $shipmentStatus === 'picked_up') {
                                        $opLabel = 'Sedang Dikirim';
                                        $opClass = 'bg-purple-50 text-purple-700 border-purple-200';
                                        $opIcon = '🚚';
                                    } elseif ($order->status_pesanan === 'Menunggu Kurir' || ($shipmentStatus === 'assigned' && $hasAssignedCourierRow)) {
                                        $opLabel = 'Menunggu Kurir';
                                        $opClass = 'bg-amber-50 text-amber-700 border-amber-200';
                                        $opIcon = '⏳';
                                    } else {
                                        $opLabel = 'Siap Ditugaskan';
                                        $opClass = 'bg-sky-50 text-sky-700 border-sky-200';
                                        $opIcon = '📦';
                                    }

                                    $buyerName = optional($order->user)->name
                                        ?? optional($order->pembeliDetail)->name
                                        ?? optional($order->pembeliDetail)->full_name
                                        ?? optional($order->pembeliDetail)->nama_lengkap
                                        ?? 'Pembeli #' . $order->users_id_users;

                                    $buyerAddress = optional($order->pembeliDetail)->address
                                        ?? optional($order->pembeliDetail)->alamat
                                        ?? ($order->is_pangandaran_area ? 'Area Pangandaran' : 'Luar Pangandaran');

                                    $productSummary = $order->orderItems->map(function ($item) {
                                        $prodName = optional($item->product)->name ?? 'Produk';
                                        $qtyFormatted = rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.');
                                        return "{$prodName} ({$qtyFormatted}kg)";
                                    })->implode(', ');

                                    $totalWeightFormatted = rtrim(rtrim(number_format((float) $order->total_weight, 2, '.', ''), '0'), '.');

                                    // [DIEDIT] Prioritaskan total_amount pada order, lalu amount pada payment, lalu kalkulasi subtotal + ongkir / items + ongkir
                                    $itemsSum = (float) $order->orderItems->sum(function ($item) {
                                        return (float) ($item->quantity ?? 0) * (float) ($item->price ?? 0);
                                    });
                                    $shippingCost = (float) ($order->shipping_cost ?? 0);
                                    $calculatedTotal = ($order->subtotal_amount !== null)
                                        ? ((float) $order->subtotal_amount + $shippingCost)
                                        : ($itemsSum + $shippingCost);

                                    if (!is_null($order->total_amount) && (float) $order->total_amount > 0) {
                                        $totalBayar = (float) $order->total_amount;
                                    } elseif (!is_null(optional($order->payment)->amount) && (float) optional($order->payment)->amount > 0) {
                                        $totalBayar = (float) optional($order->payment)->amount;
                                    } else {
                                        $totalBayar = $calculatedTotal;
                                    }

                                    $paymentMethod = strtoupper(optional($order->payment)->payment_method ?? 'COD');
                                    $paymentStatusRaw = strtolower((string) optional($order->payment)->status);
                                    $paymentStatusLabel = in_array($paymentStatusRaw, ['paid', 'settlement', 'capture', 'lunas'])
                                        ? 'Lunas'
                                        : 'Belum Bayar';
                                @endphp

                                <tr class="transition {{ $isSelected ? 'bg-[#F0FDF4]' : 'hover:bg-slate-50/70' }}">
                                    <td class="py-4 px-5 align-top">
                                        <p class="font-bold text-slate-800">{{ $order->order_number ?: '#ORD-' . $order->id_orders }}</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">
                                            {{ optional($order->created_at)->translatedFormat('d M, H:i') ?? '-' }} WIB
                                        </p>
                                    </td>

                                    <td class="py-4 px-5 align-top">
                                        <p class="font-bold text-slate-800">{{ $buyerName }}</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5 max-w-[200px] truncate" title="{{ $buyerAddress }}">
                                            {{ $buyerAddress }}
                                        </p>
                                    </td>

                                    <td class="py-4 px-5 align-top">
                                        <p class="text-slate-700 font-medium max-w-[240px]">
                                            {{ $productSummary ?: 'Item pesanan' }}
                                            @if((float) $order->total_weight > 0)
                                                <span class="text-slate-400 font-normal">({{ $totalWeightFormatted }} kg)</span>
                                            @endif
                                        </p>
                                    </td>

                                    <td class="py-4 px-5 align-top">
                                        <p class="font-bold text-slate-800">
                                            Rp {{ number_format($totalBayar, 0, ',', '.') }}
                                        </p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">
                                            {{ $paymentMethod }} ({{ $paymentStatusLabel }})
                                        </p>
                                    </td>

                                    <td class="py-4 px-5 align-top">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $opClass }}">
                                            <span>{{ $opIcon }}</span>
                                            <span>{{ $opLabel }}</span>
                                        </span>
                                    </td>

                                    @php
                                        $assignedCourierName = optional(optional(optional($order->shipment)->kurirDetail)->user)->name;
                                    @endphp
                                    <td class="py-4 px-5 align-top text-right">
                                        @if($shipmentStatus === 'delivered')
                                            <span class="text-xs font-semibold text-emerald-600">Transaksi Sukses</span>
                                        @elseif($shipmentStatus === 'picked_up' || ($shipmentStatus === 'assigned' && $hasAssignedCourierRow))
                                            <div class="flex flex-col items-end gap-0.5">
                                                <span class="text-xs font-semibold text-slate-700">
                                                    Kurir: {{ $assignedCourierName ?? 'Belum ditetapkan' }} (On Duty)
                                                </span>
                                                <a href="{{ route('admin.orders.index', ['tab' => $activeTab, 'selected' => $order->id_orders]) }}"
                                                   class="text-[11px] font-medium text-slate-400 hover:text-slate-700 underline">
                                                    Atur / Detail Kurir
                                                </a>
                                            </div>
                                        @else
                                            <a href="{{ route('admin.orders.index', ['tab' => $activeTab, 'selected' => $order->id_orders]) }}"
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 font-semibold text-xs hover:bg-slate-50 transition">
                                                <span>✎</span>
                                                <span>Update Packing & Kurir</span>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 px-6 text-center text-slate-400 text-sm">
                                        Belum ada data pesanan masuk pada kategori ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Panel Aksi Admin di Bagian Bawah --}}
            @if(isset($selectedOrder) && $selectedOrder)
                @php
                    $selectedOrderCode = $selectedOrder->order_number ?: '#ORD-' . $selectedOrder->id_orders;
                    $selectedShipment = $selectedOrder->shipment;
                    $selectedCourierId = old('kurir_detail_id', optional($selectedShipment)->kurir_detail_id);
                    $hasAssignedCourier = !empty(optional($selectedShipment)->kurir_detail_id);
                    $isLockedStatus = in_array($selectedOrder->status_pesanan, ['Sedang Dikirim', 'Selesai'], true)
                        || in_array(optional($selectedShipment)->status, ['picked_up', 'delivered'], true);
                    $noAvailableCouriers = ($availableCourierCount ?? 0) === 0 && empty($selectedCourierId);
                @endphp

                <div class="rounded-2xl border-2 border-dashed border-emerald-300 bg-[#F4FBF7] p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div class="flex items-center gap-2">
                            <span class="text-base">🚚</span>
                            <h3 class="text-sm font-bold text-slate-800">
                                Panel Penugasan Kurir — Pesanan {{ $selectedOrderCode }}
                            </h3>
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-white border border-slate-200 text-slate-600">
                            Status: {{ $selectedOrder->status_pesanan }}
                        </span>
                    </div>

                    @if($isLockedStatus)
                        {{-- Read-only untuk pesanan yang sudah diambil kurir atau selesai --}}
                        <div class="px-4 py-3 rounded-xl bg-white border border-slate-200 text-xs text-slate-600">
                            Pesanan ini berstatus <strong>{{ $selectedOrder->status_pesanan }}</strong> dengan kurir
                            <strong>{{ optional(optional(optional($selectedShipment)->kurirDetail)->user)->name ?? '-' }}</strong>.
                            Pembaruan status pengiriman dilakukan langsung oleh kurir (PBI-20).
                        </div>
                    @else
                        @if($noAvailableCouriers)
                            <div class="mb-4 px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
                                ⚠️ Semua kurir internal sedang bertugas atau offline (tidak ada kurir yang <strong>Available</strong>).
                            </div>
                        @endif

                        <div class="flex flex-col lg:flex-row gap-3 items-stretch lg:items-end">
                            <form action="{{ route('admin.orders.update-operational', $selectedOrder->id_orders) }}"
                                method="POST"
                                class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="tab" value="{{ $activeTab }}">

                                <div class="lg:col-span-8">
                                    <label for="kurir_detail_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Pilih Kurir Internal (Available)
                                    </label>
                                    <select id="kurir_detail_id"
                                            name="kurir_detail_id"
                                            {{ $noAvailableCouriers ? 'disabled' : '' }}
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-medium text-slate-800 focus:outline-none focus:border-emerald-500 disabled:bg-slate-100 disabled:text-slate-400">
                                        <option value="">
                                            {{ $noAvailableCouriers ? '-- Tidak ada kurir tersedia saat ini --' : '-- Pilih Kurir Internal --' }}
                                        </option>
                                        @foreach($couriers as $courier)
                                            @php
                                                $courierName = optional($courier->user)->name ?? 'Kurir #' . $courier->id_kurir_detail;
                                                $statusText = $courier->status === 'available' ? 'Ready' : 'On Duty (Saat Ini)';
                                            @endphp
                                            <option value="{{ $courier->id_kurir_detail }}"
                                                    {{ (string) $selectedCourierId === (string) $courier->id_kurir_detail ? 'selected' : '' }}>
                                                {{ $courierName }} ({{ $courier->vehicle_number }} - {{ $statusText }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="lg:col-span-4">
                                    <button type="submit"
                                            {{ $noAvailableCouriers ? 'disabled' : '' }}
                                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#34A853] hover:bg-[#2C9348] disabled:bg-slate-300 text-white font-bold text-xs px-4 py-3 shadow-sm transition cursor-pointer">
                                        <span>🚚</span>
                                        <span>{{ $hasAssignedCourier ? 'Ganti Kurir' : 'Tugaskan Kurir' }}</span>
                                    </button>
                                </div>
                            </form>

                            {{-- Tombol Batalkan Penugasan (hanya muncul jika kurir sudah ditugaskan & belum picked_up) --}}
                            @if($hasAssignedCourier)
                                <form action="{{ route('admin.orders.cancel-assignment', $selectedOrder->id_orders) }}"
                                    method="POST"
                                    onsubmit="return confirm('Batalkan penugasan kurir untuk pesanan ini?')">
                                    @csrf
                                    <button type="submit"
                                            class="w-full lg:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl border border-red-300 bg-white hover:bg-red-50 text-red-600 font-bold text-xs px-4 py-3 transition cursor-pointer">
                                        <span>✕</span>
                                        <span>Batalkan Penugasan</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </main>
    </div>

    {{-- Pop-up Modal Error / Validasi Tidak Valid --}}
    @if(session('error_popup'))
        <div id="error-popup-modal"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-red-100">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center font-bold text-lg shrink-0">
                        !
                    </div>
                    <div class="flex-1">
                        <h4 class="text-base font-bold text-slate-900">Input Tidak Valid / Perhatian</h4>
                        <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                            {{ session('error_popup') }}
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="button"
                            onclick="document.getElementById('error-popup-modal').remove()"
                            class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition cursor-pointer">
                        Mengerti, Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</body>
</html>