<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: "Noto Nastaliq Urdu";
            src: url("{{ $fontPath }}") format("truetype");
        }
        body { font-family: DejaVu Sans, "Noto Nastaliq Urdu", sans-serif; direction: ltr; font-size: 13px; }
        h1, h2 { text-align: center; }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.info td { border: 1px solid #333; padding: 4px 6px; }
        .header { text-align: center; margin-bottom: 8px; }
        .num { direction: ltr; unicode-bidi: embed; white-space: nowrap; }
    </style>
</head>
<body>
    @include('sales._card_body')
</body>
</html>
