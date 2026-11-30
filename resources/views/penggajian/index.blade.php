@extends('layouts.app') @section('title','Penggajian') @section('content')
<div class="page-title"><h1>Penggajian</h1><a class="btn btn-primary" href="{{ route('penggajian.create') }}">Generate Gaji</a></div>
<p>Setiap baris adalah penggajian satu guru. Persetujuan dan pembayaran diproses terpisah; bulan/tahun hanya menunjukkan periode gaji.</p>
<div class="card table-wrap"><table><thead><tr><th>Nama Pegawai/Guru</th><th>Periode</th><th>Gaji Pokok</th><th>Tunjangan</th><th>Total Penghasilan</th><th>Status</th><th>Rincian</th></tr></thead><tbody>
@forelse($detail as $item)
    @php($badgeClass = $item->status === 'Dibayarkan' || $item->status === 'Disetujui' ? 'badge-success' : ($item->status === 'Ditolak' ? 'badge-danger' : 'badge-warning'))
    <tr>
        <td>{{ $item->pegawai->nama }}</td>
        <td>{{ $item->periode->bulan }}/{{ $item->periode->tahun }}</td>
        <td>Rp {{ number_format($item->gaji_pokok,0,',','.') }}</td>
        <td>Rp {{ number_format($item->tunjangan,0,',','.') }}</td>
        <td>Rp {{ number_format($item->total_gaji,0,',','.') }}</td>
        <td><span class="badge {{ $badgeClass }}">{{ $item->status }}</span></td>
        <td><a class="btn btn-secondary" href="{{ route('penggajian.show',$item->periode) }}">Rincian Periode</a></td>
    </tr>
@empty<tr><td colspan="7" class="empty">Belum ada penggajian</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $detail->links() }}</div>
@endsection
