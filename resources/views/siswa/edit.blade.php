@extends('layouts.app') @section('title','Edit Siswa') @section('content')
<div class="page-title"><h1>Edit Siswa</h1><a class="btn btn-secondary" href="{{ route('siswa.index') }}">Kembali</a></div>
<div class="card card-pad" x-data="{ jenjang: @js(old('jenjang',$siswa->jenjang ?? '')), kelas: @js(old('kelas',$siswa->kelas ?? '')), get daftarKelas() { if (this.jenjang === 'TK') return ['A','B']; if (this.jenjang === 'SD') return ['1','2','3','4','5','6']; if (this.jenjang === 'SMP' || this.jenjang === 'SMA') return ['1','2','3']; return []; } }">
<form method="POST" action="{{ route('siswa.update',$siswa) }}">@csrf @method('PUT')
<div class="form-grid">
<label class="field">NIS<input name="nis" value="{{ old('nis',$siswa->nis) }}" required></label><label class="field">Nama Lengkap<input name="nama" value="{{ old('nama',$siswa->nama) }}" required></label>
<label class="field">Jenjang Pendidikan<select name="jenjang" x-model="jenjang" @change="kelas=''" required><option value="">Pilih jenjang</option>@foreach(['TK','SD','SMP','SMA'] as $jenjang)<option value="{{ $jenjang }}" {{ old('jenjang',$siswa->jenjang) === $jenjang ? 'selected' : '' }}>{{ $jenjang }}</option>@endforeach</select></label>
<label class="field">Kelas<select name="kelas" x-model="kelas" required><option value="">Pilih kelas</option><template x-for="opsi in daftarKelas" :key="jenjang + '-' + opsi"><option :value="opsi" x-text="jenjang === 'TK' ? 'TK ' + opsi : opsi"></option></template></select></label><label class="field">Jenis Kelamin<select name="jenis_kelamin"><option {{ $siswa->jenis_kelamin==='Laki-laki'?'selected':'' }}>Laki-laki</option><option {{ $siswa->jenis_kelamin==='Perempuan'?'selected':'' }}>Perempuan</option></select></label>
<label class="field">Nama Wali<input name="nama_wali" value="{{ old('nama_wali',$siswa->nama_wali) }}"></label><label class="field">Nomor Telepon<input name="nomor_telepon" value="{{ old('nomor_telepon',$siswa->nomor_telepon) }}"></label>
<label class="field full">Alamat<textarea name="alamat">{{ old('alamat',$siswa->alamat) }}</textarea></label>
<label class="field">Status<select name="aktif"><option value="1" {{ $siswa->aktif?'selected':'' }}>Aktif</option><option value="0" {{ !$siswa->aktif?'selected':'' }}>Tidak Aktif</option></select></label>
</div><div style="margin-top16px"><button class="btn btn-primary">Simpan Perubahan</button></div></form></div>
@endsection
