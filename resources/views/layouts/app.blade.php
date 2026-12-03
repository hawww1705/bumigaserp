<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Bumigas CNG') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bumigas-glass.css') }}">
    @stack('head')
</head>
<body class="app-mesh">
@php
    $user = auth()->user();
    $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('');
@endphp

<div class="app-shell">
    <div id="sidebarBackdrop" class="sidebar-backdrop" aria-hidden="true"></div>

    {{-- SIDEBAR (GLASS-DARK) --}}
    <aside class="app-sidebar glass-dark" aria-label="Navigasi Utama">
        <div class="sidebar-brand">
            <a href="{{ route('dashboard') }}" class="sidebar-brand-link" title="Beranda Bumigas CNG">
                <img src="{{ asset('images/logo-white.png') }}" alt="PT Bumigas Mitra Sejahtera" class="sidebar-brand-logo" width="158" height="36">
            </a>
            <button type="button" id="sidebarCollapseBtn" class="icon-btn desktop-collapse-btn" title="Ciutkan / Lebarkan Sidebar" aria-label="Ciutkan Sidebar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/></svg>
            </button>
        </div>

        <div class="sidebar-group">
            <div class="sidebar-group-label">Utama</div>
            <ul class="sidebar-nav">
                <li>
                    <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                        <span class="sidebar-link-text">Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('quotations.index') }}" class="sidebar-link {{ request()->routeIs('quotations.index', 'quotations.show', 'quotations.edit') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/></svg>
                        <span class="sidebar-link-text">Daftar Penawaran</span>
                        @if(($navCounts['my_revisions'] ?? 0) > 0 && $user->isMarketing())
                            <span class="sidebar-badge" title="Perlu Revisi">{{ $navCounts['my_revisions'] }}</span>
                        @endif
                    </a>
                </li>
                @can('create', \App\Models\Quotation::class)
                <li>
                    <a href="{{ route('quotations.create') }}" class="sidebar-link {{ request()->routeIs('quotations.create') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                        <span class="sidebar-link-text">Buat Penawaran</span>
                    </a>
                </li>
                @endcan
            </ul>
        </div>

        @if($user->isRole('finance', 'management', 'admin'))
        <div class="sidebar-group">
            <div class="sidebar-group-label">Alur Persetujuan</div>
            <ul class="sidebar-nav">
                @if($user->isRole('finance', 'admin'))
                <li>
                    <a href="{{ route('queues.finance') }}" class="sidebar-link {{ request()->routeIs('queues.finance') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        <span class="sidebar-link-text">Review Finance</span>
                        @if(($navCounts['finance_queue'] ?? 0) > 0)
                            <span class="sidebar-badge">{{ $navCounts['finance_queue'] }}</span>
                        @endif
                    </a>
                </li>
                @endif
                @if($user->isRole('management', 'admin'))
                <li>
                    <a href="{{ route('queues.management') }}" class="sidebar-link {{ request()->routeIs('queues.management') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        <span class="sidebar-link-text">Persetujuan Manajemen</span>
                        @if(($navCounts['management_queue'] ?? 0) > 0)
                            <span class="sidebar-badge">{{ $navCounts['management_queue'] }}</span>
                        @endif
                    </a>
                </li>
                @endif
            </ul>
        </div>
        @endif

        <div class="sidebar-group">
            <div class="sidebar-group-label">Master & Sistem</div>
            <ul class="sidebar-nav">
                <li>
                    <a href="{{ route('prospects.index') }}" class="sidebar-link {{ request()->routeIs('prospects.*') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/><path d="M9 18v.01"/></svg>
                        <span class="sidebar-link-text">Master Prospek</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('settings.index') }}" class="sidebar-link {{ request()->routeIs('settings.*') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                        <span class="sidebar-link-text">Pengaturan & Master</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="sidebar-footer">
            <span class="sidebar-avatar" aria-hidden="true">{{ $initials }}</span>
            <div class="sidebar-footer-info">
                <div class="fw-600" style="font-size: 0.85rem;">{{ $user->name }}</div>
                <div style="font-size: 0.72rem; opacity: .78;">{{ $user->roleLabel() }}</div>
            </div>
        </div>
    </aside>

    {{-- MAIN COLUMN --}}
    <div class="app-main">
        {{-- TOPBAR (GLASS) --}}
        <header class="app-topbar glass-card">
            <div class="topbar-left">
                <button type="button" id="mobileMenuBtn" class="icon-btn mobile-menu-btn" aria-label="Buka Menu Navigasi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>

                <form action="{{ route('quotations.index') }}" method="GET" class="topbar-search" role="search">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nomor penawaran, klien, atau kota..." aria-label="Cari penawaran">
                </form>
            </div>

            <div class="topbar-right">
                {{-- Notifikasi antrian peran --}}
                <div class="dropdown">
                    <button type="button" class="icon-btn" data-dropdown-toggle aria-label="Notifikasi Antrian">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        @if(($navCounts['notifications'] ?? collect())->count() > 0)
                            <span class="notif-dot">{{ $navCounts['notifications']->count() }}</span>
                        @endif
                    </button>
                    <div class="dropdown-menu glass-dense" role="menu">
                        <div class="fw-600 text-secondary" style="padding: 4px 10px 8px; font-size: 0.84rem;">Perlu Perhatian Anda</div>
                        @forelse($navCounts['notifications'] ?? [] as $item)
                            <a href="{{ route('quotations.show', $item) }}" class="dropdown-item">
                                <span class="fw-600">{{ $item->prospect?->nama ?? $item->judul }}</span>
                                <span class="xs-text">{{ $item->nomor }} ({{ $item->versionCode() }}) &middot; {{ $item->statusLabel() }}</span>
                            </a>
                        @empty
                            <div class="xs-text" style="padding: 12px 10px;">Tidak ada antrian tertunda saat ini.</div>
                        @endforelse
                    </div>
                </div>

                {{-- Menu Pengguna --}}
                <div class="dropdown">
                    <button type="button" class="dropdown-trigger" data-dropdown-toggle>
                        <span class="user-pill-avatar">{{ $initials }}</span>
                        <span class="user-pill-meta text-left">
                            <span class="fw-600" style="display:block; font-size:0.82rem; line-height:1.2;">{{ $user->name }}</span>
                            <span class="xs-text" style="display:block; line-height:1.2;">{{ $user->roleLabel() }}</span>
                        </span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                    <div class="dropdown-menu dropdown-menu-sm glass-dense">
                        <div style="padding: 6px 10px 10px; border-bottom: 1px solid var(--color-border); margin-bottom: 6px;">
                            <div class="fw-600 text-dark" style="font-size: 0.86rem;">{{ $user->name }}</div>
                            <div class="xs-text">{{ $user->email }}</div>
                            <div class="xs-text">{{ $user->jabatan ?: $user->roleLabel() }}</div>
                        </div>
                        <a href="{{ route('settings.index') }}" class="dropdown-item">Pengaturan & Master</a>
                        <form action="{{ route('logout') }}" method="POST" style="margin-top: 6px;">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm btn-block">Keluar / Ganti Akun</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- PITA INTERNAL (khusus halaman internal studi kelayakan / penawaran) --}}
        @hasSection('internal_ribbon')
            @yield('internal_ribbon')
        @endif

        <main class="page-content">
            @hasSection('breadcrumb')
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('dashboard') }}">Beranda</a>
                    <span>/</span>
                    @yield('breadcrumb')
                </nav>
            @endif

            @if(session('success'))
                <div class="alert alert-success" role="status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <div>
                        <div class="fw-600" style="margin-bottom: 4px;">Mohon periksa kembali isian formulir:</div>
                        <ul style="margin: 0; padding-left: 18px;">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
<script src="{{ asset('js/bumigas-app.js') }}"></script>
@stack('scripts')
</body>
</html>
