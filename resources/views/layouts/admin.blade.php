<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Laundry Management System')</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- Select2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --accent: #C0152A;
            --accent-light: #FEE2E2;
            --accent-mid: #E53E3E;
            --sidebar-bg: #ffffff;
            --sidebar-border: #F1F5F9;
            --text-dark: #1E293B;
            --text-muted: #64748B;
            --bg-page: #F8FAFC;
        }

        body, .main-sidebar, .nav-link, .card-title, table {
            font-family: 'Inter', sans-serif !important;
        }

        h1, h2, h3, h4, h5, h6, .brand-text {
            font-family: 'Montserrat', sans-serif !important;
        }

        /* =====================
           SIDEBAR — PUTIH
           ===================== */
        .main-sidebar,
        .main-sidebar::before,
        .sidebar-dark-primary,
        .sidebar-dark-primary .nav-sidebar .nav-link {
            background: #ffffff !important;
            border-right: 1px solid #E8EEF4 !important;
            box-shadow: 2px 0 16px rgba(0,0,0,0.05) !important;
        }

        /* Override dark sidebar warna teks & icon ke gelap */
        .sidebar-dark-primary .nav-sidebar .nav-link,
        .sidebar-dark-primary .nav-sidebar .nav-link p {
            color: #64748B !important;
        }

        .sidebar-dark-primary .nav-sidebar .nav-link .nav-icon {
            color: #94A3B8 !important;
        }

        .sidebar-dark-primary .nav-header {
            color: #94A3B8 !important;
        }

        .sidebar-dark-primary .user-panel .info a {
            color: #1E293B !important;
        }

        /* Brand / Logo */
        .brand-link {
            background: #ffffff !important;
            border-bottom: 1px solid #F1F5F9 !important;
            padding: 1rem 1.2rem !important;
            display: flex !important;
            align-items: center !important;
            gap: 0.65rem !important;
        }

        .brand-link .brand-logo-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .brand-link .brand-text {
            font-family: 'Montserrat', sans-serif !important;
            font-weight: 800 !important;
            font-size: 1.1rem !important;
            color: var(--text-dark) !important;
            letter-spacing: -0.3px !important;
        }

        /* User panel */
        .user-panel {
            border-bottom: 1px solid #F1F5F9 !important;
            padding: 0.9rem 1.2rem !important;
            margin-bottom: 0.5rem !important;
        }

        .user-panel .image i {
            color: var(--accent) !important;
            font-size: 2rem !important;
        }

        .user-panel .info {
            padding-left: 0.75rem !important;
        }

        .user-panel .info a {
            font-weight: 700 !important;
            color: var(--text-dark) !important;
            font-size: 0.88rem !important;
        }

        /* user panel role badge */
        .user-panel .info .role-badge {
            display: inline-block;
            margin-top: 3px;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.2rem 0.6rem;
            border-radius: 9999px;
            background: #FEE2E2;
            color: var(--accent);
        }

        /* Nav Headers */
        .nav-sidebar .nav-header {
            color: #94A3B8 !important;
            font-size: 0.7rem !important;
            font-weight: 800 !important;
            letter-spacing: 1.4px !important;
            text-transform: uppercase !important;
            padding: 1rem 1.2rem 0.35rem !important;
            background: transparent !important;
        }

        /* Nav Items */
        .nav-sidebar .nav-item {
            margin-bottom: 0.15rem !important;
            padding: 0 0.6rem !important;
        }

        .nav-sidebar .nav-link {
            border-radius: 10px !important;
            padding: 0.6rem 0.9rem !important;
            color: var(--text-muted) !important;
            font-size: 0.875rem !important;
            font-weight: 500 !important;
            transition: all 0.18s ease !important;
            display: flex !important;
            align-items: center !important;
        }

        /* FIX: paksa icon selalu tampil di sidebar-light-primary */
        .nav-sidebar .nav-link .nav-icon,
        .sidebar-light-primary .nav-sidebar .nav-link .nav-icon,
        .sidebar-light-primary .nav-sidebar .nav-item > .nav-link > .nav-icon {
            display: inline-block !important;
            visibility: visible !important;
            opacity: 1 !important;
            font-size: 1rem !important;
            width: 1.5rem !important;
            min-width: 1.5rem !important;
            text-align: center !important;
            margin-right: 0.65rem !important;
            color: #94A3B8 !important;
            transition: color 0.18s !important;
            flex-shrink: 0 !important;
        }

        /* Hover */
        .nav-sidebar .nav-link:hover {
            background: #FFF5F5 !important;
            color: var(--accent) !important;
        }

        .nav-sidebar .nav-link:hover .nav-icon,
        .sidebar-light-primary .nav-sidebar .nav-link:hover .nav-icon {
            color: var(--accent) !important;
        }

        /* Active */
        .nav-sidebar .nav-item > .nav-link.active,
        .sidebar-light-primary .nav-sidebar > .nav-item > .nav-link.active {
            background: var(--accent-light) !important;
            color: var(--accent) !important;
            font-weight: 700 !important;
            box-shadow: none !important;
        }

        .nav-sidebar .nav-item > .nav-link.active .nav-icon,
        .sidebar-light-primary .nav-sidebar > .nav-item > .nav-link.active .nav-icon {
            color: var(--accent) !important;
        }

        /* Badge in nav */
        .nav-sidebar .nav-link .badge {
            font-size: 0.7rem !important;
            font-weight: 700 !important;
            border-radius: 9999px !important;
            padding: 0.25rem 0.55rem !important;
            margin-left: auto !important;
        }

        /* =====================
           TOP NAVBAR
           ===================== */
        .main-header.navbar {
            background: #ffffff !important;
            border-bottom: 1px solid #F1F5F9 !important;
            box-shadow: 0 1px 8px rgba(0, 0, 0, 0.05) !important;
            min-height: 56px !important;
            padding: 0 1.25rem !important;
        }

        .main-header .nav-link {
            color: var(--text-muted) !important;
            font-size: 0.875rem !important;
            height: 56px !important;
            display: flex !important;
            align-items: center !important;
        }

        /* =====================
           CONTENT HEADER — PUTIH
           ===================== */
        .content-header {
            background: #ffffff !important;
            border-bottom: 1px solid #F1F5F9 !important;
            padding: 1rem 1.5rem !important;
            margin-bottom: 0 !important;
        }

        .content-header h1 {
            color: var(--text-dark) !important;
            font-size: 1.15rem !important;
            font-weight: 800 !important;
            margin: 0 !important;
        }

        .content-header .breadcrumb {
            background: transparent !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .content-header .breadcrumb-item {
            font-size: 0.8rem !important;
            color: var(--text-muted) !important;
        }

        .content-header .breadcrumb-item a {
            color: var(--text-muted) !important;
            text-decoration: none !important;
        }

        .content-header .breadcrumb-item a:hover {
            color: var(--accent) !important;
        }

        .content-header .breadcrumb-item.active {
            color: var(--accent) !important;
            font-weight: 600 !important;
        }

        .content-header .breadcrumb-item + .breadcrumb-item::before {
            color: #CBD5E1 !important;
        }

        /* Content wrapper */
        .content-wrapper {
            background: var(--bg-page) !important;
        }

        .content {
            padding-top: 1.5rem !important;
        }

        /* =====================
           BUTTON & CARD OVERRIDES
           ===================== */
        .btn-primary, .bg-primary {
            background-color: var(--accent) !important;
            border-color: var(--accent) !important;
        }

        .btn-primary:hover, .btn-primary:focus {
            background-color: #9B0E21 !important;
            border-color: #9B0E21 !important;
        }

        .btn-info, .bg-info {
            background-color: var(--accent-mid) !important;
            border-color: var(--accent-mid) !important;
            color: #ffffff !important;
        }

        .card {
            border: 1px solid #F1F5F9 !important;
            box-shadow: 0 1px 6px rgba(0,0,0,0.05) !important;
            border-radius: 12px !important;
        }

        .card-header {
            border-radius: 12px 12px 0 0 !important;
        }

        .card-primary:not(.card-outline) > .card-header {
            background-color: var(--accent) !important;
        }

        .card-primary.card-outline {
            border-top-color: var(--accent) !important;
        }

        .page-item.active .page-link {
            background-color: var(--accent) !important;
            border-color: var(--accent) !important;
        }

        .badge-primary { background-color: var(--accent) !important; }

        /* user chip navbar */
        .user-chip-bg { background: #FFF5F5 !important; border-color: #FEE2E2 !important; }

        /* Footer */
        .main-footer {
            background: #ffffff !important;
            border-top: 1px solid #F1F5F9 !important;
            color: var(--text-muted) !important;
            font-size: 0.82rem !important;
            padding: 0.75rem 1.5rem !important;
        }

        /* Alert success override ke hijau tetap ok, tapi role badge merah */
        .user-panel .info .role-badge {
            background: #FEE2E2 !important;
            color: var(--accent) !important;
        }
    </style>

    @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Top Navbar -->
    <nav class="main-header navbar navbar-expand">
        <!-- Left -->
        <ul class="navbar-nav align-items-center" style="gap:0.4rem;">
            <li class="nav-item">
                <a href="#" data-widget="pushmenu" role="button"
                   style="width:34px;height:34px;border-radius:9px;background:#F8FAFC;border:1px solid #F1F5F9;display:flex;align-items:center;justify-content:center;color:#64748B;text-decoration:none;transition:all 0.2s;"
                   onmouseover="this.style.background='#F1F5F9'" onmouseout="this.style.background='#F8FAFC'">
                    <i class="fas fa-bars" style="font-size:0.9rem;"></i>
                </a>
            </li>
            <li class="nav-item d-none d-sm-flex align-items-center" style="gap:0.35rem;padding-left:0.5rem;">
                <i class="fas fa-home" style="color:#CBD5E1;font-size:0.75rem;"></i>
                <a href="{{ route('admin.dashboard') }}" style="font-size:0.82rem;font-weight:500;color:#94A3B8;text-decoration:none;">Home</a>
                <i class="fas fa-chevron-right" style="color:#CBD5E1;font-size:0.6rem;"></i>
                <span style="font-size:0.82rem;font-weight:600;color:var(--accent);">@yield('page-title', 'Dashboard')</span>
            </li>
        </ul>

        <!-- Right -->
        <ul class="navbar-nav ml-auto align-items-center" style="gap:0.4rem;">
            <li class="nav-item">
                <a data-widget="fullscreen" href="#" role="button"
                   style="width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;color:#94A3B8;text-decoration:none;transition:all 0.2s;"
                   onmouseover="this.style.background='#F8FAFC'" onmouseout="this.style.background='transparent'">
                    <i class="fas fa-expand-arrows-alt" style="font-size:0.85rem;"></i>
                </a>
            </li>
            <li class="nav-item dropdown">
                <a class="dropdown-toggle" data-toggle="dropdown" href="#"
                   style="display:flex;align-items:center;gap:0.5rem;padding:0.3rem 0.8rem 0.3rem 0.4rem;border-radius:9999px;background:#FFF5F5;border:1px solid #FEE2E2;color:var(--text-dark);font-size:0.82rem;font-weight:600;text-decoration:none;transition:all 0.2s;"
                   onmouseover="this.style.background='#FEE2E2'" onmouseout="this.style.background='#FFF5F5'">
                    <div style="width:26px;height:26px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;color:#fff;font-size:0.68rem;font-weight:800;flex-shrink:0;">
                        {{ strtoupper(substr(auth()->user()->nama_user ?? 'A', 0, 1)) }}
                    </div>
                    <span class="d-none d-md-inline">{{ auth()->user()->nama_user ?? 'Admin' }}</span>
                    <i class="fas fa-chevron-down" style="font-size:0.6rem;color:#94A3B8;"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-right"
                     style="border:1px solid #F1F5F9;border-radius:14px;box-shadow:0 8px 24px rgba(0,0,0,0.1);padding:0.5rem;min-width:195px;margin-top:0.4rem;">
                    <div style="padding:0.65rem 0.9rem 0.5rem;border-bottom:1px solid #F8FAFC;margin-bottom:0.3rem;">
                        <div style="font-weight:700;font-size:0.85rem;color:var(--text-dark);">{{ auth()->user()->nama_user ?? 'Admin' }}</div>
                        <div style="font-size:0.75rem;color:#94A3B8;">{{ ucfirst(auth()->user()->role ?? '') }}</div>
                    </div>
                    <a href="{{ route('admin.profile') }}" class="dropdown-item"
                       style="border-radius:9px;padding:0.55rem 0.9rem;font-size:0.84rem;font-weight:500;color:var(--text-dark);display:flex;align-items:center;gap:0.5rem;">
                        <i class="fas fa-user" style="width:14px;color:var(--accent);font-size:0.8rem;"></i> Profil Saya
                    </a>
                    <div style="border-top:1px solid #F8FAFC;margin:0.3rem 0;"></div>
                    <a href="{{ route('logout') }}" class="dropdown-item"
                       style="border-radius:9px;padding:0.55rem 0.9rem;font-size:0.84rem;font-weight:500;color:#DC2626;display:flex;align-items:center;gap:0.5rem;"
                       onclick="event.preventDefault(); document.getElementById('logout-form-nav').submit();">
                        <i class="fas fa-sign-out-alt" style="width:14px;font-size:0.8rem;"></i> Logout
                    </a>
                    <form id="logout-form-nav" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
                </div>
            </li>
        </ul>
    </nav>

    <!-- Sidebar -->
    <aside class="main-sidebar sidebar-dark-primary elevation-0">
        <!-- Brand -->
        <a href="{{ route('admin.dashboard') }}" class="brand-link" style="text-decoration:none;">
            <div class="brand-logo-icon">
                <i class="fas fa-tshirt"></i>
            </div>
            <span class="brand-text">Boy Laundry</span>
        </a>

        <div class="sidebar">
            <!-- User panel -->
            <div class="user-panel mt-2 pb-2 mb-2 d-flex align-items-center">
                <div class="image">
                    <i class="fas fa-user-circle" style="font-size:2rem;color:var(--accent);"></i>
                </div>
                <div class="info" style="padding-left:0.75rem;">
                    <a href="#" class="d-block" style="font-weight:700;color:var(--text-dark);font-size:0.88rem;text-decoration:none;">
                        {{ auth()->user()->nama_user ?? 'Admin' }}
                    </a>
                    <span class="role-badge">{{ ucfirst(auth()->user()->role ?? '') }}</span>
                </div>
            </div>
            <!-- Menu -->
            <nav class="mt-1">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">

                    @if(auth()->user()->role === 'admin')
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <li class="nav-header">DATA MASTER</li>

                    <li class="nav-item">
                        <a href="{{ route('admin.pelanggans.index') }}" class="nav-link {{ request()->routeIs('admin.pelanggans.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-users"></i>
                            <p>Data Pelanggan</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('admin.layanans.index') }}" class="nav-link {{ request()->routeIs('admin.layanans.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-concierge-bell"></i>
                            <p>Data Layanan</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('admin.stok_barangs.index') }}" class="nav-link {{ request()->routeIs('admin.stok_barangs.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-boxes"></i>
                            <p>Stok Barang</p>
                        </a>
                    </li>

                    <li class="nav-header">TRANSAKSI</li>

                    <li class="nav-item">
                        <a href="{{ route('admin.monitoring.index') }}" class="nav-link {{ request()->routeIs('admin.monitoring.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-satellite-dish"></i>
                            <p>Update Status Cucian</p>
                            @php $aktif = \App\Models\Transaksi::whereNotIn('status', ['diambil'])->count(); @endphp
                            @if($aktif > 0)
                            <span class="badge badge-primary right">{{ $aktif }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('admin.bookings.index') }}" class="nav-link {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-calendar-check"></i>
                            <p>Kelola Booking</p>
                            @php $pendingCount = \App\Models\Booking::where('status', 'pending')->count(); @endphp
                            @if($pendingCount > 0)
                            <span class="badge badge-warning right">{{ $pendingCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('admin.transaksis.index') }}" class="nav-link {{ request()->routeIs('admin.transaksis.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-cash-register"></i>
                            <p>Buat Transaksi</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('admin.pengembalians.index') }}" class="nav-link {{ request()->routeIs('admin.pengembalians.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-undo"></i>
                            <p>Kelola Pengambilan</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('admin.pembayarans.index') }}" class="nav-link {{ request()->routeIs('admin.pembayarans.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-credit-card"></i>
                            <p>Catat Pembayaran</p>
                            @php $belumLunas = \App\Models\Pembayaran::where('status_bayar','belum')->count(); @endphp
                            @if($belumLunas > 0)
                            <span class="badge badge-danger right">{{ $belumLunas }}</span>
                            @endif
                        </a>
                    </li>
                    @endif

                    <li class="nav-header">LAPORAN</li>

                    <li class="nav-item">
                        <a href="{{ route('admin.laporan.transaksi.index') }}" class="nav-link {{ request()->routeIs('admin.laporan.transaksi.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-file-invoice"></i>
                            <p>Laporan Transaksi</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('admin.laporan.pertahun.index') }}" class="nav-link {{ request()->routeIs('admin.laporan.pertahun.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-calendar-alt"></i>
                            <p>Laporan Pertahun</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('admin.laporan.pelanggan.index') }}" class="nav-link {{ request()->routeIs('admin.laporan.pelanggan.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-users-cog"></i>
                            <p>Laporan Pelanggan</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('admin.laporan.pendapatan.index') }}" class="nav-link {{ request()->routeIs('admin.laporan.pendapatan.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-money-bill-wave"></i>
                            <p>Laporan Pendapatan</p>
                        </a>
                    </li>

                    @if(auth()->user()->role === 'admin')
                    <li class="nav-header">AKUN</li>

                    <li class="nav-item">
                        <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-user-shield"></i>
                            <p>Kelola Pengguna</p>
                        </a>
                    </li>
                    @endif

                    <li class="nav-header">LAINNYA</li>

                    <li class="nav-item">
                        <a href="{{ route('admin.profile') }}" class="nav-link {{ request()->routeIs('admin.profile*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-user-cog"></i>
                            <p>Profil & Pengaturan</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('landing.index') }}" class="nav-link" target="_blank">
                            <i class="nav-icon fas fa-globe"></i>
                            <p>Landing Page</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="#" class="nav-link"
                           onclick="event.preventDefault(); document.getElementById('logout-form-sidebar').submit();"
                           style="color:#DC2626 !important;">
                            <i class="nav-icon fas fa-sign-out-alt" style="color:#DC2626 !important;"></i>
                            <p>Logout</p>
                        </a>
                        <form id="logout-form-sidebar" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-sm-7">
                        <div style="display:flex;align-items:center;gap:0.6rem;">
                            <div style="width:36px;height:36px;border-radius:10px;background:#FEE2E2;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="fas fa-tachometer-alt" style="color:var(--accent);font-size:0.9rem;"></i>
                            </div>
                            <div>
                                <h1 style="font-size:1.1rem;font-weight:800;color:var(--text-dark);margin:0;">@yield('page-title', 'Dashboard')</h1>
                                <div style="font-size:0.75rem;color:var(--text-muted);margin-top:1px;">@yield('page-subtitle', 'Boy Laundry Management System')</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-5 d-none d-sm-block text-right">
                        <ol class="breadcrumb float-sm-right" style="background:transparent;padding:0;margin:0;">
                            @section('breadcrumb')
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item active">@yield('page-title', 'Dashboard')</li>
                            @show
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius:10px;border:none;background:#D1FAE5;color:#065F46;">
                    <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
                @endif

                @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius:10px;border:none;background:#FEE2E2;color:#991B1B;">
                    <i class="fas fa-exclamation-circle mr-2"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
                @endif

                @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show" role="alert" style="border-radius:10px;border:none;background:#DBEAFE;color:#1E40AF;">
                    <i class="fas fa-info-circle mr-2"></i> {{ session('info') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
                @endif

                @yield('content')
            </div>
        </section>
    </div>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-tshirt mr-1" style="color:var(--accent);"></i>
                <strong style="color:var(--text-dark);">Boy Laundry</strong>
                <span style="color:#94A3B8;font-size:0.8rem;margin-left:0.4rem;">&copy; {{ date('Y') }}</span>
            </div>            <div style="font-size:0.78rem;color:#94A3B8;">v1.0.0</div>
        </div>
    </footer>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    });

    // DataTables bahasa Indonesia — inline, tidak butuh CDN
    window.dtLangID = {
        "sEmptyTable":     "Tidak ada data yang tersedia pada tabel ini",
        "sInfo":           "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
        "sInfoEmpty":      "Menampilkan 0 sampai 0 dari 0 entri",
        "sInfoFiltered":   "(disaring dari _MAX_ entri keseluruhan)",
        "sInfoPostFix":    "",
        "sInfoThousands":  ".",
        "sLengthMenu":     "Tampilkan _MENU_ entri",
        "sLoadingRecords": "Sedang memuat...",
        "sProcessing":     "Sedang memproses...",
        "sSearch":         "Cari:",
        "sZeroRecords":    "Tidak ditemukan data yang sesuai",
        "oPaginate": {
            "sFirst":    "Pertama",
            "sLast":     "Terakhir",
            "sNext":     "Selanjutnya",
            "sPrevious": "Sebelumnya"
        },
        "oAria": {
            "sSortAscending":  ": aktifkan untuk mengurutkan kolom ke atas",
            "sSortDescending": ": aktifkan untuk mengurutkan kolom ke bawah"
        }
    };
</script>

@stack('scripts')
</body>
</html>
