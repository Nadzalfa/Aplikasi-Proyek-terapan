<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIPEBAKTI')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @livewireStyles
</head>
<body x-data="{ sidebar: false }">
    <div class="app-shell">
        <aside class="sidebar" :class="{ 'open': sidebar }">
            <div class="brand">
                <img class="brand-logo" src="{{ asset('images/sipebakti-mark.jpg') }}" alt="">
                <div><strong>SIPEBAKTI</strong><small>Kas & Penggajian</small></div>
            </div>
            <nav class="nav">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
                @role('Admin Keuangan')
                    <div class="nav-heading">Master Data</div>
                    <a href="{{ route('siswa.index') }}" class="{{ request()->routeIs('siswa.*') ? 'active' : '' }}">Data Siswa</a>
                    <a href="{{ route('pegawai.index') }}" class="{{ request()->routeIs('pegawai.*') ? 'active' : '' }}">Data Guru</a>
                    <a href="{{ route('sumber-dana.index') }}" class="{{ request()->routeIs('sumber-dana.*') ? 'active' : '' }}">Sumber Dana</a>
                    <a href="{{ route('akun.index') }}" class="{{ request()->routeIs('akun.*') ? 'active' : '' }}">Daftar Akun (COA)</a>
                    <div class="nav-heading">Penerimaan</div>
                    <a href="{{ route('data-spp.index') }}" class="{{ request()->routeIs('data-spp.*') || (request()->routeIs('kas-masuk.create') && request('jenis_sumber') === 'SPP') ? 'active' : '' }}">Pembayaran SPP</a>
                    <a href="{{ route('kas-masuk.index') }}" class="{{ request()->routeIs('kas-masuk.*') ? 'active' : '' }}">Kas Masuk</a>
                    <div class="nav-heading">Pengeluaran</div>
                    <a href="{{ route('penggajian.index') }}" class="{{ request()->routeIs('penggajian.*') || request()->routeIs('komponen-gaji.*') ? 'active' : '' }}">Penggajian</a>
                    <a href="{{ route('pembayaran-penggajian.index') }}" class="{{ request()->routeIs('pembayaran-penggajian.*') ? 'active' : '' }}">Biaya Penggajian</a>
                    <a href="{{ route('kas-keluar.index') }}" class="{{ request()->routeIs('kas-keluar.*') ? 'active' : '' }}">Kas Keluar</a>
                    <div class="nav-heading">Laporan</div>
                    <a href="{{ route('jurnal.index') }}" class="{{ request()->routeIs('jurnal.*') ? 'active' : '' }}">Jurnal Umum</a>
                    <a href="{{ route('buku-besar.index') }}" class="{{ request()->routeIs('buku-besar.*') ? 'active' : '' }}">Buku Besar</a>
                    <a href="{{ route('laporan-keuangan.index') }}" class="{{ request()->routeIs('laporan-keuangan.*') ? 'active' : '' }}">Laporan Keuangan</a>
                @endrole
                @role('Pimpinan')
                    <div class="nav-heading">Master Data</div>
                    <a href="{{ route('siswa.index') }}" class="{{ request()->routeIs('siswa.*') ? 'active' : '' }}">Data Siswa</a>
                    <a href="{{ route('pegawai.index') }}" class="{{ request()->routeIs('pegawai.*') ? 'active' : '' }}">Data Guru</a>
                    <a href="{{ route('sumber-dana.index') }}" class="{{ request()->routeIs('sumber-dana.*') ? 'active' : '' }}">Sumber Dana</a>
                    <div class="nav-heading">Penerimaan</div>
                    <a href="{{ route('data-spp.index') }}" class="{{ request()->routeIs('data-spp.*') ? 'active' : '' }}">Pembayaran SPP</a>
                    <a href="{{ route('kas-masuk.index') }}" class="{{ request()->routeIs('kas-masuk.*') ? 'active' : '' }}">Riwayat Kas Masuk</a>
                    <div class="nav-heading">Pengeluaran</div>
                    <a href="{{ route('persetujuan-penggajian.index') }}" class="{{ request()->routeIs('persetujuan-penggajian.*') ? 'active' : '' }}">Persetujuan Penggajian</a>
                    <a href="{{ route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Penggajian']) }}">Biaya Penggajian</a>
                    <a href="{{ route('kas-keluar.index') }}" class="{{ request()->routeIs('kas-keluar.*') ? 'active' : '' }}">Riwayat Kas Keluar</a>
                    <div class="nav-heading">Laporan</div>
                    <a href="{{ route('jurnal.index') }}" class="{{ request()->routeIs('jurnal.*') ? 'active' : '' }}">Jurnal Umum</a>
                    <a href="{{ route('buku-besar.index') }}" class="{{ request()->routeIs('buku-besar.*') ? 'active' : '' }}">Buku Besar</a>
                    <a href="{{ route('laporan-keuangan.index') }}" class="{{ request()->routeIs('laporan-keuangan.*') ? 'active' : '' }}">Laporan Keuangan</a>
                @endrole
            </nav>
        </aside>
        <main class="main">
            <header class="topbar">
                <button class="btn btn-secondary mobile-menu" @click="sidebar = true">Menu</button>
                <strong>@yield('title', 'SIPEBAKTI')</strong>
                <div class="user-chip">
                    <div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                    <div>
                        <strong>{{ auth()->user()->name }}</strong>
                        <div style="font-size:12px;color:#7b8792">{{ auth()->user()->getRoleNames()->join(', ') }}</div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-secondary">Keluar</button>
                    </form>
                </div>
            </header>
            <div class="content">
                @if(session('berhasil'))<div class="alert alert-success">{{ session('berhasil') }}</div>@endif
                @if($errors->any())
                    <div class="alert alert-error">
                        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
    @livewireScripts
    @stack('scripts')
</body>
</html>
