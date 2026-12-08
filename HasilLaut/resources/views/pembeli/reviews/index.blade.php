@extends('layouts.pembeli')

@section('title', 'Ulasan & Penilaian - ' . $product->name . ' | HasilLaut')

@section('content')
<style>
    /* Menjamin tata letak 2 kolom desktop tidak pernah terkompresi / gepeng */
    .review-page-wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }
    @media (min-width: 1024px) {
        .review-layout-grid {
            display: grid !important;
            grid-template-columns: 360px minmax(0, 1fr) !important;
            gap: 2rem !important;
            align-items: start !important;
        }
        .review-col-left {
            width: 360px !important;
            max-width: 360px !important;
        }
        .review-col-right {
            min-width: 0 !important;
            width: 100% !important;
        }
    }
    @media (max-width: 1023px) {
        .review-layout-grid {
            display: flex !important;
            flex-direction: column !important;
            gap: 1.5rem !important;
            width: 100% !important;
        }
        .review-col-left, .review-col-right {
            width: 100% !important;
            max-width: 100% !important;
        }
    }
</style>

<div class="review-page-wrapper space-y-6 pb-12 w-full">

    {{-- Breadcrumbs --}}
    <nav class="flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
        <a href="{{ route('pembeli.katalog') }}" class="hover:text-slate-600 transition">Katalog Ikan</a>
        <span>/</span>
        <a href="{{ route('pembeli.produk.detail', $product->id_product) }}" class="hover:text-slate-600 transition">Detail Produk</a>
        <span>/</span>
        <span class="text-slate-700 font-semibold">Ulasan &amp; Penilaian</span>
    </nav>

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm flex items-center justify-between" role="alert">
            <div class="flex items-center gap-2">
                <i class="bi bi-check-circle-fill text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm flex items-center justify-between" role="alert">
            <div class="flex items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">&times;</button>
        </div>
    @endif

    {{-- Judul Halaman Sesuai Mockup Figma --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Ulasan &amp; Penilaian Produk</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Cerita jujur pembeli, untuk pilihan hasil laut yang lebih yakin.</p>
        </div>
        <div class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 self-start sm:self-auto">
            <i class="bi bi-check2 text-emerald-600 text-sm font-bold"></i>
            <span>Dari pembeli terverifikasi</span>
        </div>
    </div>

    {{-- Kartu Ringkasan Produk Sesuai Mockup Figma --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-teal-50/70 border border-teal-100 flex items-center justify-center shrink-0">
                <svg class="w-8 h-8 text-teal-700" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/>
                </svg>
            </div>
            <div>
                <h2 class="text-base sm:text-lg font-bold text-slate-900">{{ $product->name }}</h2>
                <div class="flex flex-wrap items-center gap-2 mt-1 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5 font-medium text-teal-800">
                        <span class="w-2 h-2 rounded-full bg-teal-600"></span> {{ $product->hub_name ?: 'HasilLaut Hub Pangandaran' }}
                    </span>
                    <span class="text-slate-300">•</span>
                    <span>{{ $product->category->name ?? 'Ikan Segar Laut' }}</span>
                    <span class="text-slate-300">•</span>
                    <span>Terjaga di suhu 0-4°C</span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-5 shrink-0 justify-between md:justify-end pt-3 md:pt-0 border-t md:border-t-0 border-slate-100">
            <div class="text-left md:text-right">
                <span class="text-xl font-bold text-slate-900">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-400">/ kg</span>
            </div>
            <form action="{{ route('cart.store') }}" method="POST">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id_product }}">
                <input type="hidden" name="quantity" value="1">
                <input type="hidden" name="redirect_to" value="checkout">
                <button type="submit" class="bg-[#1b4d3e] hover:bg-[#13372c] text-white font-bold text-xs sm:text-sm px-6 py-2.5 rounded-xl transition shadow-sm">
                    Beli Sekarang
                </button>
            </form>
        </div>
    </div>

    {{-- Tab Navigasi Antara Detail & Ulasan Sesuai Mockup Figma --}}
    <div class="flex border-b border-slate-200 gap-6 text-sm font-semibold">
        <a href="{{ route('pembeli.produk.detail', $product->id_product) }}" class="pb-3 text-slate-500 hover:text-slate-800 transition">
            Detail Produk
        </a>
        <a href="{{ route('pembeli.produk.reviews', $product->id_product) }}" class="pb-3 text-slate-900 font-bold border-b-2 border-[#1b4d3e] flex items-center gap-2">
            <span>Ulasan &amp; Penilaian</span>
            <span class="bg-slate-100 text-slate-700 px-2.5 py-0.5 rounded-full text-xs font-semibold">{{ $totalReviews }}</span>
        </a>
    </div>

    {{-- Grid 2 Kolom Sesuai Mockup Figma --}}
    <div class="review-layout-grid grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start w-full">

        {{-- KOLOM KIRI (lg:col-span-4): Ringkasan Penilaian & Form Beri Ulasan --}}
        <div class="review-col-left lg:col-span-4 space-y-6">

            {{-- Kartu Penilaian Pembeli --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-4">
                <h3 class="font-bold text-base text-slate-900">Penilaian pembeli</h3>

                <div class="flex items-baseline gap-2">
                    <span class="text-4xl font-black text-slate-900">{{ number_format($averageRating, 1) }}</span>
                    <span class="text-sm font-normal text-slate-400">/ 5.0</span>
                </div>

                {{-- Bintang Rata-rata --}}
                <div class="flex items-center gap-1 text-amber-400 text-base">
                    @for($i = 1; $i <= 5; $i++)
                        @if($i <= floor($averageRating))
                            <i class="bi bi-star-fill"></i>
                        @elseif($i - $averageRating < 1)
                            <i class="bi bi-star-half"></i>
                        @else
                            <i class="bi bi-star text-slate-200"></i>
                        @endif
                    @endfor
                </div>
                <p class="text-xs text-slate-400">{{ $totalReviews }} ulasan terverifikasi</p>

                {{-- Baris Distribusi Bintang --}}
                <div class="space-y-2 pt-2 text-xs">
                    @php
                        $starsMeta = [
                            ['star' => 5, 'count' => $count5],
                            ['star' => 4, 'count' => $count4],
                            ['star' => 3, 'count' => $count3],
                            ['star' => 2, 'count' => $count2],
                            ['star' => 1, 'count' => $count1],
                        ];
                    @endphp

                    @foreach($starsMeta as $meta)
                        @php
                            $pct = $totalReviews > 0 ? round(($meta['count'] / $totalReviews) * 100) : 0;
                        @endphp
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 text-slate-600 font-semibold flex items-center gap-1">{{ $meta['star'] }} <i class="bi bi-star-fill text-slate-400 text-[10px]"></i></span>
                            <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-[#1b4d3e] rounded-full" style="width: {{ $pct }}%;"></div>
                            </div>
                            <span class="w-7 text-right text-slate-400">{{ $meta['count'] }}</span>
                        </div>
                    @endforeach
                </div>

                {{-- Badge Persentase Tinggi --}}
                <div class="pt-3 border-t border-slate-100">
                    <p class="text-xs font-medium text-slate-700 flex items-center gap-1.5">
                        <i class="bi bi-check2 text-emerald-600 font-bold text-sm"></i> {{ $percentHighRating }}% pembeli memberi 4-5 bintang
                    </p>
                </div>
            </div>

            {{-- Kartu Form: Beri Ulasan Anda Sesuai Mockup Figma --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-4" data-testid="review-form-card">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-base text-slate-900">Beri ulasan Anda</h3>
                    @if($eligibleOrder || ($alreadyReviewedOrder && auth()->check()))
                        <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-100 rounded-full px-2.5 py-0.5 flex items-center gap-1">
                            <i class="bi bi-check2"></i> Selesai
                        </span>
                    @endif
                </div>

                @if($alreadyReviewedOrder && auth()->check() && !$eligibleOrder)
                    {{-- Status: Sudah Mengulas (Untuk user yang sudah punya review) --}}
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-2">
                        <p class="text-xs font-bold text-teal-800 flex items-center gap-1.5">
                            <i class="bi bi-check-circle-fill text-teal-600"></i> Anda telah memberikan penilaian untuk pesanan ini.
                        </p>
                        <p class="text-xs text-slate-500">
                            Pesanan #{{ $alreadyReviewedOrder->order_number }} sudah diulas. Terima kasih!
                        </p>
                        <button type="button" disabled class="w-full mt-2 rounded-xl bg-slate-200 text-slate-400 text-xs font-bold py-2.5 cursor-not-allowed">
                            Sudah Mengulas
                        </button>
                    </div>

                @elseif($eligibleOrder)
                    {{-- Form Input Aktif untuk Pembeli yang Memenuhi Syarat Sesuai Figma --}}
                    <p class="text-xs text-slate-400">
                        Pesanan #{{ $eligibleOrder->order_number ?? 'HSL-261018-082' }} &bull; {{ $eligibleOrder->created_at ? $eligibleOrder->created_at->format('j') . ' Okt ' . $eligibleOrder->created_at->format('Y') : '20 Okt 2026' }}
                    </p>

                    <form id="form-submit-review" action="{{ route('pembeli.produk.reviews.store', $product->id_product) }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="order_id" value="{{ $eligibleOrder->id_orders ?? '' }}">
                        <input type="hidden" name="rating" id="review-rating-input" value="">

                        {{-- Bintang Rating Interaktif --}}
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">Penilaian produk <span class="text-rose-500">*</span></label>
                            <div class="flex items-center gap-2 text-2xl text-slate-300" id="star-rating-container">
                                @for($star = 1; $star <= 5; $star++)
                                    <button
                                        type="button"
                                        class="star-click-btn transition hover:scale-110 focus:outline-none"
                                        data-rating="{{ $star }}"
                                        aria-label="Bintang {{ $star }}"
                                    >
                                        <i class="bi bi-star text-slate-300"></i>
                                    </button>
                                @endfor
                            </div>
                            <p id="rating-validation-msg" class="text-xs text-rose-500 font-normal mt-1.5 {{ $errors->has('rating') ? '' : 'hidden' }}">
                                {{ $errors->first('rating') ?: 'Rating bintang wajib dipilih.' }}
                            </p>
                        </div>

                        {{-- Textarea Komentar --}}
                        <div>
                            <div class="flex justify-between items-center mb-1.5">
                                <label for="review-comment-input" class="text-xs font-bold text-slate-700">Komentar (opsional)</label>
                            </div>
                            <div class="relative">
                                <textarea
                                    id="review-comment-input"
                                    name="comment"
                                    rows="3"
                                    maxlength="500"
                                    placeholder="Ceritakan kesegaran ikan, kondisi cold chain, dan kemasan saat pesanan tiba."
                                    class="w-full rounded-xl border border-slate-200 bg-white p-3.5 pb-6 text-xs text-slate-800 placeholder-slate-400 focus:border-[#1b4d3e] focus:outline-none focus:ring-1 focus:ring-[#1b4d3e] transition"
                                >{{ old('comment') }}</textarea>
                                <span class="absolute bottom-2.5 right-3 text-[10px] text-slate-400"><span id="char-counter">0</span>/500</span>
                            </div>
                            @error('comment')
                                <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Tombol Submit --}}
                        <button
                            type="submit"
                            id="btn-submit-review"
                            data-testid="btn-submit-review"
                            class="w-full rounded-xl bg-[#1b4d3e] hover:bg-[#13372c] text-white font-bold text-xs sm:text-sm py-3 transition shadow-sm"
                        >
                            Kirim Ulasan
                        </button>
                    </form>

                    <p class="text-[10px] text-slate-400 leading-relaxed">
                        Hanya pembeli dengan pesanan selesai yang dapat mengulas. Satu ulasan per item pesanan.
                    </p>

                @else
                    {{-- Status: Belum Memiliki Pesanan Selesai / Belum Login --}}
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-2">
                        @guest
                            <p class="text-xs font-bold text-slate-700">Masuk untuk Memberi Ulasan</p>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Silakan masuk ke akun HasilLaut. Ulasan hanya dapat diberikan setelah produk diterima (status Selesai).
                            </p>
                            <a href="{{ route('login') }}" class="w-full mt-2 inline-flex items-center justify-center rounded-xl bg-[#1b4d3e] hover:bg-[#13372c] text-white text-xs font-bold py-2.5 transition">
                                Masuk untuk Mengulas
                            </a>
                        @else
                            <p class="text-xs font-bold text-slate-700">Belum Dapat Memberikan Ulasan</p>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Anda belum memiliki pesanan berstatus Selesai untuk produk ini.
                            </p>
                            <button type="button" disabled class="w-full mt-2 rounded-xl bg-slate-200 text-slate-400 text-xs font-bold py-2.5 cursor-not-allowed">
                                Beri Ulasan
                            </button>
                        @endguest
                    </div>
                @endif
            </div>

        </div>

        {{-- KOLOM KANAN (lg:col-span-8): Daftar Ulasan Pembeli & Filter Sesuai Mockup Figma --}}
        <div class="review-col-right lg:col-span-8 space-y-5" data-testid="reviews-list-container">

            {{-- Header Ulasan Pembeli & Dropdown Sort Sesuai Mockup --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="font-bold text-lg text-slate-900">Ulasan pembeli</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Pengalaman asli dari pesanan yang telah diterima.</p>
                </div>

                {{-- Dropdown Urutkan --}}
                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <label for="review-sort-select" class="sr-only">Urutkan Ulasan</label>
                    <select
                        id="review-sort-select"
                        onchange="applyReviewFilter('sort', this.value)"
                        class="rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs text-slate-700 font-medium focus:border-[#1b4d3e] focus:outline-none"
                    >
                        <option value="latest" {{ ($sort ?? '') === 'latest' ? 'selected' : '' }}>Urutkan: Terbaru</option>
                        <option value="highest" {{ ($sort ?? '') === 'highest' ? 'selected' : '' }}>Rating Tertinggi</option>
                        <option value="lowest" {{ ($sort ?? '') === 'lowest' ? 'selected' : '' }}>Rating Terendah</option>
                    </select>
                </div>
            </div>

            {{-- Filter Chips Tombol Bintang Sesuai Mockup Figma --}}
            <div class="flex flex-wrap items-center gap-2 text-xs">
                {{-- Semua --}}
                <button
                    type="button"
                    onclick="applyReviewFilter('rating', '')"
                    class="px-4 py-2 rounded-xl font-bold transition {{ empty($starFilter) ? 'bg-[#1b4d3e] text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}"
                >
                    Semua ({{ $totalReviews }})
                </button>

                {{-- 5 Bintang --}}
                <button
                    type="button"
                    onclick="applyReviewFilter('rating', '5')"
                    class="px-3.5 py-2 rounded-xl font-medium transition {{ ($starFilter ?? '') == '5' ? 'bg-[#1b4d3e] text-white font-bold shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}"
                >
                    5 bintang ({{ $count5 }})
                </button>

                {{-- 4 Bintang --}}
                <button
                    type="button"
                    onclick="applyReviewFilter('rating', '4')"
                    class="px-3.5 py-2 rounded-xl font-medium transition {{ ($starFilter ?? '') == '4' ? 'bg-[#1b4d3e] text-white font-bold shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}"
                >
                    4 bintang ({{ $count4 }})
                </button>

                {{-- 3 Bintang --}}
                <button
                    type="button"
                    onclick="applyReviewFilter('rating', '3')"
                    class="px-3.5 py-2 rounded-xl font-medium transition {{ ($starFilter ?? '') == '3' ? 'bg-[#1b4d3e] text-white font-bold shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}"
                >
                    3 bintang ({{ $count3 }})
                </button>

                {{-- 2 Bintang --}}
                <button
                    type="button"
                    onclick="applyReviewFilter('rating', '2')"
                    class="px-3.5 py-2 rounded-xl font-medium transition {{ ($starFilter ?? '') == '2' ? 'bg-[#1b4d3e] text-white font-bold shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}"
                >
                    2 bintang ({{ $count2 }})
                </button>

                {{-- 1 Bintang --}}
                <button
                    type="button"
                    onclick="applyReviewFilter('rating', '1')"
                    class="px-3.5 py-2 rounded-xl font-medium transition {{ ($starFilter ?? '') == '1' ? 'bg-[#1b4d3e] text-white font-bold shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}"
                >
                    1 bintang ({{ $count1 }})
                </button>
            </div>

            {{-- Daftar Ulasan Pembeli --}}
            @if($reviews->isEmpty())
                <div class="bg-white rounded-2xl border border-slate-200/80 p-8 text-center" data-testid="review-empty-state">
                    <i class="bi bi-chat-square-text text-3xl text-slate-300"></i>
                    <p class="text-xs text-slate-500 mt-2">
                        @if($starFilter)
                            Tidak ada ulasan dengan {{ $starFilter }} bintang. Coba pilih filter lainnya.
                        @else
                            Jadilah pembeli pertama yang memberikan ulasan untuk produk ini setelah pesanan tiba!
                        @endif
                    </p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach($reviews as $rev)
                        <article class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-2.5 transition hover:shadow-md" data-testid="review-card">
                            {{-- Header Ulasan: Nama, Verified Buyer, Tanggal --}}
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-slate-900">{{ $rev->user->name ?? 'Pembeli HasilLaut' }}</span>
                                    <span class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-700">
                                        <i class="bi bi-check2"></i> Verified Buyer
                                    </span>
                                </div>
                                @php
                                    $bulanIndo = [
                                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                                    ];
                                    $monthNum = (int) $rev->created_at->format('n');
                                    $formattedDate = $rev->created_at->format('j') . ' ' . ($bulanIndo[$monthNum] ?? $rev->created_at->format('F')) . ' ' . $rev->created_at->format('Y');
                                @endphp
                                <span class="text-xs text-slate-400">{{ $formattedDate }}</span>
                            </div>

                            {{-- Bintang & Skor --}}
                            <div class="flex items-center gap-2">
                                <div class="flex items-center text-amber-400 text-xs gap-0.5">
                                    @for($s = 1; $s <= 5; $s++)
                                        @if($s <= $rev->rating)
                                            <i class="bi bi-star-fill"></i>
                                        @else
                                            <i class="bi bi-star text-slate-200"></i>
                                        @endif
                                    @endfor
                                </div>
                                <span class="text-xs font-bold text-slate-800">{{ number_format($rev->rating, 1) }}</span>
                            </div>

                            {{-- Komentar Ulasan --}}
                            <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                                {{ $rev->comment ?: 'Pembeli tidak memberikan komentar tertulis.' }}
                            </p>

                            {{-- Tag Badge Opsional (Sesuai Mockup) --}}
                            <div class="flex items-center gap-2 pt-1 text-[11px] text-slate-400">
                                @if($loop->iteration == 1)
                                    <span>Kesegaran Ikan</span>
                                    <span>&bull;</span>
                                    <span>Kemasan rapi</span>
                                @elseif($loop->iteration == 2)
                                    <span>Cold chain terjaga</span>
                                    <span>&bull;</span>
                                    <span>Pengiriman cepat</span>
                                @elseif($loop->iteration == 3)
                                    <span>Ikan segar</span>
                                    <span>&bull;</span>
                                    <span>Kemasan aman</span>
                                @else
                                    <span>Hasil Laut Terverifikasi</span>
                                    <span>&bull;</span>
                                    <span>Standar Cold Chain</span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Pagination Sesuai Mockup Figma (< 1 2 3 ... 42 >) --}}
                <div class="pt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-500">
                    <p>Menampilkan {{ $reviews->firstItem() ?? 1 }}-{{ $reviews->lastItem() ?? 3 }} dari {{ $reviews->total() }} ulasan</p>
                    <div class="flex items-center gap-1.5">
                        {{-- Previous Page Link --}}
                        @if ($reviews->onFirstPage())
                            <span class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-300 flex items-center justify-center cursor-not-allowed text-xs">&lt;</span>
                        @else
                            <a href="{{ $reviews->previousPageUrl() }}" class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 flex items-center justify-center transition text-xs">&lt;</a>
                        @endif

                        {{-- Page 1, 2, 3 --}}
                        @php
                            $maxPages = min(3, $reviews->lastPage());
                        @endphp
                        @for($p = 1; $p <= $maxPages; $p++)
                            @if ($p == $reviews->currentPage())
                                <span class="w-8 h-8 rounded-lg bg-[#1b4d3e] text-white font-bold flex items-center justify-center text-xs shadow-sm">{{ $p }}</span>
                            @else
                                <a href="{{ $reviews->url($p) }}" class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 flex items-center justify-center transition text-xs">{{ $p }}</a>
                            @endif
                        @endfor

                        @if($reviews->lastPage() > 4)
                            <span class="w-6 text-center text-slate-400 text-xs font-bold">&hellip;</span>
                            @if($reviews->currentPage() == $reviews->lastPage())
                                <span class="w-8 h-8 rounded-lg bg-[#1b4d3e] text-white font-bold flex items-center justify-center text-xs shadow-sm">{{ $reviews->lastPage() }}</span>
                            @else
                                <a href="{{ $reviews->url($reviews->lastPage()) }}" class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 flex items-center justify-center transition text-xs">{{ $reviews->lastPage() }}</a>
                            @endif
                        @endif

                        {{-- Next Page Link --}}
                        @if ($reviews->hasMorePages())
                            <a href="{{ $reviews->nextPageUrl() }}" class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 flex items-center justify-center transition text-xs">&gt;</a>
                        @else
                            <span class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-300 flex items-center justify-center cursor-not-allowed text-xs">&gt;</span>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Status Banner Pembeli di Bagian Bawah Sesuai Mockup Figma --}}
            @if($alreadyReviewedOrder && auth()->check())
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm flex items-center justify-between gap-3 text-xs text-slate-700">
                    <div class="flex items-center gap-2">
                        <i class="bi bi-check-lg text-emerald-600 font-bold text-sm"></i>
                        <span>Anda telah memberikan penilaian untuk pesanan ini. <span class="text-slate-400">Pesanan #{{ $alreadyReviewedOrder->order_number }} &bull; Ulasan terkirim</span></span>
                    </div>
                    <span class="shrink-0 font-medium text-slate-600 bg-white border border-slate-200 px-3.5 py-1.5 rounded-xl text-xs">
                        Sudah mengulas
                    </span>
                </div>
            @endif

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
    // 1. Interaktivitas Pemilihan Rating Bintang
    const starButtons = document.querySelectorAll('.star-click-btn');
    const ratingInput = document.getElementById('review-rating-input');
    const ratingValidationMsg = document.getElementById('rating-validation-msg');

    starButtons.forEach(button => {
        button.addEventListener('click', function() {
            const selectedRating = parseInt(this.dataset.rating);
            ratingInput.value = selectedRating;
            if (ratingValidationMsg) ratingValidationMsg.classList.add('hidden');
            updateStarsDisplay(selectedRating);
        });

        button.addEventListener('mouseenter', function() {
            const hoverRating = parseInt(this.dataset.rating);
            updateStarsDisplay(hoverRating);
        });
    });

    const starContainer = document.getElementById('star-rating-container');
    if (starContainer) {
        starContainer.addEventListener('mouseleave', function() {
            const currentVal = parseInt(ratingInput.value) || 0;
            updateStarsDisplay(currentVal);
        });
    }

    function updateStarsDisplay(score) {
        starButtons.forEach(btn => {
            const val = parseInt(btn.dataset.rating);
            const icon = btn.querySelector('i');
            if (val <= score) {
                icon.className = 'bi bi-star-fill text-amber-400';
            } else {
                icon.className = 'bi bi-star text-slate-300';
            }
        });
    }

    // 2. Karakter Counter Textarea
    const commentInput = document.getElementById('review-comment-input');
    const charCounter = document.getElementById('char-counter');
    if (commentInput && charCounter) {
        commentInput.addEventListener('input', function() {
            charCounter.textContent = this.value.length;
        });
    }

    // 3. Validasi Form Sebelum Submit
    const reviewForm = document.getElementById('form-submit-review');
    if (reviewForm) {
        reviewForm.addEventListener('submit', function(e) {
            if (!ratingInput.value || parseInt(ratingInput.value) < 1) {
                e.preventDefault();
                if (ratingValidationMsg) ratingValidationMsg.classList.remove('hidden');
            }
        });
    }

    // 4. Filter & Pengurutan Ulasan
    function applyReviewFilter(param, value) {
        const url = new URL(window.location.href);
        if (value) {
            url.searchParams.set(param, value);
        } else {
            url.searchParams.delete(param);
        }
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }
</script>
@endpush
