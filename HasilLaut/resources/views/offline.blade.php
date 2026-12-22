<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#013137">
    <title>Koneksi Terputus | HasilLaut</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #f7f9fa;
            color: #013137;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .card {
            width: 100%;
            max-width: 420px;
            padding: 32px 24px;
            border: 1px solid #e2e9ea;
            border-radius: 16px;
            background: #ffffff;
            text-align: center;
            box-shadow: 0 12px 28px rgba(1, 49, 55, 0.08);
        }
        .logo {
            width: 72px;
            height: 72px;
            border-radius: 16px;
            margin-bottom: 16px;
        }
        h1 {
            margin: 0 0 8px;
            font-size: 20px;
            font-weight: 800;
        }
        p {
            margin: 0 0 24px;
            color: #64777b;
            font-size: 14px;
            line-height: 1.6;
        }
        button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 44px;
            border: 0;
            border-radius: 10px;
            background: #013137;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }
        button:hover { background: #215e68; }
    </style>
</head>
<body>
    <main class="card">
        <img class="logo" src="/icons/icon-192x192.png" alt="Logo HasilLaut">
        <h1>Anda Sedang Offline</h1>
        <p>Koneksi internet terputus. Periksa jaringan seluler atau Wi-Fi Anda untuk kembali mengakses katalog dan pengiriman HasilLaut.</p>
        <button type="button" onclick="window.location.reload()">Coba Muat Ulang</button>
    </main>
</body>
</html>