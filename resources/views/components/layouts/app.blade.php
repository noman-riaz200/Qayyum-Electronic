@props(['title' => null])

@php
    $menu = [
        ['route' => 'dashboard', 'active' => ['dashboard'], 'icon' => 'dashboard', 'urdu' => 'ڈیش بورڈ', 'label' => 'Dashboard'],
        ['route' => 'customers.index', 'active' => ['customers.*', 'guarantors.*'], 'icon' => 'customers', 'urdu' => 'گاہک', 'label' => 'Customers'],
        ['route' => 'sales.create', 'active' => ['sales.create'], 'icon' => 'sale', 'urdu' => 'نئی فروخت', 'label' => 'New Sale'],
        ['route' => 'payments.create', 'active' => ['payments.create'], 'icon' => 'payment', 'urdu' => 'ادائیگی وصول کریں', 'label' => 'Collect Payment'],
        ['route' => 'search.index', 'active' => ['search.*'], 'icon' => 'search', 'urdu' => 'تلاش', 'label' => 'Search'],
        ['route' => 'reports.index', 'active' => ['reports.*'], 'icon' => 'reports', 'urdu' => 'رپورٹس', 'label' => 'Reports'],
        ['route' => 'backups.index', 'active' => ['backups.*'], 'icon' => 'backup', 'urdu' => 'بیک اپ', 'label' => 'Backup'],
        ['route' => 'settings.edit', 'active' => ['settings.*', 'activity.*', 'password.*'], 'icon' => 'settings', 'urdu' => 'سیٹنگز', 'label' => 'Settings'],
    ];
@endphp

<!DOCTYPE html>
<html lang="en" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? $shopName }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="app-shell">
        <aside class="app-sidebar" id="appSidebar">
            <a class="sidebar-brand" href="{{ route('dashboard') }}">
                @if ($shopLogoUrl)
                    <img src="{{ $shopLogoUrl }}" alt="" class="shop-logo-nav">
                @else
                    <x-brand-mark />
                @endif
                <span class="brand-name">
                    <strong>{{ $shopName }}</strong>
                    @if ($shopUrduName)
                        <span lang="ur">{{ $shopUrduName }}</span>
                    @endif
                </span>
            </a>
            <nav class="sidebar-nav" aria-label="Main menu">
                @foreach ($menu as $item)
                    @php $isActive = request()->routeIs(...$item['active']); @endphp
                    <a @class(['sidebar-link', 'active' => $isActive]) href="{{ route($item['route']) }}" title="{{ $item['label'] }}" @if ($isActive) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" :size="22" />
                        <span class="sidebar-label"><b lang="ur">{{ $item['urdu'] }}</b><small>{{ $item['label'] }}</small></span>
                    </a>
                @endforeach
            </nav>
        </aside>
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <div class="app-main">
            <header class="app-topbar">
                <button type="button" class="icon-btn sidebar-toggle-mobile" id="mobileSidebarToggle" aria-label="Menu">
                    <x-icon name="menu" />
                </button>
                <button type="button" class="icon-btn sidebar-toggle-desktop" id="sidebarToggle" aria-label="Collapse sidebar">
                    <x-icon name="menu" />
                </button>
                <a class="topbar-shop" href="{{ route('dashboard') }}">
                    @if ($shopLogoUrl)
                        <img src="{{ $shopLogoUrl }}" alt="" class="shop-logo-nav">
                    @endif
                    <span>{{ $shopName }}</span>
                </a>
                @if ($title)
                    <div class="topbar-title">{{ $title }}</div>
                @endif
                <form class="global-search" action="{{ route('search.index') }}" method="GET" id="globalSearchForm" role="search">
                    <x-icon name="search" />
                    <input type="search" name="q" id="globalSearchInput" class="form-control" placeholder="Name, khata, phone or CNIC" aria-label="Search customers" autocomplete="off">
                    <div id="globalSearchResults" class="search-dropdown" hidden></div>
                </form>
                <div class="topbar-end">
                    <div class="dropdown">
                        <button class="icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                            <x-icon name="bell" />
                            @if (($alertBell['count'] ?? 0) > 0)
                                <span class="bell-count">{{ $alertBell['count'] }}</span>
                            @endif
                        </button>
                        <div class="dropdown-menu dropdown-menu-end alert-dropdown p-0">
                            @forelse (($alertBell['items'] ?? []) as $item)
                                <a class="dropdown-item {{ $item['late'] ? 'text-danger' : '' }}" href="{{ $item['url'] }}">
                                    <div>{{ $item['label'] }}</div>
                                    <div class="small">{{ $item['detail'] }}</div>
                                </a>
                            @empty
                                <div class="dropdown-item text-muted">No alerts today</div>
                            @endforelse
                            <a class="dropdown-item text-center fw-bold" href="{{ route('dashboard') }}#overdue">View full list</a>
                        </div>
                    </div>
                    <div class="dropdown topbar-account">
                        <button class="topbar-user" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account">
                            <x-icon name="user" />
                            <span>{{ auth()->user()?->name }}</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end account-menu">
                            <a class="dropdown-item" href="{{ route('home') }}"><x-icon name="store" /> View website</a>
                            <a class="dropdown-item" href="{{ route('settings.edit') }}"><x-icon name="settings" /> Settings</a>
                            <a class="dropdown-item" href="{{ route('password.edit') }}"><x-icon name="lock" /> Change password</a>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary logout-btn"><x-icon name="logout" /><span>Log out</span></button>
                    </form>
                </div>
            </header>

            <main class="app-content">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                        @if (session('duplicate_customer_id'))
                            <div class="mt-2">
                                <a href="{{ route('customers.show', session('duplicate_customer_id')) }}" class="alert-link">
                                    Open the existing customer account
                                </a>
                            </div>
                        @endif
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <x-confirm-dialog />

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/search.js') }}"></script>
    <script src="{{ asset('js/dashboard.js') }}"></script>
    <script src="{{ asset('js/reports.js') }}"></script>
</body>
</html>
