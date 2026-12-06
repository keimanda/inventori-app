<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Stockify POS">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title', 'Stockify POS')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --brand: #1a56db;
            --brand-hover: #1546b5;
            --brand-soft: #eff6ff;
            --ink: #0f172a;
            --muted: #64748b;
            --border: #e6ecf5;
            --surface: #ffffff;
            --bg: #f6f8fb;
            --success: #059669;
            --success-soft: #ecfdf5;
            --danger: #dc2626;
            --danger-soft: #fef2f2;
            --warning: #d97706;
            --warning-soft: #fffbeb;
            --sidebar-w: 248px;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--bg);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            color: var(--ink);
            font-size: 14px;
            -webkit-font-smoothing: antialiased;
        }

        .num-tabular {
            font-variant-numeric: tabular-nums;
        }

        /* ===== Modern Light SaaS Sidebar (Moka / Jubelio Style) ===== */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--surface);
            border-right: 1px solid var(--border);
            position: fixed;
            inset: 0 auto 0 0;
            display: flex;
            flex-direction: column;
            z-index: 1020;
            overflow-y: auto;
            padding: 16px 12px 20px;
        }

        .brand-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 10px 18px;
            margin-bottom: 6px;
            border-bottom: 1px solid #f1f5f9;
            text-decoration: none;
            color: var(--ink);
        }

        .brand-logo {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, #1a56db 0%, #3b82f6 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            box-shadow: 0 4px 12px rgba(26, 86, 219, 0.25);
            flex-shrink: 0;
        }

        .brand-title {
            font-size: 16px;
            font-weight: 800;
            letter-spacing: -0.02em;
            line-height: 1.1;
        }

        .brand-sub {
            font-size: 11px;
            color: var(--muted);
            font-weight: 500;
        }

        .nav-section-label {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #94a3b8;
            padding: 12px 12px 6px;
        }

        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #475569;
            padding: 9px 12px;
            text-decoration: none;
            border-radius: 10px;
            margin-bottom: 2px;
            font-weight: 600;
            font-size: 13.5px;
            transition: background .15s ease, color .15s ease;
            position: relative;
        }

        .nav-link-custom i {
            font-size: 16px;
            color: #64748b;
            transition: color .15s ease;
        }

        .nav-link-custom:hover {
            background: #f1f5f9;
            color: var(--ink);
        }

        .nav-link-custom:hover i {
            color: var(--ink);
        }

        .nav-link-custom.active {
            background: var(--brand-soft);
            color: var(--brand);
        }

        .nav-link-custom.active i {
            color: var(--brand);
        }

        .nav-link-custom.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 8px;
            bottom: 8px;
            width: 3px;
            border-radius: 0 4px 4px 0;
            background: var(--brand);
        }

        .sidebar-footer {
            margin-top: auto;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
        }

        /* ===== Main Shell & Topbar ===== */
        .main-content {
            margin-left: var(--sidebar-w);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            padding: 10px 24px;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 1010;
            min-height: 58px;
        }

        .user-chip {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 4px 10px 4px 4px;
            border-radius: 999px;
            background: #f8fafc;
            border: 1px solid var(--border);
        }

        .user-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1a56db, #4f46e5);
            color: #fff;
            font-weight: 700;
            font-size: 11.5px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .page-content {
            padding: 22px 24px 32px;
            flex: 1;
        }

        /* ===== Modern Crisp Cards & Surface Components ===== */
        .stat-card, .content-card {
            border: 1px solid var(--border);
            border-radius: 14px;
            background: var(--surface);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }

        .stat-card {
            padding: 18px;
            height: 100%;
            transition: border-color .15s ease, transform .15s ease;
        }

        .stat-card:hover {
            border-color: #cbd5e1;
        }

        .content-card {
            padding: 18px 20px;
        }

        .kpi-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            flex-shrink: 0;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .page-title {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--ink);
            margin: 0;
        }

        /* ===== Buttons & Forms ===== */
        .btn {
            border-radius: 10px;
            font-weight: 600;
            font-size: 13.5px;
            padding: 8px 14px;
            transition: all .15s ease;
        }

        .btn-sm {
            padding: 6px 11px;
            font-size: 12.5px;
            border-radius: 8px;
        }

        .btn-primary {
            background: var(--brand);
            border-color: var(--brand);
        }

        .btn-primary:hover, .btn-primary:focus {
            background: var(--brand-hover);
            border-color: var(--brand-hover);
        }

        .btn-soft {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid transparent;
        }

        .btn-soft:hover {
            background: #e2e8f0;
            color: var(--ink);
        }

        .form-control, .form-select {
            border-radius: 10px;
            border-color: #dce3ee;
            font-size: 13.5px;
            color: var(--ink);
        }

        .form-control {
            padding: 9px 12px;
        }

        .form-select {
            padding: 9px 2.25rem 9px 12px;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
        }

        .form-control-sm {
            padding: 6px 10px;
            font-size: 12.8px;
            border-radius: 8px;
        }

        .form-select-sm {
            padding: 6px 2rem 6px 10px;
            font-size: 12.8px;
            border-radius: 8px;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--brand);
            box-shadow: 0 0 0 3px rgba(26, 86, 219, 0.12);
        }

        .form-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 5px;
        }

        /* ===== Tables ===== */
        .table {
            --bs-table-hover-bg: #f8fafc;
            margin-bottom: 0;
        }

        .table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-top: none;
            border-bottom: 1px solid var(--border);
            padding: 11px 12px;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 11px 12px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13.5px;
        }

        .badge-stock-low {
            background: var(--danger-soft);
            color: var(--danger);
            font-weight: 700;
        }

        .badge-stock-safe {
            background: var(--success-soft);
            color: var(--success);
            font-weight: 700;
        }

        .pill-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 13px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 600;
            border: 1px solid var(--border);
            background: #fff;
            color: #475569;
            cursor: pointer;
            white-space: nowrap;
            transition: all .15s ease;
        }

        .pill-chip:hover {
            border-color: #cbd5e1;
            color: var(--ink);
        }

        .pill-chip.active {
            background: var(--brand);
            border-color: var(--brand);
            color: #fff;
        }

        .scroll-x-clean {
            display: flex;
            gap: 7px;
            overflow-x: auto;
            padding-bottom: 4px;
            scrollbar-width: none;
        }

        .scroll-x-clean::-webkit-scrollbar {
            display: none;
        }

        .alert {
            border-radius: 12px;
            border: 1px solid transparent;
            font-size: 13.5px;
        }

        .modal-content {
            border-radius: 16px;
            border: 1px solid var(--border);
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.16);
        }

        .modal-header {
            border-bottom: 1px solid #f1f5f9;
            padding: 16px 20px;
        }

        .modal-body {
            padding: 18px 20px;
        }

        .modal-footer {
            border-top: 1px solid #f1f5f9;
            padding: 12px 20px;
        }

        /* ===== DataTables Bootstrap 5 Polish ===== */
        div.dt-container .dt-search input,
        div.dt-container .dt-length select {
            border-radius: 8px !important;
            border-color: #dce3ee !important;
            font-size: 13px !important;
        }

        /* ===== Mobile & Tablet App Experience (<= 991px) ===== */
        .mobile-nav {
            display: none;
        }

        @media (max-width: 991.98px) {
            .sidebar {
                display: none;
            }

            .main-content {
                margin-left: 0;
                padding-bottom: 86px;
            }

            .page-content {
                padding: 14px 14px 24px;
            }

            .topbar {
                padding: 10px 14px;
                min-height: 54px;
            }

            .page-title {
                font-size: 18px;
            }

            .content-card {
                padding: 14px;
                border-radius: 14px;
            }

            .stat-card {
                padding: 14px;
            }

            .mobile-nav {
                display: flex;
                justify-content: space-around;
                align-items: center;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 66px;
                background: rgba(255, 255, 255, 0.96);
                backdrop-filter: blur(14px);
                -webkit-backdrop-filter: blur(14px);
                border-top: 1px solid var(--border);
                box-shadow: 0 -6px 24px rgba(15, 23, 42, 0.06);
                z-index: 1030;
                padding-bottom: env(safe-area-inset-bottom);
            }

            .mobile-nav a,
            .mobile-nav button {
                text-decoration: none;
                background: none;
                border: none;
                color: #64748b;
                font-size: 10.5px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                min-width: 56px;
                min-height: 48px;
                gap: 2px;
                font-weight: 600;
                padding: 4px;
                position: relative;
            }

            .mobile-nav a i,
            .mobile-nav button i {
                font-size: 19px;
            }

            .mobile-nav a.active {
                color: var(--brand);
            }

            .mobile-nav a.active::after {
                content: '';
                width: 4px;
                height: 4px;
                border-radius: 50%;
                background: var(--brand);
                position: absolute;
                bottom: 2px;
            }

            .mobile-nav .mobile-fab {
                width: 52px;
                height: 52px;
                min-width: 52px;
                border-radius: 16px;
                background: linear-gradient(135deg, #1a56db, #3b82f6);
                color: #fff !important;
                margin-top: -22px;
                box-shadow: 0 8px 20px rgba(26, 86, 219, 0.36);
            }

            .mobile-nav .mobile-fab i {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
@php
    $txType = request()->routeIs('transactions.create') ? request('type', 'masuk') : null;
    $isAdmin = auth()->user()->role === 'admin';
    $initials = collect(explode(' ', trim(auth()->user()->name)))
        ->filter()
        ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
        ->take(2)
        ->implode('');
@endphp

    <!-- Sidebar Desktop (Modern Light Moka / Jubelio Style) -->
    <aside class="sidebar">
        <a href="{{ route('dashboard') }}" class="brand-wrap">
            <div class="brand-logo"><i class="bi bi-box-seam"></i></div>
            <div>
                <div class="brand-title">Stockify</div>
                <div class="brand-sub">POS &amp; Inventory</div>
            </div>
        </a>

        <div class="nav-section-label">Utama</div>
        <a href="{{ route('dashboard') }}" class="nav-link-custom {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2"></i><span>Dashboard</span>
        </a>
        <a href="{{ route('pos.index') }}" class="nav-link-custom {{ request()->routeIs('pos.index') ? 'active' : '' }}">
            <i class="bi bi-bag-check"></i><span>Kasir POS</span>
        </a>
        <a href="{{ route('pos.history') }}" class="nav-link-custom {{ request()->routeIs('pos.history', 'pos.receipt') ? 'active' : '' }}">
            <i class="bi bi-receipt"></i><span>Struk POS</span>
        </a>

        <div class="nav-section-label">Inventori</div>
        <a href="{{ route('items.index') }}" class="nav-link-custom {{ request()->routeIs('items.*') ? 'active' : '' }}">
            <i class="bi bi-box-seam"></i><span>Produk</span>
        </a>
        @if($isAdmin)
            <a href="{{ route('categories.index') }}" class="nav-link-custom {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="bi bi-tags"></i><span>Kategori</span>
            </a>
        @endif
        <a href="{{ route('transactions.create', ['type' => 'masuk']) }}" class="nav-link-custom {{ $txType === 'masuk' ? 'active' : '' }}">
            <i class="bi bi-arrow-down-circle"></i><span>Stok Masuk</span>
        </a>
        <a href="{{ route('transactions.create', ['type' => 'keluar']) }}" class="nav-link-custom {{ $txType === 'keluar' ? 'active' : '' }}">
            <i class="bi bi-arrow-up-circle"></i><span>Stok Keluar</span>
        </a>
        @if($isAdmin)
            <a href="{{ route('transactions.create', ['type' => 'opname']) }}" class="nav-link-custom {{ $txType === 'opname' ? 'active' : '' }}">
                <i class="bi bi-clipboard2-check"></i><span>Stock Opname</span>
            </a>
        @endif
        <a href="{{ route('transactions.index') }}" class="nav-link-custom {{ request()->routeIs('transactions.index') ? 'active' : '' }}">
            <i class="bi bi-clock-history"></i><span>Mutasi Stok</span>
        </a>

        @if($isAdmin)
            <div class="nav-section-label">Pengaturan</div>
            <a href="{{ route('users.index') }}" class="nav-link-custom {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="bi bi-sliders"></i><span>Akun &amp; Sistem</span>
            </a>
        @endif

        <div class="sidebar-footer">
            <form action="{{ route('logout') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="nav-link-custom w-100 border-0 bg-transparent text-danger">
                    <i class="bi bi-box-arrow-left text-danger"></i><span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Offcanvas Menu Mobile / Tablet / APK (Clean Light Sheet) -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileMenuDrawer" style="width:276px;">
        <div class="offcanvas-header border-bottom">
            <div class="d-flex align-items-center gap-2">
                <div class="brand-logo" style="width:32px;height:32px;font-size:15px;"><i class="bi bi-box-seam"></i></div>
                <span class="fw-bold fs-6">Stockify POS</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column justify-content-between pt-3">
            <div>
                <div class="d-flex align-items-center gap-2 p-2 mb-2 rounded-3" style="background:#f8fafc;border:1px solid var(--border);">
                    <div class="user-avatar">{{ $initials ?: 'U' }}</div>
                    <div class="overflow-hidden">
                        <div class="fw-bold small text-truncate">{{ auth()->user()->name }}</div>
                        <span class="badge bg-primary-subtle text-primary text-uppercase" style="font-size:10px;">{{ auth()->user()->role }}</span>
                    </div>
                </div>

                <div class="nav-section-label pt-2">Utama</div>
                <a href="{{ route('dashboard') }}" class="nav-link-custom {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2"></i>Dashboard
                </a>
                <a href="{{ route('pos.index') }}" class="nav-link-custom {{ request()->routeIs('pos.index') ? 'active' : '' }}">
                    <i class="bi bi-bag-check"></i>Kasir POS
                </a>
                <a href="{{ route('pos.history') }}" class="nav-link-custom {{ request()->routeIs('pos.history', 'pos.receipt') ? 'active' : '' }}">
                    <i class="bi bi-receipt"></i>Struk POS
                </a>

                <div class="nav-section-label">Inventori</div>
                <a href="{{ route('items.index') }}" class="nav-link-custom {{ request()->routeIs('items.*') ? 'active' : '' }}">
                    <i class="bi bi-box-seam"></i>Produk
                </a>
                @if($isAdmin)
                    <a href="{{ route('categories.index') }}" class="nav-link-custom {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                        <i class="bi bi-tags"></i>Kategori
                    </a>
                @endif
                <a href="{{ route('transactions.create', ['type' => 'masuk']) }}" class="nav-link-custom {{ $txType === 'masuk' ? 'active' : '' }}">
                    <i class="bi bi-arrow-down-circle"></i>Stok Masuk
                </a>
                <a href="{{ route('transactions.create', ['type' => 'keluar']) }}" class="nav-link-custom {{ $txType === 'keluar' ? 'active' : '' }}">
                    <i class="bi bi-arrow-up-circle"></i>Stok Keluar
                </a>
                @if($isAdmin)
                    <a href="{{ route('transactions.create', ['type' => 'opname']) }}" class="nav-link-custom {{ $txType === 'opname' ? 'active' : '' }}">
                        <i class="bi bi-clipboard2-check"></i>Stock Opname
                    </a>
                @endif
                <a href="{{ route('transactions.index') }}" class="nav-link-custom {{ request()->routeIs('transactions.index') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i>Mutasi Stok
                </a>

                @if($isAdmin)
                    <div class="nav-section-label">Pengaturan</div>
                    <a href="{{ route('users.index') }}" class="nav-link-custom {{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <i class="bi bi-sliders"></i>Akun &amp; Sistem
                    </a>
                @endif
            </div>

            <form action="{{ route('logout') }}" method="POST" class="mt-3 pt-3 border-top">
                @csrf
                <button type="submit" class="btn btn-outline-danger w-100 btn-sm">
                    <i class="bi bi-box-arrow-left me-1"></i> Keluar
                </button>
            </form>
        </div>
    </div>

    <div class="main-content">
        <header class="topbar d-flex justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-soft btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#mobileMenuDrawer" aria-label="Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-lg-none d-flex align-items-center gap-2">
                    <div class="brand-logo" style="width:28px;height:28px;font-size:13px;border-radius:8px;"><i class="bi bi-box-seam"></i></div>
                    <span class="fw-bold">Stockify</span>
                </div>
                <span class="d-none d-lg-inline text-secondary small fw-medium">
                    <i class="bi bi-calendar3 me-1"></i>{{ now()->translatedFormat('d M Y · H:i') }} WIB
                </span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button type="button" id="btnInstallPwa" class="btn btn-sm btn-primary d-none">
                    <i class="bi bi-download me-1"></i> Install
                </button>

                <div class="user-chip d-none d-sm-flex">
                    <div class="user-avatar">{{ $initials ?: 'U' }}</div>
                    <div class="lh-1">
                        <div class="fw-bold" style="font-size:12.5px;">{{ auth()->user()->name }}</div>
                        <small class="text-secondary text-uppercase" style="font-size:10px;">{{ auth()->user()->role }}</small>
                    </div>
                </div>

                <form action="{{ route('logout') }}" method="POST" class="m-0 d-lg-none">
                    @csrf
                    <button type="submit" class="btn btn-soft btn-sm text-danger" title="Keluar">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </header>

        <main class="page-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show py-2 px-3 d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>{{ session('success') }}</span>
                    <button class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show py-2 px-3 d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span>{{ session('error') }}</span>
                    <button class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Bottom Navigation Bar Mobile / Tablet / APK -->
    <nav class="mobile-nav">
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2"></i>
            <span>Beranda</span>
        </a>
        <a href="{{ route('pos.index') }}" class="{{ request()->routeIs('pos.index') ? 'active' : '' }}">
            <i class="bi bi-bag-check"></i>
            <span>Kasir</span>
        </a>
        @if($isAdmin)
            <a href="{{ route('items.create') }}" class="mobile-fab" aria-label="Scan AI" title="Scan AI">
                <i class="bi bi-camera"></i>
            </a>
        @else
            <a href="{{ route('pos.index') }}" class="mobile-fab" aria-label="Scan" title="Scan">
                <i class="bi bi-qr-code-scan"></i>
            </a>
        @endif
        <a href="{{ route('items.index') }}" class="{{ request()->routeIs('items.*') ? 'active' : '' }}">
            <i class="bi bi-box-seam"></i>
            <span>Produk</span>
        </a>
        <button type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenuDrawer" aria-label="Lainnya">
            <i class="bi bi-grid"></i>
            <span>Lainnya</span>
        </button>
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

        // Bridge cetak native Android APK
        if (window.AndroidBridge && typeof window.AndroidBridge.printPage === 'function') {
            window.print = function () {
                window.AndroidBridge.printPage();
            };
        }
    </script>
    @stack('scripts')
</body>
</html>
