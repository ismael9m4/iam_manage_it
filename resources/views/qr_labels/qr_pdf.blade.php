<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; margin: 0; padding: 20px; }
        .center { text-align: center; }
        .caption { margin-top: 12px; font-size: 12px; color: #333; }
        img.qr { width: 300px; height: 300px; }
    </style>
</head>
<body>
    <div class="center">
        <img class="qr" src="{!! $png !!}" alt="QR">
        @if (! empty($caption))
            <p class="caption">{!! e($caption) !!}</p>
        @endif
    </div>
</body>
</html>