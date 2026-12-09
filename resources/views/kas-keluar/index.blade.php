@extends('layouts.app') @section('title','Riwayat Kas Keluar') @section('content')
<div class="page-title"><h1>Riwayat Kas Keluar</h1></div>
<form class="filter-bar card card-pad" method="GET">
    <label class="field">Jenis Pengeluaran
        <select name="jenis_pengeluaran">
            <option value="">Semua Pengeluaran</option>
            <option value="Biaya Penggajian" {{ $jenisPengeluaran === 'Biaya Penggajian' ? 'selected' : '' }}>Biaya Penggajian</option>
        </select>
    </label>
    <label class="field">Dari<input type="date" name="dari" value="{{ request('dari') }}"></label>
    <label class="field">Sampai<input type="date" name="sampai" value="{{ request('sampai') }}"></label>
    <button class="btn btn-primary">Filter</button>
</form>
<div class="card table-wrap"><table><thead><tr><th>Nomor</th><th>Tanggal</th><th>Jenis Pengeluaran</th><th>Pegawai/Keterangan</th><th>Periode</th><th>Akun Beban</th><th>Nominal</th><th>Aksi</th></tr></thead><tbody>
@forelse($kasKeluar as $item)
    @php($akunBeban = $item->jurnal?->detail->first(fn ($baris) => (float) $baris->debit > 0)?->akun)
    <tr>
        <td>{{ $item->nomor_transaksi }}</td>
        <td>{{ $item->tanggal->format('d/m/Y') }}</td>
        <td>{{ $item->jenis_pengeluaran_label }}</td>
        <td>{{ $item->detailPenggajian?->pegawai?->nama ?? ($item->nama_perlengkapan ? $item->nama_perlengkapan . ' - ' . $item->nama_toko : $item->keterangan) }}</td>
        <td>{{ $item->periode ? $item->periode->bulan . '/' . $item->periode->tahun : '-' }}</td>
        <td>{{ $akunBeban ? $akunBeban->kode . ' - ' . $akunBeban->nama : '-' }}</td>
        <td>Rp {{ number_format($item->nominal,0,',','.') }}</td>
        <td><a class="btn btn-secondary" href="{{ route('kas-keluar.show',$item) }}">Detail</a></td>
    </tr>
@empty<tr><td colspan="8" class="empty">Belum ada kas keluar</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $kasKeluar->links() }}</div>
@endsection
