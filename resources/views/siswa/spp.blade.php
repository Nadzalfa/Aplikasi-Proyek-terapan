@extends('layouts.app') @section('title','Pembayaran SPP') @section('content')
<div class="page-title"><h1>Pembayaran SPP</h1></div>
@role('Admin Keuangan')
    <section class="dashboard-section">
        <div class="section-heading"><span class="section-marker marker-master">Pengaturan</span><h2>Nominal SPP per Jenjang</h2></div>
        <form class="card card-pad" method="POST" action="{{ route('data-spp.nominal.update') }}">
            @csrf
            <div class="form-grid">
                @foreach(['SDLB', 'SMPLB', 'SMALB'] as $jenjang)
                    <label class="field">SPP {{ $jenjang }} per Bulan
                        <input type="number" name="nominal_spp[{{ $jenjang }}]" min="1" step="0.01" value="{{ old('nominal_spp.' . $jenjang, $nominalSpp->get($jenjang, '')) }}" required>
                    </label>
                @endforeach
            </div>
            <div style="margin-top:16px"><button class="btn btn-primary">Simpan Nominal</button></div>
        </form>
    </section>
@endrole
<form class="filter-bar card card-pad" method="GET">
    <label class="field">Siswa<select name="siswa_id" onchange="this.form.submit()"><option value="">Semua Siswa</option>@foreach($siswa as $item)<option value="{{ $item->id }}" {{ (string) request('siswa_id')===(string) $item->id?'selected':'' }}>{{ $item->nis }} - {{ $item->nama }}</option>@endforeach</select></label>
    <label class="field">Jenjang<select name="jenjang"><option value="">Semua Jenjang</option>@foreach(['SDLB','SMPLB','SMALB'] as $jenjang)<option value="{{ $jenjang }}" {{ request('jenjang')===$jenjang?'selected':'' }}>{{ $jenjang }}</option>@endforeach</select></label>
    <button class="btn btn-primary">Filter</button>
</form>

<section class="dashboard-section">
    <div class="section-heading"><span class="section-marker marker-master">Data Siswa</span><h2>Riwayat Pembayaran SPP per Siswa</h2></div>
    <div class="card table-wrap">
        <table>
            <thead><tr><th>NIS</th><th>Nama Siswa</th><th>Jenjang</th><th>Kelas</th><th>SPP per Bulan</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($daftarSiswa as $item)
                    <tr>
                        <td>{{ $item->nis }}</td>
                        <td>{{ $item->nama }}</td>
                        <td>{{ $item->jenjang ?? '-' }}</td>
                        <td>{{ $item->kelas ?? '-' }}</td>
                        <td class="currency">{{ $item->nominal_spp ? 'Rp ' . number_format($item->nominal_spp,0,',','.') : '-' }}</td>
                        <td>
                            <a class="btn btn-secondary" href="{{ route('data-spp.show', $item) }}">Detail</a>
                            @role('Admin Keuangan')
                                @if($item->dapatBayarSpp())
                                    <a class="btn btn-primary" href="{!! route('kas-masuk.create', ['jenis_sumber' => 'SPP', 'siswa_id' => $item->id]) !!}">Bayar</a>
                                @else
                                    <button class="btn btn-primary" type="button" disabled title="Siswa belum memenuhi syarat pembayaran SPP.">Bayar</button>
                                @endif
                            @endrole
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada data siswa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $daftarSiswa->links() }}</div>
</section>
@endsection
