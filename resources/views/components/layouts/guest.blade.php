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
<body class="guest-body">
    @include('home._art')
    <svg class="guest-art d-none d-lg-block" viewBox="0 0 1440 620" preserveAspectRatio="xMidYMax meet" aria-hidden="true">
        <defs><radialGradient id="guest-floor"><stop offset="0" stop-color="#18b6c9" stop-opacity=".4"/><stop offset="1" stop-color="#18b6c9" stop-opacity="0"/></radialGradient></defs>
        <ellipse cx="240" cy="566" rx="330" ry="50" fill="url(#guest-floor)"/><ellipse cx="1200" cy="566" rx="330" ry="50" fill="url(#guest-floor)"/>
        <use href="#art-tv" x="40" y="180" width="330" height="212"/><path d="M30 392h350v168H30z" fill="#1c3260"/><path d="M30 392h350v6H30z" fill="#f2aa35"/>
        <use href="#art-washer" x="250" y="350" width="180" height="210"/>
        <use href="#art-fridge" x="1010" y="190" width="168" height="370"/><use href="#art-fan" x="1210" y="270" width="170" height="290"/>
    </svg>
    <main class="guest-wrap">
    <div class="guest-card page-card">
        <div class="guest-brand">
            @if ($shopLogoUrl)
                <img src="{{ $shopLogoUrl }}" alt="{{ $shopName }}" class="shop-logo mb-2">
            @else
                <x-brand-mark />
            @endif
            <h1 class="brand-name mb-1">
                <strong>{{ $shopName }}</strong>
                @if ($shopUrduName)
                    <span lang="ur">{{ $shopUrduName }}</span>
                @endif
            </h1>
            <div class="text-muted">Installment ledger system</div>
        </div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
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
    </div>
    <a class="guest-back" lang="ur" href="{{ route('home') }}"><x-icon name="store" /> ویب سائٹ پر واپس جائیں</a>
    </main>
    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
