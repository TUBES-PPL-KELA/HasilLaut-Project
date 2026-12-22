<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="HasilLaut menyediakan ikan dan hasil laut segar langsung dari nelayan Indonesia.">
    <title>HasilLaut | Ikan Segar Langsung dari Nelayan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            color-scheme: light;
            --midnight-teal: #013137;
            --ocean-teal: #215e68;
            --dusty-turq: #297376;
            --soft-seafoam: #5c9396;
            --pale-ice: #c1d9de;
            --page: #f7f9fa;
            --muted: #64777b;
            --border: #e2e9ea;
        }

        * { box-sizing: border-box; }

        html { scroll-behavior: smooth; }

        body {
            margin: 0;
            background: var(--page);
            color: var(--midnight-teal);
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        a { color: inherit; text-decoration: none; }
        button { font: inherit; }

        .site-header {
            height: 68px;
            background: #fff;
            border-bottom: 1px solid var(--border);
        }

        .header-inner, .page-content, .footer-inner {
            width: min(1120px, calc(100% - 48px));
            margin: 0 auto;
        }

        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100%;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: -.04em;
        }

        .brand img { width: 42px; height: 38px; object-fit: contain; }

        .header-actions { display: flex; align-items: center; gap: 12px; }

        .icon-link, .buyer-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 36px;
            border: 1px solid var(--border);
            border-radius: 999px;
            background: #fff;
            color: var(--midnight-teal);
        }

        .icon-link { width: 36px; font-size: 14px; }
        .buyer-link { gap: 7px; padding: 0 14px; font-size: 12px; font-weight: 600; }
        .icon-link:hover, .buyer-link:hover { border-color: var(--soft-seafoam); background: #f4f9f9; }

        .page-content { padding: 22px 0 38px; }

        .hero {
            position: relative;
            display: flex;
            min-height: 340px;
            align-items: center;
            overflow: hidden;
            border-radius: 15px;
            background-color: var(--midnight-teal);
            background-image:
                linear-gradient(90deg, rgba(1, 32, 36, .86) 0%, rgba(1, 49, 55, .66) 52%, rgba(1, 49, 55, .24) 100%),
                url('https://images.unsplash.com/photo-1544551763-46a013bb70d5?auto=format&fit=crop&w=1800&q=85');
            background-position: center 48%;
            background-size: cover;
            color: #fff;
        }

        .hero-content { max-width: 610px; padding: 42px 52px; }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 15px;
            color: #d7eff0;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .eyebrow-dot { width: 7px; height: 7px; border-radius: 50%; background: #9bd5c3; }

        .hero h1 {
            max-width: 560px;
            margin: 0;
            font-size: clamp(30px, 4vw, 46px);
            font-weight: 800;
            letter-spacing: -.05em;
            line-height: 1.12;
        }

        .hero p {
            max-width: 510px;
            margin: 15px 0 0;
            color: rgba(255,255,255,.82);
            font-size: 13px;
            line-height: 1.8;
        }

        .hero-buttons { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }

        .button {
            display: inline-flex;
            min-height: 42px;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 0 18px;
            border: 1px solid transparent;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            transition: background .2s ease, border-color .2s ease, transform .2s ease, box-shadow .2s ease;
        }

        .button:hover { transform: translateY(-2px) scale(1.02); box-shadow: 0 7px 18px rgba(0, 0, 0, .2); }
        .button:focus-visible { outline: 3px solid #9bd5c3; outline-offset: 3px; }
        .button-primary { background: var(--ocean-teal); color: #fff; }
        .button-primary:hover { background: var(--dusty-turq); }
        .button-outline { border-color: rgba(255,255,255,.62); background: rgba(255,255,255,.08); color: #fff; }
        .button-outline:hover { background: rgba(255,255,255,.18); }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            align-items: start;
            gap: 16px;
            margin-top: 20px;
        }

        .stat-card {
            position: relative;
            align-self: start;
            min-height: 150px;
            padding: 20px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: #fff;
            transition: transform .32s cubic-bezier(.2,.8,.2,1), border-color .28s ease, box-shadow .32s cubic-bezier(.2,.8,.2,1), background-color .28s ease;
        }

        .stat-summary { display: block; cursor: pointer; list-style: none; }
        .stat-summary::-webkit-details-marker { display: none; }
        .stat-summary:focus-visible { outline: 3px solid var(--pale-ice); outline-offset: 5px; border-radius: 5px; }
        .stat-hint { display: inline-flex; align-items: center; gap: 5px; margin-top: 11px; color: var(--ocean-teal); font-size: 10px; font-weight: 700; }
        .stat-hint i { transition: transform .28s cubic-bezier(.2,.8,.2,1); }
        .stat-card[open] .stat-hint i { transform: rotate(180deg); }

        .stat-card[open], .stat-card:focus-within {
            transform: translateY(-4px);
            border-color: var(--ocean-teal);
            box-shadow: 0 12px 26px rgba(1, 49, 55, .10);
        }

        @media (hover: hover) and (pointer: fine) {
            .stat-card:hover {
                transform: translateY(-6px);
                border-color: var(--ocean-teal);
                box-shadow: 0 12px 26px rgba(1, 49, 55, .10);
            }

            .stat-card:hover .stat-icon {
                transform: scale(1.08);
                background: var(--ocean-teal);
                color: #fff;
            }

            .stat-card:hover .stat-description { color: var(--ocean-teal); }

            .stat-card:hover .stat-hint i { transform: rotate(180deg); }
        }

        .stat-icon { transition: transform .32s cubic-bezier(.2,.8,.2,1), background .28s ease, color .28s ease; }

        .stat-details {
            display: grid;
            grid-template-rows: 0fr;
            margin-top: 0;
            padding-top: 0;
            border-top: 1px solid transparent;
            opacity: 0;
            visibility: hidden;
            transition: grid-template-rows .38s cubic-bezier(.2,.8,.2,1), opacity .24s ease, margin-top .32s ease, padding-top .32s ease, border-color .24s ease, visibility 0s linear .38s;
        }

        .stat-details-inner { min-height: 0; overflow: hidden; }

        .stat-card.is-expanded > .stat-details {
            grid-template-rows: 1fr;
            margin-top: 14px;
            padding-top: 13px;
            border-top-color: var(--border);
            opacity: 1;
            visibility: visible;
            transition-delay: 0s;
        }

        @media (hover: hover) and (pointer: fine) {
            .stat-card:hover .stat-number { color: var(--ocean-teal); }
        }

        .stat-card .stat-details-title { display: flex; align-items: center; gap: 7px; margin-bottom: 9px; font-size: 10px; }
        .stat-details-title i { color: var(--ocean-teal); }
        .stat-detail-list { display: grid; gap: 8px; margin: 0; padding: 0; list-style: none; }
        .stat-detail-item { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; font-size: 10px; line-height: 1.5; }
        .stat-detail-name { font-weight: 600; }
        .stat-detail-meta { display: block; color: var(--muted); font-size: 9px; }
        .stat-detail-value { flex: 0 0 auto; color: var(--ocean-teal); font-weight: 700; }
        .stat-pills { display: flex; flex-wrap: wrap; gap: 6px; }
        .stat-pill { padding: 6px 8px; border: 1px solid #dce9e9; border-radius: 999px; background: #f4f8f8; color: var(--midnight-teal); font-size: 9px; line-height: 1.2; }
        .stat-card .stat-note { margin: 9px 0 0; color: var(--muted); font-size: 9px; line-height: 1.5; }
        .stat-product-link { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 7px 0; border-bottom: 1px solid #edf1f1; font-size: 10px; transition: color .2s ease, padding-left .2s ease; }
        .stat-product-link:last-child { border-bottom: 0; }
        .stat-product-link:hover { padding-left: 4px; color: var(--ocean-teal); }
        .stat-product-link i, .stat-catalog-link i { transition: transform .2s ease; }
        .stat-product-link:hover i, .stat-catalog-link:hover i { transform: translateX(3px); }
        .stat-catalog-link { display: inline-flex; align-items: center; gap: 5px; margin-top: 11px; color: var(--ocean-teal); font-size: 10px; font-weight: 700; transition: color .2s ease; }
        .stat-catalog-link:hover { color: var(--midnight-teal); }

        @media (hover: none) {
            .stat-card:active {
                transform: scale(.985);
                border-color: var(--soft-seafoam);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .stat-card, .stat-icon, .stat-hint i, .stat-details, .stat-product-link, .stat-product-link i, .stat-catalog-link, .stat-catalog-link i { transition: none; }
        }

        .stat-icon {
            display: grid;
            width: 34px;
            height: 34px;
            place-items: center;
            border-radius: 9px;
            background: #eaf2f3;
            color: var(--ocean-teal);
            font-size: 15px;
        }

        .stat-card .stat-number { display: block; margin: 10px 0 2px; font-size: 25px; letter-spacing: -.04em; }
        .stat-card strong { display: block; font-size: 11px; }
        .stat-card .stat-description { display: block; margin: 7px 0 0; color: var(--muted); font-size: 10px; line-height: 1.6; }

        .products-section { padding-top: 31px; }

        .section-heading { display: flex; align-items: end; justify-content: space-between; gap: 16px; margin-bottom: 14px; }
        .section-heading h2 { margin: 0; font-size: 21px; letter-spacing: -.04em; }
        .section-heading p { margin: 5px 0 0; color: var(--muted); font-size: 11px; }
        .text-link { color: var(--ocean-teal); font-size: 11px; font-weight: 700; }
        .text-link:hover { color: var(--midnight-teal); }

        .product-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .product-grid [data-testid="top-trend-empty-state"] { grid-column: 1 / -1; }

        .product-card {
            overflow: hidden;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: #fff;
            transition: transform .2s, box-shadow .2s;
        }

        .product-card:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(1,49,55,.09); }
        .product-image { position: relative; height: 168px; overflow: hidden; background: #e8eeee; }
        .product-image img { width: 100%; height: 100%; object-fit: cover; }

        .product-tag {
            position: absolute;
            top: 11px;
            left: 11px;
            padding: 6px 9px;
            border-radius: 999px;
            background: rgba(1,49,55,.9);
            color: #fff;
            font-size: 9px;
            font-weight: 700;
        }

        .product-body { padding: 14px; }
        .product-body h3 { margin: 0; font-size: 13px; }
        .product-origin { display: flex; align-items: center; gap: 5px; margin-top: 6px; color: var(--muted); font-size: 10px; }
        .product-price { margin: 9px 0 13px; color: var(--ocean-teal); font-size: 14px; font-weight: 800; }
        .product-bottom { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .seller { color: var(--muted); font-size: 9px; }

        .buy-link {
            display: inline-flex;
            min-height: 34px;
            align-items: center;
            gap: 7px;
            padding: 0 12px;
            border-radius: 7px;
            background: var(--midnight-teal);
            color: #fff;
            font-size: 10px;
            font-weight: 700;
        }

        .buy-link:hover { background: var(--ocean-teal); }

        .site-footer { border-top: 1px solid var(--border); background: #fff; }
        .footer-inner { padding: 27px 0 15px; }
        .footer-columns { display: grid; grid-template-columns: 1.5fr repeat(3, 1fr); gap: 35px; }
        .footer-brand p { max-width: 260px; margin: 12px 0 0; color: var(--muted); font-size: 10px; line-height: 1.7; }
        .footer-column h2 { margin: 2px 0 12px; font-size: 10px; }
        .footer-column a { display: block; width: fit-content; margin: 0 0 9px; color: var(--muted); font-size: 10px; }
        .footer-column a:hover { color: var(--ocean-teal); }
        .footer-bottom { display: flex; justify-content: space-between; gap: 16px; margin-top: 20px; padding-top: 13px; border-top: 1px solid #edf0f1; color: var(--muted); font-size: 9px; }

        @media (max-width: 720px) {
            .header-inner, .page-content, .footer-inner { width: min(100% - 32px, 560px); }
            .hero { min-height: 320px; background-position: center; }
            .hero-content { padding: 32px 26px; }
            .stats { gap: 10px; }
            .stat-card { min-height: 140px; padding: 14px; }
            .stat-card .stat-number { font-size: 21px; }
            .product-grid { gap: 10px; }
            .product-image { height: 135px; }
            .product-body { padding: 11px; }
            .buy-link { padding: 0 9px; }
            .footer-columns { grid-template-columns: repeat(2, 1fr); gap: 24px; }
        }

        @media (max-width: 500px) {
            .site-header { height: 60px; }
            .brand { gap: 8px; font-size: 13px; }
            .brand img { width: 35px; height: 32px; }
            .header-actions { gap: 5px; }
            .header-actions .icon-link:nth-child(2) { display: none; }
            .buyer-link { height: 32px; padding: 0 8px; font-size: 11px; gap: 4px; }
            .header-inner { width: calc(100% - 16px); }
            .page-content { padding-top: 15px; }
            .hero { min-height: 330px; border-radius: 12px; }
            .hero-content { padding: 27px 20px; }
            .hero h1 { font-size: 32px; }
            .hero p { font-size: 12px; }
            .stats { grid-template-columns: 1fr; }
            .stat-card { min-height: 0; }
            .stat-card .stat-number { margin-top: 7px; }
            .product-grid { grid-template-columns: 1fr; gap: 13px; }
            .product-image { height: 190px; }
            .product-body { padding: 14px; }
            .section-heading { align-items: start; }
            .section-heading h2 { font-size: 18px; }
            .footer-bottom { flex-direction: column; }
        }
    </style>
    @include('partials.pwa-head')
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="{{ url('/') }}" aria-label="HasilLaut, kembali ke beranda">
                <img src="{{ asset('images/hasillaut-logo.png') }}" alt="">
                <span>HASILLAUT</span>
            </a>
            <nav class="header-actions" aria-label="Navigasi utama">
                <a class="buyer-link" href="{{ route('pembeli.katalog') }}"><i class="bi bi-search"></i> Cari Produk</a>
                <a class="buyer-link" href="{{ route('ulasan.index') }}" title="Lihat Ulasan & Penilaian Produk"><i class="bi bi-star-fill" style="color: #f59e0b;"></i> Ulasan</a>
                <a class="icon-link" href="{{ route('pembeli.cart') }}" aria-label="Keranjang Belanja"><i class="bi bi-cart3"></i></a>

                @guest
                    <a class="buyer-link" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right"></i> Masuk</a>
                    <a class="buyer-link" href="{{ route('register') }}" style="background: var(--midnight-teal); color: #fff; border-color: var(--midnight-teal);"><i class="bi bi-person-plus"></i> Daftar</a>
                    <a class="buyer-link" href="{{ route('login') }}"><i class="bi bi-person"></i> Area Pembeli</a>
                @endguest

                @auth
                    @if(Auth::user()->role === 'pembeli')
                        <a class="icon-link" href="{{ route('pembeli.profile.edit') }}" aria-label="Pengaturan Profil & Alamat"><i class="bi bi-gear"></i></a>
                        <a class="buyer-link" href="{{ route('pembeli.profile.edit') }}"><i class="bi bi-person-check"></i> {{ Auth::user()->name }}</a>
                    @elseif(Auth::user()->role === 'admin')
                        <a class="buyer-link" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard Admin</a>
                    @elseif(Auth::user()->role === 'kurir')
                        <a class="buyer-link" href="{{ route('kurir.tugas') }}"><i class="bi bi-truck"></i> Tugas Kurir</a>
                    @endif

                    <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                        @csrf
                        <button type="submit" class="buyer-link" style="cursor:pointer; color:#b91c1c; border-color:#fecaca;">
                            <i class="bi bi-box-arrow-right"></i> Keluar
                        </button>
                    </form>
                @endauth
            </nav>
        </div>
    </header>

    <main class="page-content">
        <aside class="mb-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-amber-950" role="alert" data-testid="pangandaran-service-alert">
            <i class="bi bi-exclamation-triangle-fill mt-0.5" aria-hidden="true"></i>
            <p class="m-0 text-xs leading-5"><strong>Informasi wilayah layanan:</strong> Saat ini layanan HasilLaut tersedia untuk wilayah Pangandaran.</p>
        </aside>

        <section class="hero" aria-labelledby="hero-title">
            <div class="hero-content">
                <span class="eyebrow"><span class="eyebrow-dot"></span> Hasil laut segar pilihan</span>
                <h1 id="hero-title">Ikan Segar Langsung dari Nelayan, Pesisir ke Dapur Anda</h1>
                <p>Dapatkan produk laut berkualitas tanpa perantara. Setiap pembelian Anda membantu mewujudkan kesejahteraan dan harga yang adil bagi nelayan tradisional Indonesia.</p>
                <div class="hero-buttons">
                    <a class="button button-primary" href="#produk-unggulan" data-testid="landing-primary-cta">Beli Ikan Segar <i class="bi bi-arrow-right"></i></a>
                    <a class="button button-outline" href="#produk-unggulan" data-testid="landing-catalog-cta">Jelajahi Katalog</a>
                </div>
            </div>
        </section>

        <section id="tentang" class="stats" aria-label="Hasil dan layanan HasilLaut">
            <details class="stat-card">
                <summary class="stat-summary">
                    <span class="stat-icon"><i class="bi bi-basket2-fill" aria-hidden="true"></i></span>
                    <span class="stat-number" role="heading" aria-level="2">{{ ($stats['total_stok_kg'] ?? 0) > 0 ? number_format($stats['total_stok_kg'], 0, ',', '.') . ' kg' : '0 kg' }}</span>
                    <strong>Total Stok Tangkapan Aktif</strong>
                    <span class="stat-description">Ikan segar yang siap didistribusikan langsung dari HasilLaut Hub pesisir ke konsumen.</span>
                    <span class="stat-hint">Lihat rincian stok <i class="bi bi-chevron-down" aria-hidden="true"></i></span>
                </summary>
                <div class="stat-details">
                    <div class="stat-details-inner">
                        <strong class="stat-details-title"><i class="bi bi-box-seam" aria-hidden="true"></i> Contoh stok aktif di inventaris</strong>
                        @if($produkStokAktif->isNotEmpty())
                            <ul class="stat-detail-list">
                                @foreach($produkStokAktif as $product)
                                    <li class="stat-detail-item">
                                        <span><span class="stat-detail-name">{{ $product->name }}</span><span class="stat-detail-meta">{{ $product->hub_name ?: 'Hub belum dicantumkan' }}</span></span>
                                        <span class="stat-detail-value">{{ number_format((float) $product->available_stock, 0, ',', '.') }} kg</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="stat-note">Belum ada produk dengan batch stok aktif.</p>
                        @endif
                        <p class="stat-note">Rincian ini terhubung ke inventaris batch; angka utama menjumlahkan semua batch yang stoknya masih tersedia.</p>
                    </div>
                </div>
            </details>
            <details class="stat-card">
                <summary class="stat-summary">
                    <span class="stat-icon"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                    <span class="stat-number" role="heading" aria-level="2">{{ ($stats['total_nelayan'] ?? 0) > 0 ? number_format($stats['total_nelayan'], 0, ',', '.') : '0' }}</span>
                    <strong>Mitra Terhubung</strong>
                    <span class="stat-description">Akun nelayan yang terdaftar sebagai mitra di sistem HasilLaut.</span>
                    <span class="stat-hint">Lihat mitra <i class="bi bi-chevron-down" aria-hidden="true"></i></span>
                </summary>
                <div class="stat-details">
                    <div class="stat-details-inner">
                        <strong class="stat-details-title"><i class="bi bi-person-check" aria-hidden="true"></i> Akun dengan peran nelayan</strong>
                        @if($nelayanMitra->isNotEmpty())
                            <div class="stat-pills">
                                @foreach($nelayanMitra as $mitra)
                                    <span class="stat-pill">{{ $mitra->name }}</span>
                                @endforeach
                                @if(($stats['total_nelayan'] ?? 0) > $nelayanMitra->count())
                                    <span class="stat-pill">+{{ $stats['total_nelayan'] - $nelayanMitra->count() }} lainnya</span>
                                @endif
                            </div>
                        @else
                            <p class="stat-note">Belum ada akun dengan peran nelayan yang terdaftar.</p>
                        @endif
                        <p class="stat-note">Daftar ini memakai akun pengguna berperan nelayan. Proyek belum memiliki tabel organisasi atau paguyuban mitra.</p>
                    </div>
                </div>
            </details>
            <details class="stat-card">
                <summary class="stat-summary">
                    <span class="stat-icon"><i class="bi bi-shield-fill-check" aria-hidden="true"></i></span>
                    <span class="stat-number" role="heading" aria-level="2">{{ ($stats['total_produk'] ?? 0) > 0 ? number_format($stats['total_produk'], 0, ',', '.') : '0' }}</span>
                    <strong>Varian Produk Laut</strong>
                    <span class="stat-description">Pilihan tangkapan ikan dan komoditas laut berkualitas standar cold chain.</span>
                    <span class="stat-hint">Jelajahi produk <i class="bi bi-chevron-down" aria-hidden="true"></i></span>
                </summary>
                <div class="stat-details">
                    <div class="stat-details-inner">
                        <strong class="stat-details-title"><i class="bi bi-fish" aria-hidden="true"></i> Pilihan yang memiliki stok aktif</strong>
                        @forelse($produkStokAktif as $product)
                            <a class="stat-product-link" href="{{ auth()->check() ? route('pembeli.produk.detail', $product->id_product) : route('login') }}">
                                <span>{{ $product->name }}</span><i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                            </a>
                        @empty
                            <p class="stat-note">Belum ada varian dengan stok aktif untuk ditampilkan.</p>
                        @endforelse
                        <a class="stat-catalog-link" href="{{ auth()->check() ? route('pembeli.katalog') : route('login') }}">Lihat katalog <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </div>
                </div>
            </details>
        </section>

        <section id="produk-unggulan" class="products-section" aria-labelledby="products-title">
            <div class="section-heading">
                <div>
                    <h2 id="products-title">Produk Unggulan Hari Ini</h2>
                    <p>Tangkapan segar terbaik yang masuk melalui HasilLaut Hub pesisir.</p>
                </div>
                <a class="text-link" href="{{ auth()->check() ? route('pembeli.katalog') : route('login') }}">Lihat semua <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="product-grid" data-testid="top-trend-products">
                @forelse($topTrendProducts as $product)
                    <article class="product-card" data-testid="top-trend-product">
                        <div class="product-image">
                            @php
                                $imageUrl = $product->image
                                    ? (\Illuminate\Support\Str::startsWith($product->image, ['http://', 'https://']) ? $product->image : asset('storage/' . $product->image))
                                    : 'https://images.unsplash.com/photo-1753537358141-a72fbfea529c?auto=format&fit=crop&w=900&q=85';
                            @endphp
                            <img src="{{ $imageUrl }}" alt="{{ $product->name }}" loading="lazy" onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1753537358141-a72fbfea529c?auto=format&fit=crop&w=900&q=85';">
                            <span class="product-tag">Top Tren</span>
                        </div>
                        <div class="product-body">
                            <h3>{{ $product->name }}</h3>
                            <span class="product-origin"><i class="bi bi-geo-alt-fill"></i> {{ $product->hub_name ?: 'Hub Pangandaran' }}</span>
                            <p class="product-price">Rp {{ number_format($product->price, 0, ',', '.') }} / kg</p>
                            <div class="product-bottom">
                                <span class="seller">Stok: {{ number_format($product->available_stock, 0, ',', '.') }} kg</span>
                                <a class="buy-link" href="{{ auth()->check() ? route('pembeli.produk.detail', $product->id_product) : route('login') }}">Beli Sekarang</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="col-span-full rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-600" data-testid="top-trend-empty-state">
                        Saat ini stok produk Top Tren sedang kosong. Silakan cek katalog kembali nanti.
                    </p>
                @endforelse
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <div class="footer-columns">
                <div class="footer-brand">
                    <a class="brand" href="{{ url('/') }}">
                        <img src="{{ asset('images/hasillaut-logo.png') }}" alt="">
                        <span>HASILLAUT</span>
                    </a>
                    <p>Platform B2C penyedia hasil laut segar langsung dari nelayan pesisir Indonesia dengan jaminan kualitas rantai dingin hingga ke tangan Anda.</p>
                </div>
                <nav class="footer-column" aria-label="Navigasi footer">
                    <h2>Navigasi</h2>
                    <a href="#tentang">Tentang Kami</a>
                    <a href="#produk-unggulan">Katalog Ikan</a>
                    <a href="#produk-unggulan">Lokasi Hub</a>
                    <a href="#tentang">Kemitraan Nelayan</a>
                </nav>
                <nav class="footer-column" aria-label="Layanan">
                    <h2>Layanan</h2>
                    <a href="#produk-unggulan">Lacak Pengiriman</a>
                    <a href="#produk-unggulan">Metode Pembayaran &amp; COD</a>
                    <a href="#tentang">Garansi Kesegaran</a>
                    <a href="#tentang">Bantuan &amp; FAQ</a>
                </nav>
                <nav class="footer-column" aria-label="Informasi legal">
                    <h2>Legal</h2>
                    <a href="#tentang">Kebijakan Privasi</a>
                    <a href="#tentang">Syarat &amp; Ketentuan</a>
                    <a href="mailto:info@hasillaut.id">Kontak Kami</a>
                </nav>
            </div>
            <div class="footer-bottom">
                <span>&copy; {{ date('Y') }} HASILLAUT. Seluruh hak cipta dilindungi.</span>
                <span>info@hasillaut.id&nbsp;&nbsp; · &nbsp;&nbsp;+62 812-3456-7890</span>
            </div>
        </div>
    </footer>
    <script>
        const statHoverMedia = window.matchMedia('(hover: hover) and (pointer: fine)');

        document.querySelectorAll('.stat-card').forEach((card) => {
            card.addEventListener('pointerenter', () => {
                if (statHoverMedia.matches && !card.classList.contains('is-dismissed')) {
                    card.classList.add('is-expanded');
                }
            });

            card.addEventListener('pointerleave', () => {
                card.classList.remove('is-dismissed');
                if (!card.open) card.classList.remove('is-expanded');
            });

            card.addEventListener('toggle', () => {
                if (card.open) {
                    card.classList.remove('is-dismissed');
                    card.classList.add('is-expanded');
                } else {
                    const stillHovered = statHoverMedia.matches && card.matches(':hover');
                    card.classList.toggle('is-dismissed', stillHovered);
                    card.classList.remove('is-expanded');
                }
            });
        });
    </script>
</body>
</html>
