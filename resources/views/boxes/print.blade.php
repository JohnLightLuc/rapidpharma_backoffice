<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>QR code {{ $box['code'] }}</title>
<style>
body { margin: 0; font-family: Poppins, system-ui, sans-serif; color: #14292F; display: flex; justify-content: center; padding: 40px; }
.sheet { width: 360px; border: 2px solid #0A4A40; border-radius: 24px; padding: 28px; text-align: center; display: flex; flex-direction: column; gap: 12px; align-items: center; }
b { font-size: 30px; letter-spacing: 2px; color: #0A4A40; }
small { color: #55676C; font-size: 13px; line-height: 1.5; }
@media print { body { padding: 0; } }
</style>
</head>
<body onload="window.print()">
<div class="sheet">
    <img src="{{ asset('assets/img/logo-horizontal.png') }}" alt="RapidPharma" height="40" onerror="this.remove()">
    <span style="font-weight:600">Box de collecte des médicaments périmés</span>
    <img alt="QR code {{ $box['code'] }}" width="240" height="240" src="https://api.qrserver.com/v1/create-qr-code/?size=480x480&margin=0&data={{ urlencode($box['qr']) }}">
    <b>{{ $box['code'] }}</b>
    <span>{{ $box['pharmacy']['name'] }}</span>
    <small>Scannez ce code avec l’application RapidPharma avant chaque dépôt.</small>
</div>
</body>
</html>
