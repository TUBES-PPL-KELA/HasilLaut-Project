@extends('layouts.pembeli')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <h3 class="text-xl font-bold text-gray-900 mb-4">Pesanan Saya</h3>

    {{-- Form Filter Status Pembayaran & Pengiriman --}}
    <form method="GET" action="{{ route('buyer.orders.index') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6" id="filter-form">
        <select name="payment_status" id="payment_status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <option value="">Semua Status Pembayaran</option>
            @foreach(['unpaid', 'paid', 'expired', 'refunded'] as $pStatus)
                <option value="{{ $pStatus }}" {{ request('payment_status') == $pStatus ? 'selected' : '' }}>
                    {{ ucfirst($pStatus) }}
                </option>
            @endforeach
        </select>

        <select name="shipment_status" id="shipment_status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <option value="">Semua Status Pengiriman</option>
            @foreach(['assigned', 'picked_up', 'delivered'] as $sStatus)
                <option value="{{ $sStatus }}" {{ request('shipment_status') == $sStatus ? 'selected' : '' }}>
                    {{ ucfirst(str_replace('_', ' ', $sStatus)) }}
                </option>
            @endforeach
        </select>

        <button type="submit" id="btn-filter" class="bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg px-4 py-2 text-sm">
            Filter Pesanan
        </button>
    </form>

    {{-- Daftar Kartu Pesanan --}}
    @forelse($orders as $order)
        <div class="bg-white border border-gray-200 rounded-xl p-4 mb-3 flex justify-between items-center shadow-sm order-card" data-order-number="{{ $order->order_number }}">
            <div>
                <h6 class="font-bold text-gray-900">{{ $order->order_number }}</h6>
                <p class="text-sm text-gray-600 mt-1">Total: Rp {{ number_format($order->total_amount, 0, ',', '.') }}</p>
                <div class="mt-2 flex gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                        Bayar: {{ strtoupper($order->payment->status ?? $order->status_pesanan ?? 'UNPAID') }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                        Kirim: {{ strtoupper($order->shipment->status ?? 'MENUNGGU KURIR') }}
                    </span>
                </div>
            </div>
            <a href="{{ route('buyer.orders.show', $order->id_orders) }}" class="border border-blue-600 text-blue-600 hover:bg-blue-50 px-3 py-1.5 rounded-lg text-sm font-medium">
                Lacak & Detail
            </a>
        </div>
    @empty
        <div id="empty-orders" class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-xl p-4 text-sm">
            Belum ada pesanan yang sesuai filter.
        </div>
    @endforelse
</div>
@endsection