<!DOCTYPE html>
<html lang="en" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page expired</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="error-page">
        <div class="page-card text-center" style="max-width: 520px;">
            <h1 class="page-title">This page has expired</h1>
            <p>The session has ended or the page was left open too long. Log in again and continue.</p>
            <a href="{{ url('/login') }}" class="btn btn-shop">Log in</a>
        </div>
    </main>
</body>
</html>
