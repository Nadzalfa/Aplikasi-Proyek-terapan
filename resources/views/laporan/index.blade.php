@extends('layouts.app')
@section('title','Laporan Keuangan')
@section('content')
<div class="page-title">
    <h1>Laporan Keuangan</h1>
    <div class="actions">
        <a class="btn btn-secondary" href="{{ route('laporan-keuangan.pdf', ['dari' => $dari, 'sampai' => $sampai]) }}">Cetak PDF</a>
        <a class="btn btn-secondary" href="{{ route('laporan-keuangan.excel', ['dari' => $dari, 'sampai' => $sampai]) }}">Ekspor CSV</a>
    </div>
</div>
<form class="filter-bar card card-pad" method="GET">
    <label class="field">Dari<input type="date" name="dari" value="{{ $dari }}"></label>
    <label class="field">Sampai<input type="date" name="sampai" value="{{ $sampai }}"></label>
    <button class="btn btn-primary">Tampilkan</button>
</form>

<section class="financial-report">
    <header class="financial-heading">
        <h2>SLB MINI BAKTI</h2>
        <h3>LAPORAN KEUANGAN</h3>
        <p>{{ $periodeLaporan }}</p>
    </header>

    <table class="cash-summary-table">
        <thead>
            <tr><th>Kas Masuk</th><th>Kas Keluar</th><th>Saldo Periode</th></tr>
        </thead>
        <tbody>
            <tr>
                <td>Rp {{ number_format($kasMasuk, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($kasKeluar, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($saldoKas, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="financial-table-wrap">
        <table class="financial-table">
            <thead>
                <tr>
                    <th>Perkiraan</th>
                    <th>Debit Periode</th>
                    <th>Kredit Periode</th>
                    <th>Saldo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($kelompokAkun as $judul => $akunDalamKelompok)
                    <tr class="account-section"><th colspan="4">{{ $judul }}</th></tr>
                    @forelse($akunDalamKelompok as $item)
                        <tr>
                            <td>{{ $item->kode }} - {{ $item->nama }}</td>
                            <td class="financial-amount">Rp {{ number_format($item->debit_periode, 0, ',', '.') }}</td>
                            <td class="financial-amount">Rp {{ number_format($item->kredit_periode, 0, ',', '.') }}</td>
                            <td class="financial-amount">Rp {{ number_format($item->saldo_akhir, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="financial-empty">Tidak ada akun pada kelompok ini</td></tr>
                    @endforelse
                    <tr class="account-subtotal">
                        <th>Jumlah {{ ucwords(strtolower($judul)) }}</th>
                        <td class="financial-amount">Rp {{ number_format($akunDalamKelompok->sum('debit_periode'), 0, ',', '.') }}</td>
                        <td class="financial-amount">Rp {{ number_format($akunDalamKelompok->sum('kredit_periode'), 0, ',', '.') }}</td>
                        <td class="financial-amount">Rp {{ number_format($akunDalamKelompok->sum('saldo_akhir'), 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="account-grand-total">
                    <th>Jumlah Mutasi Periode</th>
                    <td class="financial-amount">Rp {{ number_format($totalDebit, 0, ',', '.') }}</td>
                    <td class="financial-amount">Rp {{ number_format($totalKredit, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<style>
    .financial-report { max-width:1100px;margin:18px auto 0;padding:24px;background:#fff;border:1px solid #111;color:#111; }
    .financial-heading { text-align:center;margin-bottom:12px; }
    .financial-heading h2,.financial-heading h3,.financial-heading p { margin:0 0 4px;font-weight:600;color:#111; }
    .financial-heading h2 { font-size:19px; }
    .financial-heading h3 { font-size:17px; }
    .financial-heading p { font-size:14px; }
    .cash-summary-table,.financial-table { width:100%;border-collapse:collapse; }
    .cash-summary-table { margin-bottom:12px; }
    .cash-summary-table th,.cash-summary-table td,.financial-table th,.financial-table td { border:1px solid #111;padding:7px 9px;color:#111; }
    .cash-summary-table th,.financial-table th { background:#fff;text-align:center;text-transform:none;letter-spacing:normal;font-weight:600; }
    .cash-summary-table td { text-align:right;font-weight:600; }
    .financial-table { table-layout:fixed; }
    .financial-table th:first-child { width:46%; }
    .financial-table th:nth-child(2),.financial-table th:nth-child(3),.financial-table th:nth-child(4) { width:18%; }
    .financial-table .account-section th { background:#38bdf8;text-align:left; }
    .financial-table .account-subtotal th,.financial-table .account-subtotal td { background:#f0f0f0;font-weight:600; }
    .financial-table .account-grand-total th,.financial-table .account-grand-total td { font-weight:700; }
    .financial-table .financial-amount { text-align:right;white-space:nowrap; }
    .financial-table .financial-empty { color:#64748b;font-style:italic; }
    @media (max-width:640px) {
        .financial-report { padding:12px; }
        .financial-table { min-width:720px; }
        .financial-table-wrap { overflow-x:auto; }
    }
</style>
@endsection
