@extends('layouts.pembeli')

@section('title', 'Pusat Ulasan & Penilaian Produk | HasilLaut')

@section('content')
<div class="space-y-6 pb-12 w-full">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
        <a href="{{ route('welcome') }}" class="hover:text-slate-600 transition">Beranda</a>
        <span>/</span>
        <span class="text-slate-700 font-semibold">Ulasan &amp; Penilaian</span>
    </nav>

    {{-- Header Halaman --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Pusat Ulasan Produk</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Pilih komoditas hasil laut untuk membaca ulasan pembeli terverifikasi atau memberikan penilaian pesanan Anda.
            </p>
        </div>

        <form action="{{ route('ulasan.index') }}" method="GET" class="relative w-full md:w-80 shrink-0">
            <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text"
                   name="q"
                   value="{{ $search }}"
                   placeholder="Cari nama ikan atau lokasi hub..."
                   class="w-full rounded-xl border border-slate-200 bg-slate-50 pl-9 pr-16 py-2.5 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:border-[#1b4d3e] focus:outline-none transition">
            @if($search !== '')
                <a href="{{ route('ulasan.index') }}" class="absolute right-12 top-1/2 -translate-y-1/2 text-[11px] text-slate-400 hover:text-slate-600">Reset</a>
            @endif
            <button type="submit" class="absolute right-1.5 top-1/2 -translate-y-1/2 rounded-lg bg-[#1b4d3e] hover:bg-[#13372c] px-3 py-1.5 text-[11px] font-bold text-white transition">
                Cari
            </button>
        </form>
    </div>

    {{-- Bagian 1 (Khusus Pembeli Login): Pesanan Selesai yang Menunggu Ulasan --}}
    @auth
        @if($pendingReviewItems->isNotEmpty())
            <section class="bg-amber-50/70 rounded-2xl border border-amber-200/80 p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900 flex items-center gap-2">
                            <i class="bi bi-star-half text-amber-500"></i>
                            <span>Menunggu Ulasan Anda ({{ $pendingReviewItems->count() }})</span>
                        </h2>
                        <p class="text-xs text-slate-600 mt-0.5">Pesanan Anda sudah selesai. Bagikan pengalaman kesegaran produk untuk membantu pembeli lain.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($pendingReviewItems as $pending)
                        @php
                            $pendingProduct = $pending['product'];
                            $pendingOrder = $pending['order'];
                            $pendingImg = $pendingProduct->image
                                ? (\Illuminate\Support\Str::startsWith($pendingProduct->image, 'http') ? $pendingProduct->image : asset('storage/' . $pendingProduct->image))
                                : 'https://images.unsplash.com/photo-1534482498418-fef13c323f46?auto=format&fit=crop&w=400&q=80';
                        @endphp
                        <div class="bg-white rounded-xl border border-amber-200/70 p-4 flex items-center justify-between gap-4 shadow-xs">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <img src="{{ $pendingImg }}" alt="{{ $pendingProduct->name }}" class="w-14 h-14 rounded-xl object-cover shrink-0 bg-slate-100">
                                <div class="min-w-0">
                                    <span class="inline-block text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full px-2 py-0.5 mb-1">
                                        Pesanan #{{ $pendingOrder->order_number }} &bull; Selesai
                                    </span>
                                    <h3 class="text-sm font-bold text-slate-900 truncate">{{ $pendingProduct->name }}</h3>
                                    <p class="text-[11px] text-slate-500 truncate">{{ $pendingProduct->hub_name ?: 'HasilLaut Hub Pangandaran' }}</p>
                                </div>
                            </div>
                            <a href="{{ route('pembeli.produk.reviews', $pendingProduct->id_product) }}"
                               class="shrink-0 rounded-xl bg-[#1b4d3e] hover:bg-[#13372c] px-4 py-2 text-xs font-bold text-white transition">
                                Beri Ulasan &rarr;
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endauth

    {{-- Bagian 2: Pilih Produk untuk Melihat Ulasan --}}
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold text-slate-900">Pilih Produk untuk Melihat Ulasan</h2>
            <span class="text-xs text-slate-500 font-medium">{{ $products->count() }} komoditas tersedia</span>
        </div>

        @if($products->isEmpty())
            <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center space-y-2">
                <i class="bi bi-chat-square-text text-3xl text-slate-300"></i>
                <p class="text-sm font-bold text-slate-800">Produk tidak ditemukan</p>
                <p class="text-xs text-slate-500">Coba kata kunci lain atau tampilkan semua produk hasil laut.</p>
                @if($search !== '')
                    <a href="{{ route('ulasan.index') }}" class="mt-2 inline-flex items-center rounded-xl bg-[#1b4d3e] px-4 py-2 text-xs font-bold text-white hover:bg-[#13372c] transition">
                        Tampilkan Semua Produk
                    </a>
                @endif
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($products as $product)
                    @php
                        $imgUrl = $product->image
                            ? (\Illuminate\Support\Str::startsWith($product->image, 'http') ? $product->image : asset('storage/' . $product->image))
                            : 'https://images.unsplash.com/photo-1534482498418-fef13c323f46?auto=format&fit=crop&w=500&q=80';
                        $totalRev = (int) ($product->reviews_count ?? 0);
                        $avgRev = $totalRev > 0 ? round((float) $product->reviews_avg_rating, 1) : 0.0;
                    @endphp
                    <article class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <a href="{{ route('pembeli.produk.reviews', $product->id_product) }}" class="block relative h-40 bg-slate-100 overflow-hidden">
                                <img src="{{ $imgUrl }}" alt="{{ $product->name }}" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                                <span class="absolute bottom-2.5 left-2.5 bg-black/65 backdrop-blur-sm text-white text-[10px] font-semibold px-2.5 py-1 rounded-full">
                                    {{ $product->category->name ?? 'Hasil Laut' }}
                                </span>
                            </a>

                            <div class="p-4 space-y-2">
                                <a href="{{ route('pembeli.produk.reviews', $product->id_product) }}" class="block">
                                    <h3 class="font-bold text-sm sm:text-base text-slate-900 truncate hover:text-[#1b4d3e] transition" title="{{ $product->name }}">
                                        {{ $product->name }}
                                    </h3>
                                </a>

                                <p class="text-xs text-teal-700 font-medium flex items-center gap-1">
                                    <i class="bi bi-geo-alt-fill text-amber-500"></i>
                                    <span>{{ $product->hub_name ?: 'HasilLaut Hub Pangandaran' }}</span>
                                </p>

                                <div class="flex items-center justify-between pt-1">
                                    <div class="flex items-center gap-1.5 text-xs">
                                        @if($totalRev > 0)
                                            <span class="inline-flex items-center gap-1 font-bold text-slate-900">
                                                <i class="bi bi-star-fill text-amber-400"></i>
                                                {{ number_format($avgRev, 1) }}
                                            </span>
                                            <span class="text-slate-400">({{ $totalRev }} ulasan)</span>
                                        @else
                                            <span class="text-slate-400 inline-flex items-center gap-1">
                                                <i class="bi bi-star text-slate-300"></i>
                                                Belum ada ulasan
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-xs font-extrabold text-[#164E56]">
                                        Rp {{ number_format($product->price, 0, ',', '.') }}/kg
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="px-4 pb-4 pt-1 flex items-center gap-2">
                            <a href="{{ route('pembeli.produk.reviews', $product->id_product) }}"
                               class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#1b4d3e] hover:bg-[#13372c] px-4 py-2.5 text-xs font-bold text-white transition">
                                <i class="bi bi-chat-square-quote"></i>
                                <span>Lihat &amp; Beri Ulasan</span>
                            </a>
                            <a href="{{ route('pembeli.produk.detail', $product->id_product) }}"
                               class="rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 px-3 py-2.5 text-xs font-semibold text-slate-700 transition"
                               title="Lihat Detail Produk">
                                Detail
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

</div>
@endsection
