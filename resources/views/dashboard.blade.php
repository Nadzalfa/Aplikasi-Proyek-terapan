@extends('layouts.app')
@section('title','Dashboard')
@section('content')
<div class="page-title"><div><h1>Ringkasan Keuangan</h1><small>Pembaruan dari data dan transaksi aktual</small></div></div>
@role('Admin Keuangan')
<section class="dashboard-section">
    <div class="section-heading"><span class="section-marker marker-master">Master Data</span><h2>Data Dasar</h2></div>
    <div class="grid-4">
        <a class="card metric dashboard-link" href="{{ route('siswa.index') }}"><div class="metric-label">Siswa Aktif</div><div class="metric-value">{{ $jumlahSiswa }}</div><div class="metric-action">Kelola Data Siswa</div></a>
        <a class="card metric dashboard-link" href="{{ route('pegawai.index') }}"><div class="metric-label">Guru/Pegawai Aktif</div><div class="metric-value">{{ $jumlahPegawai }}</div><div class="metric-action">Kelola Data Pegawai</div></a>
        <a class="card metric dashboard-link" href="{{ route('penggajian.index') }}"><div class="metric-label">Komponen Gaji Aktif</div><div class="metric-value">{{ $jumlahKomponenGaji }}</div><div class="metric-action">Kelola Gaji Pegawai</div></a>
        <a class="card metric dashboard-link" href="{{ route('sumber-dana.index') }}"><div class="metric-label">Sumber Dana Aktif</div><div class="metric-value">{{ $jumlahSumberDana }}</div><div class="metric-action">Kelola Dana BOS/Donatur</div></a>
    </div>
</section>
@endrole

@role('Pimpinan')
<section class="dashboard-section">
    <div class="section-heading"><span class="section-marker marker-master">Master Data</span><h2>Data Dasar</h2></div>
    <div class="grid-4">
        <div class="card metric"><div class="metric-label">Siswa Aktif</div><div class="metric-value">{{ $jumlahSiswa }}</div></div>
        <div class="card metric"><div class="metric-label">Guru/Pegawai Aktif</div><div class="metric-value">{{ $jumlahPegawai }}</div></div>
    </div>
</section>
@endrole

<section class="dashboard-section">
    <div class="section-heading"><span class="section-marker marker-transaksi">Transaksi</span><h2>Ringkasan Keuangan</h2></div>
<div class="grid-4">
    <div class="card metric"><div class="metric-label">Kas Masuk</div><div class="metric-value">Rp {{ number_format($kasMasuk,0,',','.') }}</div></div>
    <div class="card metric"><div class="metric-label">Kas Keluar</div><div class="metric-value">Rp {{ number_format($kasKeluar,0,',','.') }}</div></div>
    <div class="card metric"><div class="metric-label">Saldo Kas</div><div class="metric-value">Rp {{ number_format($saldoKas,0,',','.') }}</div></div>
</div>
<div class="two-col" style="margin-top:14px">
    <div class="card card-pad"><h3>Arus Kas</h3><canvas id="chartKas" height="150"></canvas></div>
    <div class="card card-pad">
        <h3>Penggajian Terbaru</h3>
        @forelse($penggajianTerbaru as $item)
            <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #edf1f3">
                <span>{{ $item->pegawai->nama }} - {{ $item->periode->bulan }}/{{ $item->periode->tahun }}</span>
                <span class="badge {{ $item->status==='Dibayarkan'?'badge-success':($item->status==='Ditolak'?'badge-danger':'badge-warning') }}">{{ $item->status }}</span>
            </div>
        @empty <div class="empty">Belum ada penggajian</div> @endforelse
    </div>
</div>
</section>
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
window.addEventListener('DOMContentLoaded',()=>{if(window.Chart){new Chart(document.getElementById('chartKas'),{type:'bar',data:{labels:['Kas Masuk','Kas Keluar','Saldo'],datasets:[{data:[{{ $kasMasuk }},{{ $kasKeluar }},{{ $saldoKas }}],backgroundColor:['#2f7d5b','#b64c4c','#1f5d86']}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}})}})
</script>
@endpush
@endsection
