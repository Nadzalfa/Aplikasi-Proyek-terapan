@extends('layouts.app') @section('title','Persetujuan Penggajian') @section('content')
<div class="page-title"><h1>Persetujuan Penggajian</h1></div>
<p>Pilih gaji yang akan disetujui, atau setujui seluruh gaji yang masih menunggu persetujuan.</p>
@if($detail->isNotEmpty())
    <div class="card" style="margin-bottom:14px">
        <form id="bulk-approval-form" method="POST" action="{{ route('persetujuan-penggajian.bulk') }}">
            @csrf
            <div class="actions">
                <button class="btn btn-success" onclick="return confirm('Setujui gaji yang dipilih?')">Setujui Pilihan</button>
                <button class="btn btn-primary" name="semua" value="1" onclick="return confirm('Setujui semua gaji yang menunggu persetujuan?')">Setujui Semua</button>
            </div>
        </form>
    </div>
@endif
<div class="card table-wrap"><table><thead><tr><th><label><input type="checkbox" id="select-all-pending" aria-label="Pilih semua penggajian yang menunggu"> Pilih Semua</label></th><th>Nama Pegawai/Guru</th><th>Periode</th><th>Total Gaji</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($detail as $item)<tr><td><input class="pending-selection" type="checkbox" form="bulk-approval-form" name="detail_penggajian_ids[]" value="{{ $item->id }}" aria-label="Pilih gaji {{ $item->pegawai?->nama ?? $item->pegawai_id }}"></td><td>{{ $item->pegawai?->nama ?? ('Data pegawai tidak ditemukan (ID: ' . $item->pegawai_id . ')') }}</td><td>{{ $item->periode->bulan }}/{{ $item->periode->tahun }}</td><td>Rp {{ number_format($item->total_gaji,0,',','.') }}</td><td><span class="badge badge-warning">{{ $item->status }}</span></td><td>
<div class="actions"><form method="POST" action="{{ route('persetujuan-penggajian.proses',$item) }}">@csrf<input type="hidden" name="keputusan" value="setujui"><button class="btn btn-success" onclick="return confirm('Setujui gaji pegawai ini?')">Setujui</button></form>
<form method="POST" action="{{ route('persetujuan-penggajian.proses',$item) }}">@csrf<input type="hidden" name="keputusan" value="tolak"><input class="field" name="alasan_penolakan" placeholder="Alasan penolakan" required style="min-width:180px"><button class="btn btn-danger">Tolak</button></form></div>
</td></tr>@empty<tr><td colspan="6" class="empty">Tidak ada penggajian untuk diproses</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $detail->links() }}</div>
<script>
document.getElementById('select-all-pending')?.addEventListener('change', function () {
    document.querySelectorAll('.pending-selection').forEach((checkbox) => {
        checkbox.checked = this.checked;
    });
});
</script>
@endsection
