@extends('layouts.app') @section('title','Pembayaran SPP') @section('content')
<div class="page-title">
    <h1>{{ auth()->user()->hasRole('Admin Keuangan') ? 'Pembayaran SPP' : 'Riwayat Pembayaran SPP' }}</h1>
    @role('Admin Keuangan')<a class="btn btn-primary" href="{{ route('pembayaran-spp.create') }}">Catat Pembayaran SPP</a>@endrole
</div>
<form class="filter-bar card card-pad" method="GET">
    <label class="field">Jenjang
        <select name="jenjang">
            <option value="">Semua jenjang</option>
            @foreach(['SDLB','SMPLB','SMALB'] as $jenjang)
                <option value="{{ $jenjang }}" {{ request('jenjang') === $jenjang ? 'selected' : '' }}>{{ $jenjang }}</option>
            @endforeach
        </select>
    </label>
    <label class="field">Siswa
        <select name="siswa_id">
            <option value="">Semua siswa</option>
            @foreach($siswa as $item)
                <option value="{{ $item->id }}" {{ request('siswa_id') == $item->id ? 'selected' : '' }}>{{ $item->nis }} - {{ $item->nama }}</option>
            @endforeach
        </select>
    </label>
    <label class="field">Dari<input type="date" name="dari" value="{{ request('dari') }}"></label>
    <label class="field">Sampai<input type="date" name="sampai" value="{{ request('sampai') }}"></label>
    <button class="btn btn-secondary">Filter</button>
</form>
<div class="card table-wrap">
    <table>
        <thead><tr><th>Tanggal</th><th>Nomor Transaksi</th><th>Jenjang</th><th>NIS</th><th>Nama Siswa</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($transaksi as $item)
            <tr>
                <td>{{ $item->tanggal->format('d/m/Y') }}</td>
                <td>{{ $item->nomor_transaksi }}</td>
                <td>{{ $item->jenjang ?? 'Belum diklasifikasikan' }}</td>
                <td>{{ $item->siswa->nis ?? '-' }}</td>
                <td>{{ $item->siswa->nama ?? '-' }}</td>
                <td>Rp {{ number_format($item->nominal,0,',','.') }}</td>
                <td><span class="badge {{ $item->dibatalkan_pada ? 'badge-danger' : 'badge-success' }}">{{ $item->dibatalkan_pada ? 'Dibatalkan' : 'Tercatat' }}</span></td>
                <td><a class="btn btn-secondary" href="{{ route('kas-masuk.show',$item) }}">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty">Belum ada transaksi pembayaran SPP</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $transaksi->links() }}</div>
@endsection
