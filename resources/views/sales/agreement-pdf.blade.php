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
        h1, h2, h3 { text-align: center; margin: 4px 0; }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.info td { border: 1px solid #333; padding: 4px 6px; width: 50%; }
        .terms { border: 1px solid #333; padding: 8px; min-height: 80px; }
        .terms-note { font-size: 11px; }
        .signs { width: 100%; margin-top: 16px; }
        .sign-box { display: inline-block; width: 30%; border: 1px solid #333; height: 80px; margin: 4px; text-align: center; padding-top: 8px; }
        .thumb { margin-top: 24px; }
        .witness { margin-top: 16px; }
        .header { text-align: center; border-bottom: 2px solid #000; margin-bottom: 8px; }
        .num { direction: ltr; unicode-bidi: embed; white-space: nowrap; }
    </style>
</head>
<body>
    @include('sales._agreement_body')
</body>
</html>
