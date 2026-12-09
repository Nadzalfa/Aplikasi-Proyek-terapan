@extends('layouts.app')
@section('title','Buku Besar')
@section('content')
<div class="page-title"><h1>Buku Besar</h1></div>
<form class="filter-bar card card-pad" method="GET">
    <label class="field">
        Akun
        <select name="akun_id">
            <option value="">Pilih akun</option>
            @foreach($akun as $item)
                <option value="{{ $item->id }}" {{ request('akun_id') == $item->id ? 'selected' : '' }}>
                    {{ $item->kode }} - {{ $item->nama }}
                </option>
            @endforeach
        </select>
    </label>
    <label class="field">Dari<input type="date" name="dari" value="{{ request('dari') }}"></label>
    <label class="field">Sampai<input type="date" name="sampai" value="{{ request('sampai') }}"></label>
    <button class="btn btn-primary">Tampilkan</button>
</form>

@if($akunDipilih)
    <section class="ledger-sheet">
        <header class="ledger-heading">
            <h2>SLB MINI BAKTI</h2>
            <h3>BUKU BESAR</h3>
            <p>{{ $periodeLaporan }}</p>
        </header>

        <div class="ledger-account-meta">
            <span><strong>No Akun:</strong> {{ $akunDipilih->kode }}</span>
            <span><strong>Nama Akun:</strong> {{ $akunDipilih->nama }}</span>
        </div>

        <div class="ledger-table-wrap">
            <table class="ledger-table">
                <colgroup>
                    <col style="width:10%">
                    <col style="width:20%">
                    <col style="width:10%">
                    <col style="width:16%">
                    <col style="width:16%">
                    <col style="width:14%">
                    <col style="width:14%">
                </colgroup>
                <thead>
                    <tr>
                        <th rowspan="2">Tanggal</th>
                        <th rowspan="2">Keterangan</th>
                        <th rowspan="2">Ref</th>
                        <th rowspan="2">Debit</th>
                        <th rowspan="2">Kredit</th>
                        <th colspan="2">Saldo</th>
                    </tr>
                    <tr>
                        <th>Debit</th>
                        <th>Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($baris as $item)
                        <tr>
                            <td class="ledger-date">
                                {{ $item->jurnal->tanggal->locale('id')->translatedFormat('M-y') }}
                            </td>
                            <td>{{ $item->keterangan_buku_besar }}</td>
                            <td class="ledger-ref">{{ $item->jurnal->nomor_jurnal }}</td>
                            <td class="ledger-amount">
                                {{ (float) $item->debit > 0 ? 'Rp ' . number_format($item->debit, 0, ',', '.') : '' }}
                            </td>
                            <td class="ledger-amount">
                                {{ (float) $item->kredit > 0 ? 'Rp ' . number_format($item->kredit, 0, ',', '.') : '' }}
                            </td>
                            <td class="ledger-amount">
                                {{ (float) $item->saldo_debit > 0 ? 'Rp ' . number_format($item->saldo_debit, 0, ',', '.') : '' }}
                            </td>
                            <td class="ledger-amount">
                                {{ (float) $item->saldo_kredit > 0 ? 'Rp ' . number_format($item->saldo_kredit, 0, ',', '.') : '' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="ledger-empty">Tidak ada transaksi pada periode ini</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@else
    <div class="card card-pad ledger-empty-state">Pilih akun untuk menampilkan buku besar</div>
@endif

<style>
    .ledger-sheet { max-width:1100px;margin:18px auto 0;padding:24px;background:#fff;border:1px solid #111;color:#111; }
    .ledger-heading { text-align:center; }
    .ledger-heading h2,.ledger-heading h3,.ledger-heading p { margin:0 0 5px;font-weight:400;color:#111; }
    .ledger-heading h2 { font-size:19px; }
    .ledger-heading h3 { font-size:17px; }
    .ledger-heading p { font-size:15px; }
    .ledger-account-meta { display:flex;justify-content:space-between;gap:12px;padding:8px 10px;border-top:1px solid #111;font-size:14px; }
    .ledger-table-wrap { max-width:100%;overflow-x:auto; }
    .ledger-table { width:100%;min-width:800px;table-layout:fixed;border-collapse:collapse;font-size:14px; }
    .ledger-table th,.ledger-table td { padding:7px 9px;border:1px solid #111;color:#111; }
    .ledger-table th { background:#fff;text-align:center;text-transform:none;letter-spacing:normal;font-size:14px;font-weight:500; }
    .ledger-table td { border-bottom:1px solid #111; }
    .ledger-table tbody tr:hover td { background:#fff; }
    .ledger-date,.ledger-ref { text-align:center; }
    .ledger-ref { overflow-wrap:anywhere; }
    .ledger-amount { text-align:right;white-space:nowrap; }
    .ledger-empty,.ledger-empty-state { text-align:center; }
    @media (max-width:640px) {
        .ledger-sheet { padding:12px; }
        .ledger-account-meta { flex-direction:column;gap:3px; }
    }
</style>
@endsection
