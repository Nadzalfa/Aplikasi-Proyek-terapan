@extends('layouts.app')
@section('title', 'Pembayaran Gaji')
@section('content')
<div class="page-title"><h1>Pembayaran Gaji</h1></div>
<div class="card metric" style="margin-bottom:14px">
    <div class="metric-label">Saldo Kas Tersedia</div>
    <div class="metric-value">Rp {{ number_format($saldoKas, 0, ',', '.') }}</div>
</div>
<p>Daftar ini hanya menampilkan gaji yang sudah disetujui. Metode pembayaran mengikuti data guru/pegawai. Untuk transfer, unggah bukti pada baris pegawai yang dibayar.</p>

<form class="filter-bar card card-pad" method="GET">
    <label class="field">Filter Metode Pembayaran
        <select name="metode_pembayaran">
            <option value="" {{ $metodePembayaran === '' ? 'selected' : '' }}>Semua Metode</option>
            <option value="Cash" {{ $metodePembayaran === 'Cash' ? 'selected' : '' }}>Cash</option>
            <option value="Transfer" {{ $metodePembayaran === 'Transfer' ? 'selected' : '' }}>Transfer</option>
        </select>
    </label>
    <button class="btn btn-primary">Filter</button>
</form>

@php($adaCash = $detail->getCollection()->contains(fn ($item) => ($item->pegawai?->metode_pembayaran ?? 'Cash') === 'Cash'))
@if($adaCash)
    <div class="card bulk-payment-card">
        <form id="bulk-payment-form" method="POST" action="{{ route('pembayaran-penggajian.bulk') }}">
            @csrf
            <div class="bulk-payment-heading">
                <h2>Bayar Gaji Cash</h2>
                <p>Pembayaran massal hanya berlaku untuk guru/pegawai dengan metode Cash. Transfer dibayar satu per satu dengan bukti masing-masing.</p>
            </div>
            <div class="bulk-payment-actions">
                <button class="btn btn-primary" onclick="return confirm('Bayar gaji Cash yang dipilih?')">Bayar Pilihan</button>
            </div>
        </form>
    </div>
@endif

<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>@if($adaCash)<label><input type="checkbox" id="select-all-cash" aria-label="Pilih semua pembayaran Cash"> Pilih Cash</label>@endif</th>
                <th>Nama Pegawai/Guru</th>
                <th>Periode</th>
                <th>Total Gaji</th>
                <th>Metode Pembayaran</th>
                <th>Bukti Transfer</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($detail as $item)
                @php($metodePegawai = $item->pegawai?->metode_pembayaran ?? 'Cash')
                <tr>
                    <td>
                        @if($metodePegawai === 'Cash')
                            <input class="cash-selection" type="checkbox" form="bulk-payment-form" name="detail_penggajian_ids[]" value="{{ $item->id }}" aria-label="Pilih gaji Cash {{ $item->pegawai?->nama ?? $item->pegawai_id }}">
                        @endif
                    </td>
                    <td>{{ $item->pegawai?->nama ?? ('Data pegawai tidak ditemukan (ID: ' . $item->pegawai_id . ')') }}</td>
                    <td>{{ $item->periode->bulan }}/{{ $item->periode->tahun }}</td>
                    <td>Rp {{ number_format($item->total_gaji, 0, ',', '.') }}</td>
                    <td><span class="badge {{ $metodePegawai === 'Transfer' ? 'badge-warning' : 'badge-success' }}">{{ $metodePegawai }}</span></td>
                    <td>
                        @if($metodePegawai === 'Transfer')
                            <form id="transfer-payment-{{ $item->id }}" method="POST" action="{{ route('pembayaran-penggajian.konfirmasi', $item) }}" enctype="multipart/form-data">
                                @csrf
                                <label class="field">
                                    <span>Unggah bukti transfer pegawai ini</span>
                                    <input type="file" name="bukti_pembayaran" accept=".jpg,.jpeg,.png,.pdf" required>
                                    <small>JPG, PNG, atau PDF; maksimal 5 MB.</small>
                                </label>
                            </form>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if($metodePegawai === 'Transfer')
                            <button class="btn btn-primary" type="submit" form="transfer-payment-{{ $item->id }}" @if($saldoKas < (float) $item->total_gaji) disabled @endif onclick="return confirm('Konfirmasi pembayaran transfer untuk {{ $item->pegawai?->nama ?? 'pegawai ini' }}?')">Bayar Guru Ini</button>
                        @else
                            <form id="cash-payment-{{ $item->id }}" method="POST" action="{{ route('pembayaran-penggajian.konfirmasi', $item) }}">
                                @csrf
                            </form>
                            <button class="btn btn-primary" type="submit" form="cash-payment-{{ $item->id }}" @if($saldoKas < (float) $item->total_gaji) disabled @endif onclick="return confirm('Konfirmasi pembayaran Cash untuk {{ $item->pegawai?->nama ?? 'pegawai ini' }}?')">Bayar Guru Ini</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Tidak ada guru/pegawai yang menunggu pembayaran dengan filter ini</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $detail->links() }}</div>
<script>
document.getElementById('select-all-cash')?.addEventListener('change', function () {
    document.querySelectorAll('.cash-selection').forEach((checkbox) => {
        checkbox.checked = this.checked;
    });
});
</script>
@endsection
