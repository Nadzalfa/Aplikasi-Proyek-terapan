<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin:24px; }
        body { font-family:DejaVu Sans,sans-serif;font-size:10px;color:#111; }
        h1,h2,p { margin:0 0 4px; }
        .heading { width:100%;margin-bottom:10px;text-align:center; }
        .heading h1 { font-size:15px;font-weight:600; }
        .heading h2 { font-size:13px;font-weight:600; }
        .heading p { font-size:10px; }
        table { width:100%;border-collapse:collapse; }
        th,td { border:1px solid #111;padding:5px 6px; }
        th { text-align:center;font-weight:600; }
        .summary { margin-bottom:10px; }
        .summary td { text-align:right;font-weight:600; }
        .accounts { table-layout:fixed; }
        .accounts th:first-child { width:46%; }
        .accounts th:nth-child(2),.accounts th:nth-child(3),.accounts th:nth-child(4) { width:18%; }
        .section th { background:#38bdf8;text-align:left; }
        .subtotal th,.subtotal td { background:#f0f0f0;font-weight:600; }
        .grand-total th,.grand-total td { font-weight:700; }
        .amount { text-align:right;white-space:nowrap; }
        .empty { color:#555;font-style:italic; }
    </style>
</head>
<body>
    <table class="heading">
        <tr><td>
            <h1>SLB MINI BAKTI</h1>
            <h2>LAPORAN KEUANGAN</h2>
            <p>{{ $periodeLaporan }}</p>
        </td></tr>
    </table>

    <table class="summary">
        <thead><tr><th>Kas Masuk</th><th>Kas Keluar</th><th>Saldo Periode</th></tr></thead>
        <tbody>
            <tr>
                <td>Rp {{ number_format($kasMasuk, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($kasKeluar, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($saldoKas, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="accounts">
        <thead>
            <tr><th>Perkiraan</th><th>Debit Periode</th><th>Kredit Periode</th><th>Saldo</th></tr>
        </thead>
        <tbody>
            @foreach($kelompokAkun as $judul => $akunDalamKelompok)
                <tr class="section"><th colspan="4">{{ $judul }}</th></tr>
                @forelse($akunDalamKelompok as $item)
                    <tr>
                        <td>{{ $item->kode }} - {{ $item->nama }}</td>
                        <td class="amount">Rp {{ number_format($item->debit_periode, 0, ',', '.') }}</td>
                        <td class="amount">Rp {{ number_format($item->kredit_periode, 0, ',', '.') }}</td>
                        <td class="amount">Rp {{ number_format($item->saldo_akhir, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Tidak ada akun pada kelompok ini</td></tr>
                @endforelse
                <tr class="subtotal">
                    <th>Jumlah {{ ucwords(strtolower($judul)) }}</th>
                    <td class="amount">Rp {{ number_format($akunDalamKelompok->sum('debit_periode'), 0, ',', '.') }}</td>
                    <td class="amount">Rp {{ number_format($akunDalamKelompok->sum('kredit_periode'), 0, ',', '.') }}</td>
                    <td class="amount">Rp {{ number_format($akunDalamKelompok->sum('saldo_akhir'), 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="grand-total">
                <th>Jumlah Mutasi Periode</th>
                <td class="amount">Rp {{ number_format($totalDebit, 0, ',', '.') }}</td>
                <td class="amount">Rp {{ number_format($totalKredit, 0, ',', '.') }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
