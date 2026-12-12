@extends('layouts.pembeli')

@section('title', 'Katalog & Pencarian Ikan Segar | HasilLaut')

@section('content')
<div class="w-full">

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="mb-6 p-4 rounded-xl bg-teal-50 border border-teal-200 text-teal-800 text-sm font-medium flex items-center justify-between">
            <span><i class="bi bi-check-circle-fill mr-2"></i>{{ session('success') }}</span>
            <a href="{{ route('pembeli.cart') }}" class="underline font-bold hover:text-teal-950">Lihat Keranjang &rarr;</a>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium">
            <i class="bi bi-exclamation-circle-fill mr-2"></i>{{ session('error') }}
        </div>
    @endif

    <!-- Form Pencarian & Filter Spesifik Terpadu (PBI-11) -->
    <div class="mb-6 rounded-2xl bg-white p-5 border border-gray-200 shadow-sm space-y-4">
        <form action="{{ route('pembeli.katalog') }}" method="GET" class="space-y-3.5">
            <!-- 1. Search Bar Tunggal -->
            <div class="relative w-full">
                <i class="bi bi-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text"
                    name="search"
                    id="search-query"
                    data-testid="product-search-input"
                    value="{{ $search ?? '' }}"
                    placeholder="Cari nama ikan segar, udang, kepiting, lokasi hub, atau kategori..."
                    class="w-full bg-gray-50 border border-gray-200 rounded-xl pl-11 pr-24 py-3 text-sm text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#164E56] transition">
                @if($search)
                    <a href="{{ route('pembeli.katalog', array_filter(['hub' => $selectedHub, 'category' => $categoryId, 'sort' => $sort])) }}"
                       class="absolute right-20 top-1/2 -translate-y-1/2 text-xs text-gray-400 hover:text-gray-600">
                        Reset
                    </a>
                @endif
                <button type="submit" class="absolute right-2 top-1/2 -translate-y-1/2 bg-[#164E56] hover:bg-[#0F393F] text-white text-xs font-semibold px-4 py-1.5 rounded-lg transition">
                    Cari
                </button>
            </div>

            <!-- 2. Filter Spesifik Dropdown (Hub Pesisir, Kategori, Urutkan) -->
            <div class="flex flex-wrap items-center gap-3 pt-3 border-t border-gray-100 text-xs">
                <span class="text-gray-700 font-bold flex items-center gap-1.5 mr-1">
                    <i class="bi bi-funnel-fill text-[#164E56]"></i> Filter Spesifik:
                </span>

                <!-- Filter Khusus Hub Pesisir (Dipencet muncul pilihan hub) -->
                <div class="flex items-center">
                    <label for="filter-hub" class="sr-only">Hub Pesisir</label>
                    <select name="hub" id="filter-hub" onchange="this.form.submit()" class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-white focus:border-[#164E56] focus:bg-white focus:outline-none transition cursor-pointer">
                        <option value="">Semua Hub Pesisir</option>
                        @foreach($availableHubs ?? [] as $hub)
                            <option value="{{ $hub }}" {{ ($selectedHub ?? '') === $hub ? 'selected' : '' }}>{{ $hub }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Kategori (Dipencet muncul pilihan kategori) -->
                @if(isset($categories) && count($categories) > 0)
                    <div class="flex items-center">
                        <label for="filter-category" class="sr-only">Kategori</label>
                        <select name="category" id="filter-category" onchange="this.form.submit()" class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-white focus:border-[#164E56] focus:bg-white focus:outline-none transition cursor-pointer">
                            <option value="">Semua Kategori</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id_categories }}" {{ ($categoryId ?? '') == $category->id_categories ? 'selected' : '' }}>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <!-- Pengurutan (Sorting) -->
                <div class="flex items-center">
                    <label for="filter-sort" class="sr-only">Urutkan</label>
                    <select name="sort" id="filter-sort" onchange="this.form.submit()" class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-white focus:border-[#164E56] focus:bg-white focus:outline-none transition cursor-pointer">
                        <option value="latest" {{ ($sort ?? '') === 'latest' ? 'selected' : '' }}>Urutkan: Terbaru</option>
                        <option value="price_asc" {{ ($sort ?? '') === 'price_asc' ? 'selected' : '' }}>Harga: Terendah</option>
                        <option value="price_desc" {{ ($sort ?? '') === 'price_desc' ? 'selected' : '' }}>Harga: Tertinggi</option>
                        <option value="stock_desc" {{ ($sort ?? '') === 'stock_desc' ? 'selected' : '' }}>Stok: Terbanyak</option>
                    </select>
                </div>

                <!-- Tombol Reset Semua Filter -->
                @if($search || $selectedHub || $categoryId || ($sort && $sort !== 'latest'))
                    <a href="{{ route('pembeli.katalog') }}" class="ml-auto inline-flex items-center gap-1 text-xs font-bold text-rose-600 hover:text-rose-800 transition">
                        <i class="bi bi-x-circle-fill"></i> Reset Semua Filter
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Banner Promo Flash Sale -->
    @include('partials.flash-sale-banner')

    <!-- Section 1: Promo Flash Sale Hari Ini -->
    @include('partials.flash-sale-section')

    <!-- Section 2: Katalog Hasil Laut Terbaru (Reguler) -->
    <section>
        <div class="flex items-center justify-between mb-5">
            <div>
                <h2 class="text-lg sm:text-xl font-bold text-gray-900">
                    Katalog Hasil Laut Terbaru
                </h2>
                @if($search || $selectedHub)
                    <p class="text-xs text-gray-500 mt-0.5">
                        Menampilkan hasil saringan untuk
                        @if($search) kata kunci "<strong class="text-gray-800">{{ $search }}</strong>"@endif
                        @if($selectedHub) di <strong class="text-teal-800">{{ $selectedHub }}</strong>@endif
                    </p>
                @endif
            </div>
            <span class="text-xs text-gray-500 font-medium">
                Menampilkan {{ $products->count() }} komoditas
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6" data-testid="search-results">
            @forelse($products as $product)
                @php
                    $imgUrl = $product->image
                        ? (\Illuminate\Support\Str::startsWith($product->image, 'http') ? $product->image : asset('storage/' . $product->image))
                        : 'https://images.unsplash.com/photo-1534482498418-fef13c323f46?auto=format&fit=crop&w=500&q=80';
                    $detailUrl = route('pembeli.produk.detail', $product->id_product);
                @endphp
                <div data-testid="search-result-card" class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col justify-between group">
                    <div>
                        <!-- Gambar & Badge Kategori (Klik ke Detail Reguler) -->
                        <a href="{{ route('pembeli.produk.detail', $product->id_product) }}" class="block relative h-44 bg-gray-100 overflow-hidden">
                           <img src="{{ $imgUrl }}" onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22500%22 height=%22350%22 viewBox=%220 0 500 350%22%3E%3Crect width=%22500%22 height=%22350%22 fill=%22%23e2e8f0%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2222%22 font-weight=%22bold%22 fill=%22%23475569%22%3EProduk Hasil Laut%3C/text%3E%3C/svg%3E';" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            
                            <span class="absolute bottom-3 left-3 bg-black/65 backdrop-blur-sm text-white text-[11px] font-medium px-2.5 py-1 rounded-full flex items-center gap-1">
                                <i class="bi bi-tag-fill text-teal-300 text-[10px]"></i>
                                {{ $product->category->name ?? 'Hasil Laut' }}
                            </span>
                        </a>

                        <!-- Info Produk -->
                        <div class="p-4">
                            <a href="{{ route('pembeli.produk.detail', $product->id_product) }}" class="block">
                                <h3 class="font-bold text-gray-900 text-base truncate group-hover:text-[#164E56] transition" title="{{ $product->name }}">
                                    {{ $product->name }}
                                </h3>
                            </a>
                            @if($product->hub_name)
                                <p class="text-xs text-teal-700 font-medium mt-0.5 flex items-center gap-1">
                                    <i class="bi bi-geo-alt-fill text-amber-500"></i> {{ $product->hub_name }}
                                </p>
                            @endif
                            <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                                <i class="bi bi-box-seam"></i>
                                @if($product->available_stock > 0)
                                    Stok tersedia: <span class="font-semibold text-gray-700">{{ $product->available_stock }} kg</span>
                                @else
                                    <span class="text-red-500 font-semibold">Stok habis</span>
                                @endif
                            </p>

                            <div class="mt-3">
                                <span class="text-lg font-extrabold text-[#134E55]">
                                    Rp {{ number_format($product->price, 0, ',', '.') }}<span class="text-xs font-semibold text-gray-500">/kg</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Tambah ke Keranjang -->
                    <div class="px-4 pb-4">
                        @auth
                            <form action="{{ route('cart.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id_product }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit"
                                    dusk="btn-add-cart"
                                    data-testid="btn-add-cart-auth"
                                    {{ $product->available_stock <= 0 ? 'disabled' : '' }}
                                    class="w-full text-xs font-bold py-2.5 px-4 rounded-xl transition flex items-center justify-center gap-1.5 {{ $product->available_stock > 0 ? 'bg-[#164E56] hover:bg-[#0F393F] text-white cursor-pointer' : 'bg-gray-200 text-gray-400 cursor-not-allowed' }}">
                                    <i class="bi bi-plus-lg"></i> {{ $product->available_stock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis' }}
                                </button>
                            </form>
                        @else
                            <button type="button"
                                dusk="btn-add-cart"
                                data-testid="btn-add-cart-guest"
                                onclick="triggerLoginRequired('{{ addslashes($product->name) }}')"
                                class="w-full text-xs font-bold py-2.5 px-4 rounded-xl transition flex items-center justify-center gap-1.5 bg-[#164E56] hover:bg-[#0F393F] text-white cursor-pointer">
                                <i class="bi bi-plus-lg"></i> Tambah ke Keranjang
                            </button>
                        @endauth
                    </div>
                </div>
            @empty
                <div data-testid="search-empty-state" class="col-span-full bg-white border border-dashed border-gray-300 rounded-2xl p-10 text-center">
                    <p class="text-base font-bold text-gray-800">
                        {{ $search ? 'Maaf, ikan yang Anda cari belum tersedia' : 'Tidak ada produk hasil laut yang ditemukan.' }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $search ? 'Coba gunakan kata kunci lain atau lihat seluruh komoditas segar kami.' : 'Silakan pilih kategori lain atau cek kembali nanti.' }}
                    </p>
                    @if($search || $categoryId || $selectedHub)
                        <a href="{{ route('pembeli.katalog') }}" class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-[#164E56] hover:bg-[#0F393F] px-5 py-2.5 text-xs font-bold text-white transition">
                            Tampilkan Semua Ikan
                        </a>
                    @endif
                </div>
            @endforelse
        </div>
    </section>

</div>

<!-- Modal Skema: Harus Login Sebelum Menambahkan ke Keranjang (Revisian Kak Nafila) -->
<div id="login-required-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4 transition-opacity" role="dialog" aria-modal="true" aria-labelledby="modal-login-title">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl transition-all" data-testid="login-required-alert">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-600">
            <i class="bi bi-person-lock text-2xl"></i>
        </div>
        <div class="mt-4 text-center">
            <h3 id="modal-login-title" class="text-lg font-bold text-gray-800">Perlu Masuk Akun</h3>
            <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                Silakan masuk (login) terlebih dahulu untuk menambahkan produk <strong id="modal-product-name" class="text-[#164E56]">ikan</strong> ke dalam keranjang belanja Anda.
            </p>
        </div>
        <div class="mt-6 flex flex-col gap-2.5 sm:flex-row">
            <button type="button" onclick="closeLoginModal()" class="w-full sm:w-1/2 rounded-lg border border-gray-300 py-2.5 text-xs font-bold text-gray-700 transition hover:bg-gray-100">
                Batal
            </button>
            <a href="{{ route('pembeli.profile.edit') }}" class="w-full sm:w-1/2 inline-flex items-center justify-center gap-2 rounded-lg bg-[#164E56] py-2.5 text-xs font-bold text-white transition hover:bg-[#0F393F]">
                <i class="bi bi-box-arrow-in-right"></i> Masuk Akun
            </a>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function triggerLoginRequired(productName) {
        const modal = document.getElementById('login-required-modal');
        const nameEl = document.getElementById('modal-product-name');
        if (nameEl) nameEl.textContent = '"' + productName + '"';
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeLoginModal() {
        const modal = document.getElementById('login-required-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    document.addEventListener('click', function(e) {
        const modal = document.getElementById('login-required-modal');
        if (modal && e.target === modal) {
            closeLoginModal();
        }
    });
</script>
@endpush
@endsection
