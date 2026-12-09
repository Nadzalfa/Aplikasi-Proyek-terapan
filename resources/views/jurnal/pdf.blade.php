<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin:24px; }
        body { font-family:DejaVu Sans,sans-serif;font-size:11px;color:#111; }
        .heading { width:100%;margin-bottom:4px;text-align:center; }
        .heading h1,.heading h2,.heading p { margin:0 0 4px;font-weight:400; }
        .heading h1 { font-size:16px; }
        .heading h2 { font-size:14px; }
        .page-number { text-align:right;margin-bottom:6px; }
        table { width:100%;border-collapse:collapse;table-layout:fixed; }
        th,td { border:1px solid #111;padding:6px 8px; }
        th { text-align:center;font-weight:500; }
        th:nth-child(1) { width:10%; }
        th:nth-child(2) { width:40%; }
        th:nth-child(3) { width:12%; }
        th:nth-child(4),th:nth-child(5) { width:19%; }
        .date,.reference { text-align:center; }
        .amount { text-align:right;white-space:nowrap; }
        .credit { padding-left:24px; }
        .total td { font-weight:700; }
    </style>
</head>
<body>
    <header class="heading">
        <h1>SIPEBAKTI</h1>
        <h2>Jurnal Umum</h2>
        <p>{{ $periodeLaporan }}</p>
    </header>

    <table>
        <thead>
            <tr>
                <th>Tgl</th>
                <th>Perkiraan</th>
                <th>Ref.</th>
                <th>Debet</th>
                <th>Kredit</th>
            </tr>
        </thead>
        <tbody>
            @php($tanggalTerakhir = null)
            @forelse($jurnal as $item)
                @foreach($item->detail as $baris)
                    @php($tanggalSaatIni = $item->tanggal->toDateString())
                    <tr>
                        <td class="date">{{ $tanggalTerakhir === $tanggalSaatIni ? '' : $item->tanggal->format('j') }}</td>
                        <td class="{{ (float) $baris->kredit > 0 ? 'credit' : '' }}">{{ $baris->akun->nama }}</td>
                        <td class="reference">{{ $baris->akun->kode }}</td>
                        <td class="amount">{{ (float) $baris->debit > 0 ? number_format($baris->debit, 0, ',', '.') : '' }}</td>
                        <td class="amount">{{ (float) $baris->kredit > 0 ? number_format($baris->kredit, 0, ',', '.') : '' }}</td>
                    </tr>
                    @php($tanggalTerakhir = $tanggalSaatIni)
                @endforeach
            @empty
                <tr><td colspan="5">Belum ada jurnal</td></tr>
            @endforelse
            @if($jurnal->isNotEmpty())
                <tr class="total">
                    <td colspan="3" style="text-align:center">Jumlah</td>
                    <td class="amount">{{ number_format($totalDebit, 0, ',', '.') }}</td>
                    <td class="amount">{{ number_format($totalKredit, 0, ',', '.') }}</td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
