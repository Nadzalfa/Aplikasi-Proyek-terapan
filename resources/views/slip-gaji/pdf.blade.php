<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2933; }
        .header { text-align: center; border-bottom: 2px solid #17324d; padding-bottom: 10px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 20px; color: #17324d; }
        table { width: 100%; border-collapse: collapse; }
        .info td { padding: 7px 4px; }
        .gaji th, .gaji td { border: 1px solid #d1d5db; padding: 8px; }
        .gaji th { background: #edf2f5; text-align: left; }
        .total { font-size: 14px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>SIPEBAKTI</h1>
        <div>Slip Gaji Pegawai</div>
    </div>

    <table class="info">
        <tr><td width="22%"><strong>Nomor Slip</strong></td><td>: {{ $slip->nomor_slip }}</td></tr>
        <tr><td><strong>Nama Pegawai</strong></td><td>: {{ $slip->detail->pegawai->nama }}</td></tr>
        <tr><td><strong>NIP</strong></td><td>: {{ $slip->detail->pegawai->nip }}</td></tr>
        <tr><td><strong>Jabatan</strong></td><td>: {{ $slip->detail->pegawai->jabatan }}</td></tr>
        <tr><td><strong>Periode Penggajian</strong></td><td>: {{ $slip->detail->periode->bulan }}/{{ $slip->detail->periode->tahun }}</td></tr>
        <tr><td><strong>Tanggal Pembayaran</strong></td><td>: {{ $slip->detail->tanggal_pembayaran?->format('d/m/Y') ?? '-' }}</td></tr>
        <tr><td><strong>Status Pembayaran</strong></td><td>: {{ $slip->detail->status }}</td></tr>
    </table>

    <table class="gaji" style="margin-top: 16px">
        <thead><tr><th>Komponen Gaji</th><th>Nominal</th></tr></thead>
        <tbody>
            <tr><td>Gaji Pokok</td><td>Rp {{ number_format($slip->detail->gaji_pokok, 0, ',', '.') }}</td></tr>
            <tr><td>Tunjangan Transportasi</td><td>Rp {{ number_format($slip->detail->tunjangan_transportasi, 0, ',', '.') }}</td></tr>
            <tr><td>Tunjangan BPJS</td><td>Rp {{ number_format($slip->detail->tunjangan_bpjs, 0, ',', '.') }}</td></tr>
            <tr><td>Tunjangan Lainnya</td><td>Rp {{ number_format($slip->detail->tunjangan_lain, 0, ',', '.') }}</td></tr>
            <tr class="total"><td>Total Gaji</td><td>Rp {{ number_format($slip->detail->total_gaji, 0, ',', '.') }}</td></tr>
        </tbody>
    </table>
</body>
</html>
