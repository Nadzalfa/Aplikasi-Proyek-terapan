@extends('layouts.app') @section('title',request('jenis_sumber')==='SPP'?'Riwayat Pembayaran SPP':'Kas Masuk') @section('content')
<div class="page-title"><h1>{{ request('jenis_sumber')==='SPP'?'Riwayat Pembayaran SPP':'Kas Masuk' }}</h1>@role('Admin Keuangan')<a class="btn btn-primary" href="{{ route('kas-masuk.create') }}">Tambah Transaksi</a>@endrole</div>
<form class="filter-bar card card-pad" method="GET">
<label class="field">Jenis<select name="jenis_sumber"><option value="">Semua</option>@foreach(['SPP','Dana BOS','Donatur'] as $jenis)<option {{ request('jenis_sumber')==$jenis?'selected':'' }}>{{ $jenis }}</option>@endforeach</select></label>
<label class="field">Dari<input type="date" name="dari" value="{{ request('dari') }}"></label><label class="field">Sampai<input type="date" name="sampai" value="{{ request('sampai') }}"></label><button class="btn btn-primary">Filter</button>
</form>
<div class="card table-wrap"><table><thead><tr><th>Nomor</th><th>Tanggal</th><th>Jenis</th><th>Sumber</th><th>Akun Pendapatan</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($kasMasuk as $item)
    @php($akunPendapatan = $item->jurnal?->detail->first(fn ($baris) => (float) $baris->kredit > 0)?->akun)
    <tr>
        <td>{{ $item->nomor_transaksi }}</td>
        <td>{{ $item->tanggal->format('d/m/Y') }}</td>
        <td>{{ $item->jenis_sumber }}</td>
        <td>{{ $item->jenis_sumber==='SPP'?($item->siswa->nama ?? '-'):$item->nama_sumber }}</td>
        <td>{{ $akunPendapatan ? $akunPendapatan->kode . ' - ' . $akunPendapatan->nama : 'Belum ada jurnal' }}</td>
        <td>Rp {{ number_format($item->nominal,0,',','.') }}</td>
        <td><span class="badge {{ $item->dibatalkan_pada?'badge-danger':'badge-success' }}">{{ $item->dibatalkan_pada?'Dibatalkan':'Aktif' }}</span></td>
        <td><a class="btn btn-secondary" href="{{ route('kas-masuk.show',$item) }}">Detail</a></td>
    </tr>
@empty<tr><td colspan="8" class="empty">Belum ada kas masuk</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $kasMasuk->links() }}</div>
@endsection
