@extends('layouts.app') @section('title','Persetujuan Penggajian') @section('content')
<div class="page-title"><h1>Persetujuan Penggajian</h1></div>
<p>Setiap keputusan hanya berlaku untuk satu guru.</p>
<div class="card table-wrap"><table><thead><tr><th>Nama Pegawai/Guru</th><th>Periode</th><th>Total Gaji</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($detail as $item)<tr><td>{{ $item->pegawai?->nama ?? ('Data pegawai tidak ditemukan (ID: ' . $item->pegawai_id . ')') }}</td><td>{{ $item->periode->bulan }}/{{ $item->periode->tahun }}</td><td>Rp {{ number_format($item->total_gaji,0,',','.') }}</td><td><span class="badge badge-warning">{{ $item->status }}</span></td><td>
<div class="actions"><form method="POST" action="{{ route('persetujuan-penggajian.proses',$item) }}">@csrf<input type="hidden" name="keputusan" value="setujui"><button class="btn btn-success" onclick="return confirm('Setujui gaji pegawai ini?')">Setujui</button></form>
<form method="POST" action="{{ route('persetujuan-penggajian.proses',$item) }}">@csrf<input type="hidden" name="keputusan" value="tolak"><input class="field" name="alasan_penolakan" placeholder="Alasan penolakan" required style="min-width:180px"><button class="btn btn-danger">Tolak</button></form></div>
</td></tr>@empty<tr><td colspan="5" class="empty">Tidak ada penggajian untuk diproses</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $detail->links() }}</div>
@endsection
