@extends('layouts.app') @section('title','Tambah Siswa') @section('content')
<div class="page-title"><h1>Tambah Siswa</h1><a class="btn btn-secondary" href="{{ route('siswa.index') }}">Kembali</a></div>
<div class="card card-pad"><form method="POST" action="{{ route('siswa.store') }}" x-data="{ jenjang: @js(old('jenjang', '')), kelas: @js(old('kelas', '')), nominalSpp: @js($nominalSpp->get(old('jenjang', ''), '')), nominalSppByJenjang: @js($nominalSpp), kelasByJenjang: { 'SDLB': ['1', '2', '3', '4', '5', '6'], 'SMPLB': ['1', '2', '3'], 'SMALB': ['1', '2', '3'] } }">@csrf
<div class="form-grid">
<label class="field">NIS<input name="nis" value="{{ old('nis') }}" required></label><label class="field">Nama Lengkap<input name="nama" value="{{ old('nama') }}" required></label>
<label class="field">Jenjang<select name="jenjang" x-model="jenjang" @change="kelas = ''; nominalSpp = nominalSppByJenjang[jenjang] || ''" required><option value="">Pilih jenjang</option><option value="SDLB">SDLB</option><option value="SMPLB">SMPLB</option><option value="SMALB">SMALB</option></select></label>
<label class="field">Kelas<select name="kelas" x-model="kelas" :disabled="!jenjang" required><option value="">Pilih kelas</option><template x-for="pilihan in (kelasByJenjang[jenjang] || [])" :key="pilihan"><option :value="pilihan" x-text="pilihan"></option></template></select></label>
<label class="field">Nominal SPP per Bulan<input type="number" x-model="nominalSpp" min="1" step="0.01" placeholder="Atur nominal di halaman Pembayaran SPP" readonly><small>Nominal mengikuti jenjang dan pengaturan SPP.</small></label>
<label class="field">Periode Mulai<input type="date" name="periode_mulai" value="{{ old('periode_mulai', now()->startOfYear()->toDateString()) }}" required></label>
<label class="field">Periode Selesai<input type="date" name="periode_selesai" value="{{ old('periode_selesai', now()->addYear()->endOfYear()->toDateString()) }}" required></label>
<label class="field">Jenis Kelamin<select name="jenis_kelamin"><option value="">Pilih</option><option>Laki-laki</option><option>Perempuan</option></select></label>
<label class="field">Nama Wali<input name="nama_wali" value="{{ old('nama_wali') }}"></label><label class="field">Nomor Telepon<input type="tel" name="nomor_telepon" maxlength="15" pattern="[0-9]*" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 15)" value="{{ old('nomor_telepon') }}"></label>
<label class="field full">Alamat<textarea name="alamat">{{ old('alamat') }}</textarea></label>
</div><div style="margin-top16px"><button class="btn btn-primary">Simpan</button></div></form></div>
@endsection
