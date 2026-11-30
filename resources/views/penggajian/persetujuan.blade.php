@extends('layouts.app') @section('title','Persetujuan Penggajian') @section('content')
<div class="page-title"><h1>Persetujuan Penggajian</h1></div>
<p>Pengajuan dapat disetujui sekaligus. Penolakan tetap dilakukan per pegawai agar alasannya spesifik.</p>
@if($detail->count())
<div class="card card-pad">
    <form id="bulk-setujui" method="POST" action="{{ route('persetujuan-penggajian.bulk-setujui') }}">@csrf</form>
    <label><input id="pilih-semua-persetujuan" type="checkbox"> Pilih semua pengajuan di halaman ini</label>
    <button class="btn btn-success" type="submit" form="bulk-setujui" onclick="return confirm('Setujui semua pengajuan yang dipilih?')">Setujui yang Dipilih</button>
</div>
@endif
<div class="card table-wrap"><table><thead><tr>@if($detail->count())<th><input id="pilih-semua-persetujuan-tabel" type="checkbox" aria-label="Pilih semua pengajuan"></th>@endif<th>Nama Pegawai/Guru</th><th>Periode</th><th>Total Gaji</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($detail as $item)<tr>@if($detail->count())<td><input class="bulk-persetujuan-checkbox" type="checkbox" name="detail_ids[]" value="{{ $item->id }}" form="bulk-setujui" aria-label="Pilih pengajuan {{ $item->pegawai->nama }}"></td>@endif<td>{{ $item->pegawai->nama }}</td><td>{{ $item->periode->bulan }}/{{ $item->periode->tahun }}</td><td>Rp {{ number_format($item->total_gaji,0,',','.') }}</td><td><span class="badge badge-warning">{{ $item->status }}</span></td><td>
<div class="actions"><form method="POST" action="{{ route('persetujuan-penggajian.proses',$item) }}">@csrf<input type="hidden" name="keputusan" value="setujui"><button class="btn btn-success" onclick="return confirm('Setujui gaji pegawai ini?')">Setujui</button></form>
<form method="POST" action="{{ route('persetujuan-penggajian.proses',$item) }}">@csrf<input type="hidden" name="keputusan" value="tolak"><input class="field" name="alasan_penolakan" placeholder="Alasan penolakan" required style="min-width:180px"><button class="btn btn-danger">Tolak</button></form></div>
</td></tr>@empty<tr><td colspan="{{ $detail->count() ? 6 : 5 }}" class="empty">Tidak ada penggajian untuk diproses</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $detail->links() }}</div>
@if($detail->count())
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggles = [document.getElementById('pilih-semua-persetujuan'), document.getElementById('pilih-semua-persetujuan-tabel')].filter(Boolean);
    const checkboxes = Array.from(document.querySelectorAll('.bulk-persetujuan-checkbox'));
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
