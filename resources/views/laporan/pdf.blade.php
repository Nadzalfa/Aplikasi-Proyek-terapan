<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans;font-size:12px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #555;padding:7px}h1{text-align:center}</style></head><body>
<h1>Laporan Keuangan SIPEBAKTI</h1><p>Periode {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}</p>
<table><thead><tr><th>Kas Masuk</th><th>Kas Keluar</th><th>Saldo</th></tr></thead><tbody><tr><td>Rp {{ number_format($kasMasuk,0,',','.') }}</td><td>Rp {{ number_format($kasKeluar,0,',','.') }}</td><td>Rp {{ number_format($kasMasuk-$kasKeluar,0,',','.') }}</td></tr></tbody></table>
</body></html>
