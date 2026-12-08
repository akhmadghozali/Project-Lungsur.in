<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="15">
    <title>Sedang Maintenance - Lungsur.in</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f8fafc;
            color: #0f172a;
        }
        .card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 32px 24px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 900;
            font-size: 20px;
            color: #0f172a;
            margin-bottom: 20px;
            letter-spacing: -0.02em;
        }
        .brand span { color: #2563eb; }
        .icon-wrap {
            width: 56px;
            height: 56px;
            margin: 0 auto 18px;
            border-radius: 16px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            background: #fef3c7;
            border: 1px solid #fde68a;
            color: #92400e;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 12px;
        }
        h1 {
            margin: 0 0 10px;
            font-size: 22px;
            font-weight: 900;
            line-height: 1.25;
            color: #0f172a;
        }
        p {
            margin: 0 0 22px;
            font-size: 14px;
            line-height: 1.6;
            color: #475569;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 22px;
            border-radius: 12px;
            background: #2563eb;
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            border: 0;
            cursor: pointer;
        }
        .btn:hover { background: #1d4ed8; }
        .note {
            margin-top: 16px;
            margin-bottom: 0;
            font-size: 12px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <main class="card" role="main">
        <div class="brand">Lungsur<span>.in</span></div>

        <div class="icon-wrap" aria-hidden="true">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
            </svg>
        </div>

        <div class="badge">Pembaruan Sistem</div>
        <h1>Sedang Dalam Maintenance</h1>
        <p>
            Lungsur.in sedang melakukan pembaruan sistem dan sinkronisasi layanan.
            Proses ini biasanya berlangsung 1&ndash;2 menit. Mohon tunggu sebentar.
        </p>

        <button type="button" class="btn" onclick="window.location.reload()">
            Coba Muat Ulang
        </button>

        <p class="note">Halaman ini akan dimuat ulang secara otomatis setiap 15 detik.</p>
    </main>
</body>
</html>
