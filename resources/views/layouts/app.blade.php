<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --app-ink: #172b4d; --app-muted: #64748b; --app-blue: #2563eb; }
        body { background: #f4f7fc; color: var(--app-ink); }
        .sidebar { width: 270px; min-height: 100vh; flex: 0 0 270px; background: linear-gradient(180deg, #14284b 0%, #1e3a70 100%); }
        .sidebar .brand { display: flex; align-items: center; gap: .8rem; color: #fff; font-weight: 600; padding: 1.25rem 1rem; border-bottom: 1px solid rgba(255,255,255,.12); }
        .sidebar-logo { display: grid; flex: 0 0 42px; width: 42px; height: 42px; place-items: center; border: 1px solid rgba(255,255,255,.25); border-radius: 13px; color: #fff; background: rgba(255,255,255,.12); font-size: 1.2rem; }
        .sidebar-brand-copy { min-width: 0; line-height: 1.25; }
        .sidebar-brand-copy strong { display: block; font-size: .95rem; }
        .sidebar-brand-copy small { color: #bfdbfe; font-size: .72rem; font-weight: 400; }
        .sidebar .nav-link { color: #cbd5e1; padding: .75rem 1rem; border-radius: .7rem; margin: .2rem .65rem; transition: background-color .18s ease, color .18s ease; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,.1); color: #fff; }
        .sidebar .nav-link.active { background: linear-gradient(100deg, #3b82f6, #2563eb); color: #fff; box-shadow: 0 8px 20px rgba(15,23,42,.18); }
        .sidebar .nav-link i { width: 1.35rem; display: inline-block; }
        .content { flex: 1; min-width: 0; }
        .app-header { position: sticky; top: 0; z-index: 1020; min-height: 76px; background: rgba(255,255,255,.96); backdrop-filter: blur(12px); }
        .app-header h5 { color: var(--app-ink); font-weight: 700; letter-spacing: -.02em; }
        .app-header .user-chip { display: flex; align-items: center; gap: .45rem; color: var(--app-muted); }
        .app-content { min-height: calc(100vh - 76px); }
        .content .card { border-radius: 1rem; }
        .content .card-header { padding: 1rem 1.25rem; border-bottom-color: #edf1f7; border-radius: 1rem 1rem 0 0; }
        .content .table { --bs-table-bg: transparent; }
        .content .table thead th { color: #64748b; font-size: .76rem; font-weight: 700; white-space: nowrap; }
        .module-toolbar { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; }
        .module-intro h2 { margin: 0 0 .25rem; color: var(--app-ink); font-size: 1.2rem; font-weight: 750; letter-spacing: -.025em; }
        .module-intro p { margin: 0; color: var(--app-muted); font-size: .88rem; }
        .module-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .5rem; }
        .module-form-card { width: 100%; max-width: 760px; overflow: hidden; border: 1px solid #e8edf5 !important; box-shadow: 0 10px 30px rgba(15,23,42,.055) !important; }
        .module-form-card.module-form-wide { max-width: 980px; }
        .module-form-card .card-body { padding: clamp(1rem, 3vw, 1.5rem); }
        .content .form-control, .content .form-select { border-color: #dbe3ef; border-radius: .65rem; }
        .content .form-control:focus, .content .form-select:focus { border-color: #93c5fd; box-shadow: 0 0 0 .2rem rgba(37,99,235,.12); }
        .content .btn-primary { border-color: var(--app-blue); background: linear-gradient(100deg, #2563eb, #1d4ed8); }
        .content .btn-primary:hover { border-color: #1d4ed8; background: #1d4ed8; }
        .sidebar-close { display: none; }
        @media (min-width: 769px) {
            .sidebar.offcanvas { position: sticky; top: 0; right: auto; bottom: auto; left: auto; z-index: auto; display: flex !important; visibility: visible; width: 270px; height: 100vh; min-height: 100vh; flex: 0 0 270px; transform: none; overflow-y: auto; }
        }
        @media (max-width: 768px) {
            .app-shell { min-height: 100vh; }
            .sidebar { width: min(290px, 86vw); min-height: 100vh; flex-basis: auto; border: 0; }
            .sidebar .brand { padding: 1rem; }
            .sidebar-close { display: inline-flex; margin-left: auto; color: #fff; border-color: rgba(255,255,255,.35); }
            .sidebar .nav { flex-direction: column; padding: .5rem 0; }
            .content { width: 100%; }
            .app-header { min-height: 66px; gap: .6rem; padding: .7rem .9rem !important; }
            .app-header h5 { flex: 1; font-size: 1rem; }
            .app-header .header-actions { gap: .45rem !important; }
            .app-header .user-name { display: none; }
            .content > main { padding: 1rem !important; }
            .content .card-header,
            .content .card-footer { flex-wrap: wrap; gap: .5rem; }
            .content form.d-flex { flex-wrap: wrap; }
            .content form.d-flex .form-control,
            .content form.d-flex .form-select { max-width: 100%; }
            .module-toolbar { align-items: stretch; flex-direction: column; }
            .module-actions { justify-content: flex-start; }
            .module-toolbar form { width: 100%; }
            .module-toolbar form .form-control,
            .module-toolbar form .form-select { flex: 1 1 auto; min-width: 0; }
            .content .table-responsive { -webkit-overflow-scrolling: touch; }
            .content .btn { max-width: 100%; }
        }
        @media (max-width: 420px) {
            .content > main { padding: .75rem !important; }
            .content .card-body { padding: 1rem; }
            .content .d-flex.justify-content-between { gap: .5rem; }
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="app-shell d-flex">
    <aside class="sidebar offcanvas offcanvas-md offcanvas-start d-flex flex-column" tabindex="-1" id="appSidebar" aria-label="Navigasi utama">
        <div class="brand">
            {{-- Ikon ini dapat diganti dengan logo sekolah setelah file logo tersedia. --}}
            <span class="sidebar-logo" aria-hidden="true"><i class="bi bi-mortarboard-fill"></i></span>
            <span class="sidebar-brand-copy"><strong>Penilaian OMR</strong><small>UPT SD Negeri 257 Gresik</small></span>
            <button type="button" class="btn btn-sm btn-outline-light sidebar-close" data-bs-dismiss="offcanvas" aria-label="Tutup menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <nav class="nav flex-column mt-2">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <i class="bi bi-speedometer2 me-2"></i>Dashboard
            </a>

            <a class="nav-link {{ request()->routeIs('kelas.*') ? 'active' : '' }}" href="{{ route('kelas.index') }}">
                <i class="bi bi-building me-2"></i>Kelas
            </a>
            <a class="nav-link {{ request()->routeIs('siswa.*') ? 'active' : '' }}" href="{{ route('siswa.index') }}">
                <i class="bi bi-mortarboard me-2"></i>Siswa
            </a>
            <a class="nav-link {{ request()->routeIs('ujian.*') ? 'active' : '' }}" href="{{ route('ujian.index') }}">
                <i class="bi bi-journal-text me-2"></i>Ujian
            </a>

            {{-- TAHAP 3: menu Koreksi LJK ditambahkan di sini --}}

            @if (auth()->user()->isAdmin())
                <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                    <i class="bi bi-people me-2"></i>Pengguna
                </a>
            @endif
        </nav>
    </aside>

    <div class="content">
        <header class="app-header border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
            <button class="btn btn-outline-primary d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Buka menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h5 class="mb-0">@yield('title', 'Dashboard')</h5>
            <div class="header-actions d-flex align-items-center gap-3">
                <span class="user-chip small">
                    <i class="bi bi-person-circle me-1"></i><span class="user-name">{{ auth()->user()->name }}</span>
                    <span class="badge text-bg-secondary ms-1">{{ ucfirst(auth()->user()->role) }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-box-arrow-right me-1"></i>Keluar
                    </button>
                </form>
            </div>
        </header>

        <main class="app-content p-4">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
