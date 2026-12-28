<!DOCTYPE html>
<html lang="en" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page not found</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="error-page">
        <div class="page-card text-center" style="max-width: 520px;">
            <h1 class="page-title">This page does not exist</h1>
            <p>The page you tried to open was not found. Choose the correct page from the menu.</p>
            <a href="{{ url('/') }}" class="btn btn-shop">Go to dashboard</a>
        </div>
    </main>
</body>
</html>
