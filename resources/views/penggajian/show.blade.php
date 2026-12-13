@extends('layouts.app') @section('title','Rincian Penggajian') @section('content')
<div class="page-title"><h1>Penggajian {{ $periode->bulan }}/{{ $periode->tahun }}</h1><a class="btn btn-secondary" href="{{ route('penggajian.index') }}">Kembali</a></div>
<div class="grid-4"><div class="card metric"><div class="metric-label">Total Periode</div><div class="metric-value">Rp {{ number_format($periode->total_gaji,0,',','.') }}</div></div><div class="card metric"><div class="metric-label">Jumlah Pegawai</div><div class="metric-value">{{ $periode->detail->count() }}</div></div></div>
<div class="card table-wrap" style="margin-top14px"><table><thead><tr><th>Nama Pegawai/Guru</th><th>Gaji Pokok</th><th>Transportasi</th><th>BPJS</th><th>Tunjangan Lain</th><th>Total Penghasilan</th><th>Status</th><th>Deteksi Anomali</th><th>Aksi / Slip</th></tr></thead><tbody>
@forelse($periode->detail as $item)
<tr>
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
@empty<tr><td colspan="9" class="empty">Tidak ada detail pegawai</td></tr>@endforelse</tbody></table></div>
@endsection
