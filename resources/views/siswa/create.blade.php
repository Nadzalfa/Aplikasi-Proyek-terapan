@extends('layouts.app') @section('title','Tambah Siswa') @section('content')
<div class="page-title"><h1>Tambah Siswa</h1><a class="btn btn-secondary" href="{{ route('siswa.index') }}">Kembali</a></div>
<div class="card card-pad" x-data="{ jenjang: @js(old('jenjang','')), kelas: @js(old('kelas','')), get daftarKelas() { if (this.jenjang === 'TK') return ['A','B']; if (this.jenjang === 'SD') return ['1','2','3','4','5','6']; if (this.jenjang === 'SMP' || this.jenjang === 'SMA') return ['1','2','3']; return []; } }">
<form method="POST" action="{{ route('siswa.store') }}">@csrf
<div class="form-grid">
<label class="field">NIS<input name="nis" value="{{ old('nis') }}" required></label><label class="field">Nama Lengkap<input name="nama" value="{{ old('nama') }}" required></label>
<label class="field">Jenjang Pendidikan<select name="jenjang" x-model="jenjang" @change="kelas=''" required><option value="">Pilih jenjang</option>@foreach(['TK','SD','SMP','SMA'] as $jenjang)<option value="{{ $jenjang }}" {{ old('jenjang') === $jenjang ? 'selected' : '' }}>{{ $jenjang }}</option>@endforeach</select></label>
<label class="field">Kelas<select name="kelas" x-model="kelas" required><option value="">Pilih kelas</option><template x-for="opsi in daftarKelas" :key="jenjang + '-' + opsi"><option :value="opsi" x-text="jenjang === 'TK' ? 'TK ' + opsi : opsi"></option></template></select></label><label class="field">Jenis Kelamin<select name="jenis_kelamin"><option value="">Pilih</option><option>Laki-laki</option><option>Perempuan</option></select></label>
<label class="field">Nama Wali<input name="nama_wali" value="{{ old('nama_wali') }}"></label><label class="field">Nomor Telepon<input name="nomor_telepon" value="{{ old('nomor_telepon') }}"></label>
<label class="field full">Alamat<textarea name="alamat">{{ old('alamat') }}</textarea></label>
</div><div style="margin-top16px"><button class="btn btn-primary">Simpan</button></div></form></div>
@endsection
