@extends('layouts.app') @section('title','Rincian Penggajian') @section('content')
@php($adaDraft = $periode->detail->contains('status', 'Draft'))
<div class="page-title"><h1>Penggajian {{ $periode->bulan }}/{{ $periode->tahun }}</h1><a class="btn btn-secondary" href="{{ route('penggajian.index') }}">Kembali</a></div>
<div class="grid-4"><div class="card metric"><div class="metric-label">Total Periode</div><div class="metric-value">Rp {{ number_format($periode->total_gaji,0,',','.') }}</div></div><div class="card metric"><div class="metric-label">Jumlah Pegawai</div><div class="metric-value">{{ $periode->detail->count() }}</div></div></div>
@if($adaDraft)
<div class="card card-pad" style="margin-top:14px">
    <form id="bulk-ajukan" method="POST" action="{{ route('penggajian.bulk-ajukan') }}">@csrf</form>
    <label><input id="pilih-semua-draft" type="checkbox"> Pilih semua penggajian Draft</label>
    <button class="btn btn-primary" type="submit" form="bulk-ajukan" onclick="return confirm('Ajukan semua penggajian terpilih untuk persetujuan?')">Ajukan yang Dipilih</button>
</div>
@endif
<div class="card table-wrap" style="margin-top:14px"><table><thead><tr>@if($adaDraft)<th><input id="pilih-semua-draft-tabel" type="checkbox" aria-label="Pilih semua penggajian Draft"></th>@endif<th>Nama Pegawai/Guru</th><th>Gaji Pokok</th><th>Transportasi</th><th>BPJS</th><th>Tunjangan Lain</th><th>Total Penghasilan</th><th>Status</th><th>Deteksi Anomali</th><th>Aksi / Slip</th></tr></thead><tbody>
@forelse($periode->detail as $item)
<tr>
    @if($adaDraft)<td>@if($item->status==='Draft')<input class="bulk-ajukan-checkbox" type="checkbox" name="detail_ids[]" value="{{ $item->id }}" form="bulk-ajukan" aria-label="Pilih penggajian {{ $item->pegawai->nama }}">@endif</td>@endif
    <td>{{ $item->pegawai->nama }}</td>
    <td>Rp {{ number_format($item->gaji_pokok,0,',','.') }}</td>
    <td>Rp {{ number_format($item->tunjangan_transportasi,0,',','.') }}</td>
    <td>Rp {{ number_format($item->tunjangan_bpjs,0,',','.') }}</td>
    <td>Rp {{ number_format($item->tunjangan_lain,0,',','.') }}</td>
    <td>Rp {{ number_format($item->total_gaji,0,',','.') }}</td>
    <td><span class="badge {{ $item->status==='Dibayarkan' || $item->status==='Disetujui'?'badge-success':($item->status==='Ditolak'?'badge-danger':'badge-warning') }}">{{ $item->status }}</span>@if($item->alasan_penolakan)<div>{{ $item->alasan_penolakan }}</div>@endif</td>
    <td><span class="badge {{ $item->indikator_anomali?'badge-danger':'badge-success' }}">{{ $item->indikator_anomali?($item->keterangan_anomali ?? 'Perlu diperiksa'):'Normal' }}</span></td>
    <td>
        @if($item->status==='Draft')
            <form method="POST" action="{{ route('penggajian.ajukan',$item) }}">@csrf<button class="btn btn-primary" onclick="return confirm('Ajukan gaji ini untuk persetujuan?')">Ajukan</button></form>
        @elseif($item->status==='Ditolak')
            <a class="btn btn-primary" href="{{ route('penggajian.detail.edit',$item) }}">Perbaiki &amp; Ajukan Ulang</a>
        @elseif($item->slipGaji)
            <a class="btn btn-primary" href="{{ route('slip-gaji.pdf',$item->slipGaji) }}" target="_blank">Cetak Slip PDF</a>
        @elseif($item->status==='Menunggu Persetujuan')
            <span>Menunggu persetujuan</span>
        @elseif($item->status==='Disetujui')
            <div>
                <span class="badge badge-warning">Slip PDF tersedia setelah pembayaran</span>
                <a class="btn btn-secondary" href="{{ route('pembayaran-penggajian.index') }}">Buka Pembayaran Gaji</a>
            </div>
        @else
            <span>Belum tersedia</span>
        @endif
    </td>
</tr>
@empty<tr><td colspan="{{ $adaDraft ? 10 : 9 }}" class="empty">Tidak ada detail pegawai</td></tr>@endforelse</tbody></table></div>
@if($adaDraft)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggles = [document.getElementById('pilih-semua-draft'), document.getElementById('pilih-semua-draft-tabel')].filter(Boolean);
    const checkboxes = Array.from(document.querySelectorAll('.bulk-ajukan-checkbox'));
    toggles.forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            checkboxes.forEach(function (checkbox) { checkbox.checked = toggle.checked; });
            toggles.forEach(function (other) { other.checked = toggle.checked; });
        });
    });
    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            const semuaTerpilih = checkboxes.every(function (item) { return item.checked; });
            toggles.forEach(function (toggle) { toggle.checked = semuaTerpilih; });
        });
    });
});
</script>
@endpush
@endif
@endsection
