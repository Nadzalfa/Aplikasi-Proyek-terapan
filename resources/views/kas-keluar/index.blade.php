@extends('layouts.app') @section('title','Kas Keluar') @section('content')
<div class="page-title"><h1>Riwayat Kas Keluar</h1></div>
<div class="card table-wrap"><table><thead><tr><th>Nomor</th><th>Tanggal</th><th>Pegawai</th><th>Periode</th><th>Akun Beban</th><th>Nominal</th><th>Aksi</th></tr></thead><tbody>
@forelse($kasKeluar as $item)
    @php($akunBeban = $item->jurnal?->detail->first(fn ($baris) => (float) $baris->debit > 0)?->akun)
    <tr>
        <td>{{ $item->nomor_transaksi }}</td>
        <td>{{ $item->tanggal->format('d/m/Y') }}</td>
        <td>{{ $item->detailPenggajian?->pegawai?->nama ?? 'Rekap lama' }}</td>
        <td>{{ $item->periode?->bulan }}/{{ $item->periode?->tahun }}</td>
        <td>{{ $akunBeban ? $akunBeban->kode . ' - ' . $akunBeban->nama : 'Belum ada jurnal' }}</td>
        <td>Rp {{ number_format($item->nominal,0,',','.') }}</td>
        <td><a class="btn btn-secondary" href="{{ route('kas-keluar.show',$item) }}">Detail</a></td>
    </tr>
@empty<tr><td colspan="7" class="empty">Belum ada kas keluar</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $kasKeluar->links() }}</div>
@endsection
