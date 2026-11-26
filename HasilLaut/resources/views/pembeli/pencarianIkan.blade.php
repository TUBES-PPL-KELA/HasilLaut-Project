@extends('layouts.pembeli')

@section('title', 'Pencarian Ikan | HasilLaut')

@section('content')
    @php
        $search = $keyword ?? request('q', '');
    @endphp

    <!-- Flash Notification -->
    @if(session('error'))
        <div class="mb-4 flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
            <div class="flex items-center gap-2">
                <i class="bi bi-exclamation-circle-fill text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">&times;</button>
        </div>
    @endif
    @if(session('success'))
        <div class="mb-4 flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="alert">
            <div class="flex items-center gap-2">
                <i class="bi bi-check-circle-fill text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
        </div>
    @endif

    <section id="search-results" data-testid="search-results" aria-labelledby="search-title" class="space-y-5">
        <!-- Header Halaman & Input Pencarian -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-gray-100">
            <div>
                <h1 id="search-title" class="text-2xl font-bold text-[#1b4d3e]">Pencarian Ikan</h1>
                @if ($search !== '')
                    <p class="mt-1 text-sm text-gray-600">Hasil pencarian untuk "<strong class="text-gray-900">{{ $search }}</strong>"</p>
                @else
                    <p class="mt-1 text-sm text-gray-600">Temukan ragam ikan dan hasil laut segar langsung dari nelayan pesisir.</p>
                @endif
            </div>

            <!-- In-page Search Bar (#search-query) -->
            <form action="{{ route('pembeli.pencarian-ikan') }}" method="GET" class="relative w-full sm:w-80">
                <label for="search-query" class="sr-only">Cari ikan</label>
                <input
                    id="search-query"
                    data-testid="product-search-input"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari ikan, hub, kategori..."
                    class="w-full rounded-lg border border-gray-300 bg-white py-2 pl-4 pr-10 text-sm text-gray-800 placeholder-gray-400 focus:border-[#1b4d3e] focus:outline-none focus:ring-1 focus:ring-[#1b4d3e]"
                >
                <button type="submit" aria-label="Cari" class="absolute right-3 top-2.5 text-gray-400 hover:text-[#1b4d3e]">
                    <i class="bi bi-search"></i>
                    <span class="sr-only">Cari</span>
                </button>
            </form>
        </div>

        <!-- Filter Spesifik (Hub Pesisir, Kategori, Urutan) -->
        <div class="flex flex-wrap items-center gap-2 pt-1 text-xs">
            <span class="text-gray-500 font-semibold mr-1"><i class="bi bi-funnel mr-1"></i>Filter Spesifik:</span>

            <!-- Filter Hub -->
            <select onchange="applySearchFilter('hub', this.value)" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs text-gray-700 focus:border-[#1b4d3e] focus:outline-none">
                <option value="">Semua Hub Pesisir</option>
                @foreach($availableHubs ?? [] as $hub)
                    <option value="{{ $hub }}" {{ ($selectedHub ?? '') === $hub ? 'selected' : '' }}>{{ $hub }}</option>
                @endforeach
            </select>

            <!-- Filter Kategori -->
            @if(isset($categories) && count($categories) > 0)
                <select onchange="applySearchFilter('category', this.value)" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs text-gray-700 focus:border-[#1b4d3e] focus:outline-none">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->name }}" {{ ($selectedCategory ?? '') === $category->name ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                </select>
            @endif

            <!-- Sorting -->
            <select onchange="applySearchFilter('sort', this.value)" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs text-gray-700 focus:border-[#1b4d3e] focus:outline-none">
                <option value="latest" {{ ($sort ?? '') === 'latest' ? 'selected' : '' }}>Terbaru</option>
                <option value="price_asc" {{ ($sort ?? '') === 'price_asc' ? 'selected' : '' }}>Harga Terendah</option>
                <option value="price_desc" {{ ($sort ?? '') === 'price_desc' ? 'selected' : '' }}>Harga Tertinggi</option>
                <option value="stock_desc" {{ ($sort ?? '') === 'stock_desc' ? 'selected' : '' }}>Stok Terbanyak</option>
            </select>

            @if($search !== '' || !empty($selectedHub) || !empty($selectedCategory))
                <a href="{{ route('pembeli.pencarian-ikan') }}" class="ml-auto inline-flex items-center gap-1 text-xs text-red-600 hover:text-red-700 font-semibold">
                    <i class="bi bi-x-circle"></i> Reset Filter
                </a>
            @endif
        </div>

        <!-- Daftar Kartu Produk / Empty State -->
        @if ($products->isEmpty())
            <div data-testid="search-empty-state" class="rounded-xl border border-gray-200 bg-white px-6 py-12 text-center shadow-sm">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400 mb-3">
                    <i class="bi bi-search text-xl"></i>
                </div>
                <p class="text-lg font-bold text-gray-800">Produk tidak ditemukan</p>
                <p class="mt-1 text-sm text-gray-500">Maaf, ikan yang Anda cari belum tersedia saat ini.</p>
                <a href="{{ route('pembeli.pencarian-ikan') }}" class="mt-4 inline-flex rounded-lg bg-[#1b4d3e] px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 transition">
                    Tampilkan Semua Ikan
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <article data-testid="search-result-card" class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm flex flex-col justify-between transition hover:-translate-y-0.5 hover:shadow-md">
                        <a href="{{ route('pembeli.produk.detail', $product->id_product) }}" aria-label="Lihat detail {{ $product->name }}" class="relative block h-48 bg-gray-100 overflow-hidden">
                            @php
                                $imageUrl = $product->image
                                    ? (\Illuminate\Support\Str::startsWith($product->image, ['http://', 'https://']) ? $product->image : asset('storage/' . $product->image))
                                    : 'https://images.unsplash.com/photo-1753537358141-a72fbfea529c?auto=format&fit=crop&w=600&q=80';
                            @endphp
                            <img
                                src="{{ $imageUrl }}"
                                alt="{{ $product->name }}"
                                class="h-full w-full object-cover transition duration-300 hover:scale-105"
                                loading="lazy"
                                onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1753537358141-a72fbfea529c?auto=format&fit=crop&w=600&q=80';"
                            >
                            @if($product->hub_name)
                                <span class="absolute bottom-2 left-2 rounded bg-black/65 px-2 py-0.5 text-[11px] font-semibold text-white">
                                    <i class="bi bi-geo-alt-fill text-amber-300 mr-1"></i>{{ $product->hub_name }}
                                </span>
                            @endif
                        </a>
                        <div class="space-y-2 p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="truncate text-lg font-semibold text-[#1b4d3e]">
                                        <a href="{{ route('pembeli.produk.detail', $product->id_product) }}" class="hover:underline">{{ $product->name }}</a>
                                    </h2>
                                    @if ($product->category)
                                        <span class="rounded bg-teal-50 px-2 py-0.5 text-xs font-semibold text-teal-700">
                                            {{ $product->category->name }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-500">{{ $product->hub_name ?: 'Hub belum tersedia' }}</p>
                                <p class="line-clamp-2 text-sm text-gray-600 mt-1">{{ $product->description }}</p>
                            </div>

                            <div class="mt-4 pt-3 border-t border-gray-100">
                                <div class="flex items-center justify-between gap-3 mb-3">
                                    <p class="text-base font-bold text-[#1b4d3e]">
                                        Rp {{ number_format($product->price, 0, ',', '.') }}
                                        <span class="text-xs font-normal text-gray-500">/ kg</span>
                                    </p>
                                    <p class="text-sm text-gray-600">Stok: {{ number_format($product->available_stock ?? 0, 0, ',', '.') }} kg</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('pembeli.produk.detail', $product->id_product) }}" class="flex-1 text-center rounded-lg border border-[#1b4d3e] px-3 py-2 text-xs font-semibold text-[#1b4d3e] hover:bg-teal-50 transition">
                                        Lihat Detail
                                    </a>

                                    @auth
                                        <!-- Pengguna Terdaftar: Langsung Tambah ke Keranjang -->
                                        <form action="{{ route('cart.store') }}" method="POST" class="flex-1">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id_product }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" data-testid="btn-add-cart-auth" class="w-full rounded-lg bg-[#1b4d3e] px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-900 transition flex items-center justify-center gap-1">
                                                <i class="bi bi-cart-plus"></i> + Keranjang
                                            </button>
                                        </form>
                                    @else
                                        <!-- Pengguna Belum Login (Guest): Wajib Muncul Skema Modal Login -->
                                        <button
                                            type="button"
                                            data-testid="btn-add-cart-guest"
                                            onclick="triggerLoginRequired('{{ addslashes($product->name) }}')"
                                            class="flex-1 rounded-lg bg-[#1b4d3e] px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-900 transition flex items-center justify-center gap-1"
                                        >
                                            <i class="bi bi-cart-plus"></i> + Keranjang
                                        </button>
                                    @endauth
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        @if ($products->hasPages())
            <div class="mt-6">{{ $products->links() }}</div>
        @endif
    </section>

    <!-- Modal Skema: Harus Login Sebelum Menambahkan ke Keranjang -->
    <div id="login-required-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4 transition-opacity" role="dialog" aria-modal="true" aria-labelledby="modal-login-title">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl transition-all" data-testid="login-required-alert">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                <i class="bi bi-person-lock text-2xl"></i>
            </div>
            <div class="mt-4 text-center">
                <h3 id="modal-login-title" class="text-lg font-bold text-gray-800">Perlu Masuk Akun</h3>
                <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                    Silakan masuk (login) terlebih dahulu untuk menambahkan produk <strong id="modal-product-name" class="text-[#1b4d3e]">ikan</strong> ke dalam keranjang belanja Anda.
                </p>
            </div>
            <div class="mt-6 flex flex-col gap-2.5 sm:flex-row">
                <button type="button" onclick="closeLoginModal()" class="w-full sm:w-1/2 rounded-lg border border-gray-300 py-2.5 text-xs font-bold text-gray-700 transition hover:bg-gray-100">
                    Batal
                </button>
                <a href="{{ route('pembeli.profile.edit') }}" class="w-full sm:w-1/2 inline-flex items-center justify-center gap-2 rounded-lg bg-[#1b4d3e] py-2.5 text-xs font-bold text-white transition hover:bg-emerald-900">
                    <i class="bi bi-box-arrow-in-right"></i> Masuk Akun
                </a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function applySearchFilter(param, value) {
        const url = new URL(window.location.href);
        if (value) {
            url.searchParams.set(param, value);
        } else {
            url.searchParams.delete(param);
        }
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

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
