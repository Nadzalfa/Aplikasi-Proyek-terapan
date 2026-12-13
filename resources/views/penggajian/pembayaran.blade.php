@extends('layouts.app') @section('title','Pembayaran Gaji') @section('content')
<div class="page-title"><h1>Pembayaran Gaji</h1></div>
<div class="card metric" style="margin-bottom14px"><div class="metric-label">Saldo Kas Tersedia</div><div class="metric-value">Rp {{ number_format($saldoKas,0,',','.') }}</div></div>
<p>Bendahara mencatat pembayaran aktual untuk guru yang sudah disetujui. Tindakan ini tidak menyetujui status penggajian; persetujuan hanya dilakukan Kepala Sekolah.</p>
<div class="card table-wrap"><table><thead><tr><th>Nama Pegawai/Guru</th><th>Periode</th><th>Total Gaji</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($detail as $item)<tr><td>{{ $item->pegawai?->nama ?? ('Data pegawai tidak ditemukan (ID: ' . $item->pegawai_id . ')') }}</td><td>{{ $item->periode->bulan }}/{{ $item->periode->tahun }}</td><td>Rp {{ number_format($item->total_gaji,0,',','.') }}</td><td><span class="badge badge-success">{{ $item->status }}</span></td><td><form method="POST" action="{{ route('pembayaran-penggajian.konfirmasi',$item) }}">@csrf<button class="btn btn-primary" @if($saldoKas<(float)$item->total_gaji) disabled @endif onclick="return confirm('Konfirmasi pembayaran guru ini?')">Bayar Guru Ini</button></form></td></tr>
@empty<tr><td colspan="5" class="empty">Tidak ada gaji yang disetujui</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $detail->links() }}</div>
@endsection
