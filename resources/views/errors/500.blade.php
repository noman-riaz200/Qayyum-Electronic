<!DOCTYPE html>
<html lang="en" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Something went wrong</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="error-page">
        <div class="page-card text-center" style="max-width: 520px;">
            <h1 class="page-title">The system ran into a problem</h1>
            <p>The work could not be completed. Try again in a moment. If the problem continues, check the last backup.</p>
            <a href="{{ url('/') }}" class="btn btn-shop">Go to dashboard</a>
        </div>
    </main>
</body>
</html>
