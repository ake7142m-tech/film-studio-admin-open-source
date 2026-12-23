<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .sidebar { min-height: 100vh; width: 230px; }
        .sidebar .nav-link { color: #cfd4da; border-radius: .5rem; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,.08); color: #fff; }
        .sidebar .nav-link.active { background: #0d6efd; color: #fff; }
        .thumb { width: 44px; height: 44px; object-fit: cover; border-radius: .4rem; }
    </style>
</head>
<body class="bg-light">
@php
    $currentRole = auth('admin')->user()->role;
    $menu = [
        ['dashboard', 'bi-speedometer2', 'แดชบอร์ด', 'dashboard'],
        ['movies.index', 'bi-film', 'คลังหนัง', 'movies.*'],
        ['genres.index', 'bi-collection-play', 'หมวดหมู่ / แนวหนัง', 'genres.*'],
        ['media-issues.index', 'bi-exclamation-triangle', 'รายงานปัญหาวิดีโอ', 'media-issues.*'],
        ['members.index', 'bi-people', 'สมาชิก', 'members.*'],
        ['subscription-payments.index', 'bi-receipt', 'ตรวจสอบค่าสมาชิก', 'subscription-payments.*'],
        ['payment-methods.index', 'bi-credit-card', 'วิธีชำระเงิน', 'payment-methods.*'],
        ['admins.index', 'bi-shield-lock', 'ผู้ดูแลระบบ', 'admins.*'],
        ['admin.two-factor.setup', 'bi-shield-check', 'ความปลอดภัยบัญชี', 'admin.two-factor.*'],
        ['admin.login-audits.index', 'bi-clock-history', 'ประวัติเข้าสู่ระบบ', 'admin.login-audits.*'],
        ['integration', 'bi-cloud-arrow-down', 'นำเข้าซีรีส์จาก API', 'integration'],
        ['api-clients.index', 'bi-key', 'เว็บไซต์ลูกค้า / API keys', 'api-clients.*'],
    ];
    $restrictedMenus = [
        'movies.index' => ['owner', 'content_manager'],
        'genres.index' => ['owner', 'content_manager'],
        'media-issues.index' => ['owner', 'content_manager'],
        'integration' => ['owner', 'content_manager'],
        'members.index' => ['owner', 'billing_manager'],
        'subscription-payments.index' => ['owner', 'billing_manager'],
        'payment-methods.index' => ['owner', 'billing_manager'],
        'admins.index' => ['owner'],
        'api-clients.index' => ['owner'],
        'admin.login-audits.index' => ['owner'],
    ];
@endphp
<div class="d-flex">
    <nav class="sidebar bg-dark text-white p-3 d-none d-md-block">
        <div class="fs-5 fw-bold mb-4"><i class="bi bi-grid-1x2-fill me-2"></i>{{ config('app.name') }}</div>
        <ul class="nav nav-pills flex-column gap-1">
            @foreach($menu as [$route, $icon, $label, $pattern])
                @if(isset($restrictedMenus[$route]) && !in_array($currentRole, $restrictedMenus[$route], true)) @continue @endif
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route_path($route) }}">
                        <i class="bi {{ $icon }} me-2"></i>{{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="flex-grow-1">
        <header class="bg-white border-bottom px-3 py-2 d-flex justify-content-between align-items-center">
            <div class="dropdown d-md-none">
                <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="dropdown"><i class="bi bi-list"></i></button>
                <ul class="dropdown-menu">
                    @foreach($menu as [$route, $icon, $label, $pattern])
                        @if(isset($restrictedMenus[$route]) && !in_array($currentRole, $restrictedMenus[$route], true)) @continue @endif
                        <li><a class="dropdown-item" href="{{ route_path($route) }}"><i class="bi {{ $icon }} me-2"></i>{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="text-secondary small"><i class="bi bi-person-circle me-1"></i>{{ auth('admin')->user()->name }}</span>
                <form method="post" action="{{ route_path('logout') }}">
                    @csrf
                    <button class="btn btn-outline-danger btn-sm">ออกจากระบบ</button>
                </form>
            </div>
        </header>

        <main class="p-3 p-md-4">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
