<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#17243d">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Stockify POS">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title', 'Stockify POS')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --navy: #17243d;
            --blue: #3478f6;
            --bg: #f4f7fc;
        }

        body {
            margin: 0;
            background: var(--bg);
            font-family: 'Segoe UI', sans-serif;
            color: #1c2940;
        }

        .sidebar {
            width: 245px;
            min-height: 100vh;
            background: var(--navy);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            padding: 24px 15px;
            z-index: 1020;
        }

        .brand {
            font-size: 22px;
            font-weight: 700;
            padding: 5px 12px 25px;
        }

        .brand i {
            color: #4c91ff;
            margin-right: 8px;
        }

        .nav-link-custom {
            display: block;
            color: #d3dcec;
            padding: 12px 15px;
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 6px;
            transition: .2s;
        }

        .nav-link-custom:hover,
        .nav-link-custom.active {
            background: var(--blue);
            color: white;
        }

        .main-content {
            margin-left: 245px;
            min-height: 100vh;
        }

        .topbar {
            background: white;
            padding: 15px 28px;
            border-bottom: 1px solid #e8edf5;
            position: sticky;
            top: 0;
            z-index: 1010;
        }

        .page-content {
            padding: 26px;
        }

        .stat-card, .content-card {
            border: none;
            border-radius: 18px;
            background: white;
            box-shadow: 0 4px 18px rgba(32, 55, 90, .05);
        }

        .stat-card {
            padding: 22px;
            height: 100%;
        }

        .content-card {
            padding: 20px;
        }

        .btn-primary {
            background: var(--blue);
            border-color: var(--blue);
            border-radius: 10px;
        }

        .table thead th {
            background: #f3f6fb;
            color: #526078;
            border: none;
            padding: 13px;
        }

        .table tbody td {
            padding: 12px;
            vertical-align: middle;
        }

        .form-control, .form-select {
            border-radius: 10px;
            padding: 10px 13px;
        }

        .badge-stock-low {
            background: #ffe3e8;
            color: #d63352;
        }

        .badge-stock-safe {
            background: #dcf7e9;
            color: #16864c;
        }

        /* Mobile Bottom Navigation Bar (hanya muncul di layar HP <= 768px) */
        .mobile-nav {
            display: none;
        }

        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }

            .main-content {
                margin-left: 0;
                padding-bottom: 84px;
            }

            .page-content {
                padding: 14px;
            }

            .topbar {
                padding: 12px 14px;
            }

            .mobile-nav {
                display: flex;
                justify-content: space-around;
                align-items: center;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 68px;
                background: #ffffff;
                border-top: 1px solid #e2e8f0;
                box-shadow: 0 -4px 16px rgba(23, 36, 61, 0.08);
                z-index: 1030;
                padding-bottom: env(safe-area-inset-bottom);
            }

            .mobile-nav a {
                text-decoration: none;
                color: #64748b;
                font-size: 11px;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 2px;
                font-weight: 600;
            }

            .mobile-nav a i {
                font-size: 20px;
            }

            .mobile-nav a.active {
                color: var(--blue);
            }

            .mobile-nav .mobile-fab {
                width: 52px;
                height: 52px;
                border-radius: 50%;
                background: var(--blue);
                color: #fff !important;
                display: flex;
                align-items: center;
                justify-content: center;
                margin-top: -24px;
                box-shadow: 0 6px 16px rgba(52, 120, 246, 0.4);
            }

            .mobile-nav .mobile-fab i {
                font-size: 23px;
            }
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="brand">
            <i class="bi bi-box-seam"></i>
            <span>Stockify POS</span>
        </div>

        <a href="{{ route('dashboard') }}"
           class="nav-link-custom {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-house me-2"></i>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('pos.index') }}"
           class="nav-link-custom {{ request()->routeIs('pos.*') ? 'active' : '' }}">
            <i class="bi bi-cart-check me-2"></i>
            <span>Kasir POS</span>
        </a>

        <a href="{{ route('items.index') }}"
           class="nav-link-custom {{ request()->routeIs('items.*') ? 'active' : '' }}">
            <i class="bi bi-box me-2"></i>
            <span>Data Barang</span>
        </a>

        @if(auth()->user()->role === 'admin')
            <a href="{{ route('categories.index') }}"
                class="nav-link-custom {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="bi bi-tags me-2"></i>
                <span>Kategori</span>
            </a>
        @endif

        <hr class="border-secondary">

        <a href="{{ route('transactions.create', ['type' => 'masuk']) }}" class="nav-link-custom">
            <i class="bi bi-box-arrow-in-down me-2"></i>
            <span>Barang Masuk</span>
        </a>

        <a href="{{ route('transactions.create', ['type' => 'keluar']) }}" class="nav-link-custom">
            <i class="bi bi-box-arrow-up me-2"></i>
            <span>Barang Keluar</span>
        </a>

        @if(auth()->user()->role === 'admin')
            <a href="{{ route('transactions.create', ['type' => 'opname']) }}" class="nav-link-custom">
                <i class="bi bi-clipboard-check me-2"></i>
                <span>Stock Opname</span>
            </a>
        @endif

        <a href="{{ route('transactions.index') }}"
            class="nav-link-custom {{ request()->routeIs('transactions.index') ? 'active' : '' }}">
            <i class="bi bi-clock-history me-2"></i>
            <span>Riwayat Transaksi</span>
        </a>
    </aside>

    <div class="main-content">
        <header class="topbar d-flex justify-content-between align-items-center gap-2">
            <div class="fw-bold text-dark d-flex align-items-center gap-2">
                <i class="bi bi-box-seam text-primary d-md-none fs-5"></i>
                <span class="d-none d-sm-inline text-secondary fw-normal">Sistem Inventori & Kasir POS</span>
                <span class="d-sm-none">Stockify POS</span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button type="button" id="btnInstallPwa" class="btn btn-sm btn-primary d-none">
                    <i class="bi bi-download me-1"></i> Install App
                </button>

                <div class="fw-semibold small d-none d-sm-block">
                    <i class="bi bi-person-circle me-1 text-primary"></i>
                    {{ auth()->user()->name }}
                    <span class="badge bg-primary-subtle text-primary text-uppercase ms-1">
                        {{ auth()->user()->role }}
                    </span>
                </div>

                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Keluar">
                        <i class="bi bi-box-arrow-right"></i>
                        <span class="d-none d-sm-inline ms-1">Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="page-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show">
                    {{ session('success') }}
                    <button class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Bottom Navigation Bar Khusus Mobile -->
    <nav class="mobile-nav">
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-house"></i>
            <span>Home</span>
        </a>
        <a href="{{ route('pos.index') }}" class="{{ request()->routeIs('pos.*') ? 'active' : '' }}">
            <i class="bi bi-cart-check"></i>
            <span>Kasir</span>
        </a>
        @if(auth()->user()->role === 'admin')
            <a href="{{ route('items.create') }}" class="mobile-fab" title="Foto Barang AI">
                <i class="bi bi-camera"></i>
            </a>
        @else
            <a href="{{ route('pos.index') }}" class="mobile-fab" title="Scan Kasir">
                <i class="bi bi-qr-code-scan"></i>
            </a>
        @endif
        <a href="{{ route('items.index') }}" class="{{ request()->routeIs('items.*') ? 'active' : '' }}">
            <i class="bi bi-box"></i>
            <span>Barang</span>
        </a>
        <a href="{{ route('transactions.index') }}" class="{{ request()->routeIs('transactions.*') ? 'active' : '' }}">
            <i class="bi bi-clock-history"></i>
            <span>Riwayat</span>
        </a>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }

        let deferredPrompt = null;
        const installBtn = document.getElementById('btnInstallPwa');
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            installBtn.classList.remove('d-none');
        });

        installBtn.addEventListener('click', async () => {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
            installBtn.classList.add('d-none');
        });
    </script>
    @stack('scripts')
</body>
</html>