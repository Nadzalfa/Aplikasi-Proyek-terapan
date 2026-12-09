@extends('layouts.app')
@section('title','Jurnal Umum')
@section('content')
<div class="page-title">
    <h1>Jurnal Umum</h1>
    <a class="btn btn-primary" href="{{ route('jurnal.pdf', request()->only(['dari', 'sampai'])) }}">Unduh PDF</a>
</div>
<form class="filter-bar card card-pad" method="GET">
    <label class="field">Dari<input type="date" name="dari" value="{{ request('dari') }}"></label>
    <label class="field">Sampai<input type="date" name="sampai" value="{{ request('sampai') }}"></label>
    <button class="btn btn-primary">Filter</button>
</form>

<section class="journal-sheet">
    <header class="journal-heading">
        <h2>SIPEBAKTI</h2>
        <h3>Jurnal Umum</h3>
        <p>{{ $periodeLaporan }}</p>
    </header>
    <div class="journal-page-number">Halaman: {{ $jurnal->currentPage() }}</div>
    <div class="journal-table-wrap">
        <table class="journal-table">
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
                            <td class="journal-date">
                                {{ $tanggalTerakhir === $tanggalSaatIni ? '' : $item->tanggal->format('j') }}
                            </td>
                            <td class="journal-account {{ (float) $baris->kredit > 0 ? 'journal-credit' : '' }}">
                                <a href="{{ route('jurnal.show', $item) }}">{{ $baris->akun->nama }}</a>
                            </td>
                            <td class="journal-ref">{{ $baris->akun->kode }}</td>
                            <td class="journal-amount">
                                {{ (float) $baris->debit > 0 ? number_format($baris->debit, 0, ',', '.') : '' }}
                            </td>
                            <td class="journal-amount">
                                {{ (float) $baris->kredit > 0 ? number_format($baris->kredit, 0, ',', '.') : '' }}
                            </td>
                        </tr>
                        @php($tanggalTerakhir = $tanggalSaatIni)
                    @endforeach
                @empty
                    <tr><td colspan="5" class="empty">Belum ada jurnal</td></tr>
                @endforelse
                @if($jurnal->count())
                    <tr class="journal-total">
                        <td colspan="3">Jumlah</td>
                        <td class="journal-amount">{{ number_format($totalDebit, 0, ',', '.') }}</td>
                        <td class="journal-amount">{{ number_format($totalKredit, 0, ',', '.') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</section>
<div class="pagination">{{ $jurnal->links() }}</div>

<style>
    .journal-sheet { max-width:1100px;margin:18px auto 0;padding:24px;background:#fff;border:1px solid #111;color:#111; }
    .journal-heading { text-align:center; }
    .journal-heading h2,.journal-heading h3,.journal-heading p { margin:0 0 5px;font-weight:400;color:#111; }
    .journal-heading h2 { font-size:21px; }
    .journal-heading h3 { font-size:19px; }
    .journal-heading p { font-size:16px; }
    .journal-page-number { text-align:right;margin:4px 0 6px;font-size:15px; }
    .journal-table-wrap { max-width:100%;overflow-x:auto; }
    .journal-table { width:100%;table-layout:fixed;border-collapse:collapse;font-size:15px; }
    .journal-table th,.journal-table td { padding:6px 10px;border:1px solid #111;color:#111; }
    .journal-table th { background:#fff;text-align:center;text-transform:none;letter-spacing:normal;font-size:15px;font-weight:500; }
    .journal-table td { border-bottom:1px solid #111; }
    .journal-table tbody tr:hover td { background:#fff; }
    .journal-table th:nth-child(1) { width:10%; }
    .journal-table th:nth-child(2) { width:40%; }
    .journal-table th:nth-child(3) { width:12%; }
    .journal-table th:nth-child(4),.journal-table th:nth-child(5) { width:19%; }
    .journal-date,.journal-ref { text-align:center; }
    .journal-account a { color:#111;text-decoration:none; }
    .journal-account small { display:block;margin-top:2px;color:#59636e;font-size:11px; }
    .journal-account.journal-credit { padding-left:28px; }
    .journal-amount { text-align:right;white-space:nowrap; }
    .journal-total td { font-weight:700;text-align:center; }
    .journal-total .journal-amount { text-align:right; }
    @media (max-width:640px) {
        .journal-sheet { padding:12px; }
        .journal-table { min-width:640px; }
    }
</style>
@endsection
