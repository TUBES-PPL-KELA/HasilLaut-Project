@extends('layouts.admin')
@section('title', 'Detail & Pengemasan ' . ($order->order_number ?? '') . ' - HasilLaut')

@section('content')
<div class="p-6 lg:p-8 max-w-[1440px] mx-auto space-y-6">

    {{-- Alert Client Offline (TC-PBI05-004) --}}
    <div id="offlineAlertBox" class="hidden p-4 rounded-2xl bg-rose-50 border border-rose-300 text-rose-800 text-sm font-bold">
        Gagal memperbarui status pesanan
    </div>

    {{-- Breadcrumb & Back --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.packing.index') }}"
               class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-white border border-slate-200 text-[#013137] hover:bg-slate-50 transition">
                &larr;
            </a>
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-xl lg:text-2xl font-bold text-[#013137]">
                        Detail & Pengemasan {{ $order->order_number ?? '#ORD-' . $order->id_orders }}
                    </h1>
                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $isAlreadyPacked ? 'bg-[#215E68] text-white' : ($order->computed_status === 'Dibayar' ? 'bg-emerald-100 text-emerald-800' : ($isCod ? 'bg-sky-100 text-[#215E68]' : 'bg-amber-100 text-amber-800')) }}">
                        {{ ($isCod && !$isPaid && !$isAlreadyPacked) ? 'COD (Siap Dikemas)' : $order->computed_status }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Dibuat pada {{ \Carbon\Carbon::parse($order->created_at)->format('d M Y, H:i') }} WIB • Hub Pangandaran</p>
            </div>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if(session('info'))
        <div class="p-4 rounded-2xl bg-[#297376]/10 border border-[#297376]/30 text-[#013137] text-sm font-medium">
            {{ session('info') }}
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-bold">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900 text-sm font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Info COD vs Peringatan TC-PBI05-003 jika non-COD belum dibayar / Pending --}}
    @if($isCod && !$isPaid && !$isAlreadyPacked)
        <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200 flex items-start gap-3">
            <span class="text-[#215E68] font-bold text-lg leading-none">i</span>
            <div>
                <h3 class="text-sm font-bold text-[#013137]">Pesanan COD (Bayar di Tempat)</h3>
                <p class="text-xs text-[#215E68] mt-1">
                    Pembayaran dilakukan saat pesanan tiba di tujuan. Silakan lengkapi checklist rantai dingin dan klik "Tandai Produk Disiapkan" agar pesanan dapat diantar.
                </p>
            </div>
        </div>
    @elseif(!$canPrepare)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 flex items-start gap-3">
            <span class="text-amber-600 font-bold text-lg leading-none">!</span>
            <div>
                <h3 class="text-sm font-bold text-amber-900">Status Pesanan: Pending (Belum Dibayar)</h3>
                <p class="text-xs text-amber-800 mt-1">
                    Tombol "Tandai Produk Disiapkan" dalam kondisi nonaktif (disabled) dan aksi pengemasan ditolak selama pembayaran belum berstatus lunas.
                </p>
            </div>
        </div>
    @endif

    {{-- Grid Utama 12 Kolom --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- Kolom Kiri (7 Kolom): Rincian Item & Catatan Khusus Pembeli (TC-PBI05-002) --}}
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#013137]">Rincian Item Belanjaan</h2>
                        <p class="text-xs text-slate-500">Nama komoditas, foto produk, berat (kg), dan catatan pembeli</p>
                    </div>
                    <span class="px-3 py-1 rounded-xl bg-[#297376]/10 text-[#297376] text-xs font-bold">
                        Total: {{ number_format($totalWeight, 2) }} kg
                    </span>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach($order->orderItems as $item)
                        @php
                            $product = $item->product;
                            $imgUrl = ($product && $product->image)
                                ? asset('storage/' . $product->image)
                                : 'https://images.unsplash.com/photo-1534482421-64566f976cfa?auto=format&fit=crop&w=300&q=80';
                            $lineTotal = $item->quantity * $item->price;
                        @endphp
                        <div class="p-5 flex items-center gap-4">
                            <img src="{{ $imgUrl }}" alt="{{ $product->name ?? 'Komoditas' }}"
                                 class="w-20 h-20 rounded-xl object-cover border border-slate-200 shrink-0">

                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-bold text-[#013137]">{{ $product->name ?? 'Produk HasilLaut' }}</h3>
                                    @if($item->flash_sale_item_id)
                                        <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-bold">
                                            Flash Sale
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md bg-[#5C9396]/15 text-[#215E68] text-[10px] font-bold">
                                            {{ $product->category->name ?? 'Segar' }}
                                        </span>
                                    @endif
                                </div>

                                <p class="text-xs text-slate-500 mt-1 line-clamp-2">
                                    {{ $product->description ?? 'Komoditas segar hasil tangkapan nelayan Pangandaran.' }}
                                </p>

                                <div class="flex flex-wrap items-center gap-4 mt-2.5 text-xs">
                                    <span class="font-bold text-[#215E68] bg-[#215E68]/10 px-2.5 py-1 rounded-lg">
                                        Berat: {{ number_format($item->quantity, 2) }} kg
                                    </span>
                                    <span class="text-slate-500">
                                        Harga: Rp {{ number_format($item->price, 0, ',', '.') }}/kg
                                    </span>
                                </div>
                            </div>

                            <div class="text-right shrink-0">
                                <p class="text-xs text-slate-400">Subtotal</p>
                                <p class="text-sm font-bold text-[#013137]">Rp {{ number_format($lineTotal, 0, ',', '.') }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Catatan Khusus Pembeli (TC-PBI05-002) --}}
                <div class="px-6 py-4 bg-[#F8FAFC] border-t border-slate-200/70">
                    <p class="text-xs font-bold text-[#013137]">Catatan Khusus Pembeli</p>
                    <p class="text-xs text-slate-600 mt-1">
                        {{ $buyerNote ?? 'Tidak ada catatan khusus dari pembeli.' }}
                    </p>
                </div>
            </div>

            {{-- Informasi Penerima & Pembayaran --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Informasi Penerima</h3>
                    <p class="text-sm font-bold text-[#013137]">{{ $order->user->name ?? 'Pelanggan HasilLaut' }}</p>
                    <p class="text-xs text-slate-600 mt-1">{{ $order->pembeliDetail->phone_number ?? '-' }}</p>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        {{ $order->pembeliDetail->address ?? 'Alamat wilayah Kabupaten Pangandaran' }}
                    </p>
                </div>
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Pembayaran & Total</h3>
                    <p class="text-sm font-bold text-[#013137]">
                        Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                    </p>
                    <p class="text-xs text-slate-500 mt-1">
                        Metode: {{ strtoupper($order->payment->payment_method ?? 'Payment Gateway') }} • {{ $order->payment->payment_gateway_inv_id ?? '-' }}
                    </p>
                    <span class="inline-block mt-2 px-3 py-1 rounded-lg text-xs font-bold {{ $isPaid ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($isCod ? 'bg-sky-50 text-[#215E68] border border-sky-200' : 'bg-amber-50 text-amber-800 border border-amber-200') }}">
                        {{ $isPaid ? 'Dibayar' : ($isCod ? 'COD (Bayar di Tempat)' : 'Pending') }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan (5 Kolom): Cold Chain Packaging Checklist & Tombol Aksi --}}
        <div class="lg:col-span-5">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-5">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#297376]">SOP Gudang Hub</span>
                    <h2 class="text-base font-bold text-[#013137] mt-0.5">Cold Chain Packaging Checklist</h2>
                    <p class="text-xs text-slate-500 mt-1">Lengkapi checklist pengemasan rantai dingin sebelum menyerahkan ke antrean kurir.</p>
                </div>

                <form id="packingForm" action="{{ route('admin.packing.update', $order->id_orders) }}" method="POST" class="space-y-4">
                    @csrf

                    @php
                        $checklistItems = [
                            'timbang'   => 'Berat bersih komoditas sesuai pesanan (' . number_format($totalWeight, 2) . ' kg)',
                            'bersih'    => 'Komoditas telah dibersihkan & dikemas dalam plastik kedap air',
                            'pendingin' => 'Ice pack / gel pendingin terpasang sesuai standar rantai dingin',
                            'label'     => 'Label nomor pesanan (' . ($order->order_number ?? '#ORD-' . $order->id_orders) . ') & alamat tertempel jelas',
                        ];
                    @endphp

                    <div class="space-y-3">
                        @foreach($checklistItems as $key => $label)
                            <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200/80 bg-[#F8FAFC] hover:border-[#215E68]/40 cursor-pointer transition">
                                <input type="checkbox" name="checklist[]" value="{{ $key }}"
                                       {{ $isAlreadyPacked ? 'checked disabled' : '' }}
                                       {{ !$canPrepare ? 'disabled' : '' }}
                                       class="mt-0.5 w-4 h-4 rounded text-[#215E68] focus:ring-[#215E68]">
                                <span class="text-xs font-medium text-[#013137] leading-relaxed">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div>
                        <label for="packing_note" class="block text-xs font-semibold text-[#013137] mb-1.5">
                            Catatan Pengemasan Gudang (Opsional)
                        </label>
                        <textarea id="packing_note" name="packing_note" rows="2"
                                  {{ (!$canPrepare || $isAlreadyPacked) ? 'disabled' : '' }}
                                  placeholder="Contoh: Tambahan ice pack untuk pengiriman jarak jauh..."
                                  class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs text-[#013137] focus:outline-none focus:border-[#215E68] disabled:bg-slate-100"></textarea>
                    </div>

                    @if($isAlreadyPacked)
                        <div class="p-3.5 rounded-xl bg-[#215E68]/10 border border-[#215E68]/20 text-center">
                            <p class="text-xs font-bold text-[#013137]">Status: produk_disiapkan</p>
                            <p class="text-[11px] text-[#215E68] mt-0.5">Pesanan sudah masuk ke antrean kurir.</p>
                        </div>
                    @else
                        <button type="submit" id="btnTandaiDisiapkan"
                                {{ !$canPrepare ? 'disabled' : '' }}
                                class="w-full py-3.5 px-4 rounded-xl text-sm font-bold text-white transition shadow-sm flex items-center justify-center gap-2
                                {{ $canPrepare ? 'bg-[#215E68] hover:bg-[#013137] cursor-pointer' : 'bg-slate-300 text-slate-500 cursor-not-allowed' }}">
                            Tandai Produk Disiapkan
                        </button>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Proteksi Koneksi Terputus (TC-PBI05-004) --}}
<script>
    document.getElementById('packingForm')?.addEventListener('submit', function (e) {
        const offlineBox = document.getElementById('offlineAlertBox');
        if (!navigator.onLine) {
            e.preventDefault();
            if (offlineBox) {
                offlineBox.classList.remove('hidden');
                offlineBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            alert('Gagal memperbarui status pesanan');
            return;
        }
        offlineBox?.classList.add('hidden');
        const btn = document.getElementById('btnTandaiDisiapkan');
        if (btn && !btn.disabled) {
            btn.disabled = true;
            btn.innerText = 'Menyimpan Status...';
        }
    });
</script>
@endsection
