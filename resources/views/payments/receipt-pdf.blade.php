<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: "Noto Nastaliq Urdu";
            src: url("{{ $fontPath }}") format("truetype");
        }
        body { font-family: DejaVu Sans, "Noto Nastaliq Urdu", sans-serif; direction: ltr; font-size: 12px; }
        .receipt { width: 72mm; }
        .center { text-align: center; }
        .sign { margin-top: 18px; }
        .num { direction: ltr; unicode-bidi: embed; white-space: nowrap; }
        hr { border: 0; border-top: 1px dashed #000; }
    </style>
</head>
<body>
    @include('payments._receipt_body')
</body>
</html>
