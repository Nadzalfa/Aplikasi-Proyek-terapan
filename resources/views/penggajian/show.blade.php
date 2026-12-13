@extends('layouts.app') @section('title','Rincian Penggajian') @section('content')
<div class="page-title"><h1>Penggajian {{ $periode->bulan }}/{{ $periode->tahun }}</h1><a class="btn btn-secondary" href="{{ route('penggajian.index') }}">Kembali</a></div>
<div class="grid-4"><div class="card metric"><div class="metric-label">Total Periode</div><div class="metric-value">Rp {{ number_format($periode->total_gaji,0,',','.') }}</div></div><div class="card metric"><div class="metric-label">Jumlah Pegawai</div><div class="metric-value">{{ $periode->detail->count() }}</div></div></div>
@if($periode->detail->contains('status', 'Draft'))
    <div class="card" style="margin-top:14px">
        <form id="bulk-ajuan-form" method="POST" action="{{ route('penggajian.ajukan-massal', $periode) }}">
            @csrf
            <div class="actions">
                <button class="btn btn-primary" onclick="return confirm('Ajukan gaji yang dipilih untuk persetujuan?')">Ajukan Pilihan</button>
                <button class="btn btn-secondary" name="semua" value="1" onclick="return confirm('Ajukan semua gaji Draft pada periode ini?')">Ajukan Semua</button>
            </div>
        </form>
    </div>
@endif
<div class="card table-wrap" style="margin-top:14px"><table><thead><tr><th><label><input type="checkbox" id="select-all-draft" aria-label="Pilih semua gaji Draft"> Pilih Semua</label></th><th>Nama Pegawai/Guru</th><th>Gaji Pokok</th><th>Transportasi</th><th>BPJS</th><th>Tunjangan Lain</th><th>Total Penghasilan</th><th>Status</th><th>Deteksi Anomali</th><th>Aksi / Slip</th></tr></thead><tbody>
@forelse($periode->detail as $item)
<tr>
    <td>@if($item->status==='Draft')<input class="draft-selection" type="checkbox" form="bulk-ajuan-form" name="detail_penggajian_ids[]" value="{{ $item->id }}" aria-label="Pilih gaji {{ $item->pegawai?->nama ?? $item->pegawai_id }}">@endif</td>
    <td>{{ $item->pegawai?->nama ?? ('Data pegawai tidak ditemukan (ID: ' . $item->pegawai_id . ')') }}</td>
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
@empty<tr><td colspan="10" class="empty">Tidak ada detail pegawai</td></tr>@endforelse</tbody></table></div>
<script>
document.getElementById('select-all-draft')?.addEventListener('change', function () {
    document.querySelectorAll('.draft-selection').forEach((checkbox) => {
        checkbox.checked = this.checked;
    });
});
</script>
@endsection
