@extends('layouts.app') @section('title','Edit Siswa') @section('content')
<div class="page-title"><h1>Edit Siswa</h1><a class="btn btn-secondary" href="{{ route('siswa.index') }}">Kembali</a></div>
<div class="card card-pad"><form method="POST" action="{{ route('siswa.update',$siswa) }}" x-data="{ jenjang: @js(old('jenjang', $siswa->jenjang ?? '')), kelas: @js(old('kelas', $siswa->kelas ?? '')), kelasByJenjang: { 'TK': ['TK A', 'TK B'], 'SD': ['1', '2', '3', '4', '5', '6'], 'SMP': ['1', '2', '3'], 'SMA': ['1', '2', '3'] } }">@csrf @method('PUT')
<div class="form-grid">
<label class="field">NIS<input name="nis" value="{{ old('nis',$siswa->nis) }}" required></label><label class="field">Nama Lengkap<input name="nama" value="{{ old('nama',$siswa->nama) }}" required></label>
<label class="field">Jenjang<select name="jenjang" x-model="jenjang" @change="kelas = ''" required><option value="">Pilih jenjang</option><option value="TK">TK</option><option value="SD">SD</option><option value="SMP">SMP</option><option value="SMA">SMA</option></select></label>
<label class="field">Kelas<select name="kelas" x-model="kelas" :disabled="!jenjang" required><option value="">Pilih kelas</option><template x-for="pilihan in (kelasByJenjang[jenjang] || [])" :key="pilihan"><option :value="pilihan" x-text="pilihan"></option></template></select></label>
<label class="field">Jenis Kelamin<select name="jenis_kelamin"><option {{ $siswa->jenis_kelamin==='Laki-laki'?'selected':'' }}>Laki-laki</option><option {{ $siswa->jenis_kelamin==='Perempuan'?'selected':'' }}>Perempuan</option></select></label>
<label class="field">Nama Wali<input name="nama_wali" value="{{ old('nama_wali',$siswa->nama_wali) }}"></label><label class="field">Nomor Telepon<input type="tel" name="nomor_telepon" maxlength="15" pattern="[0-9]*" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 15)" value="{{ old('nomor_telepon',$siswa->nomor_telepon) }}"></label>
<label class="field full">Alamat<textarea name="alamat">{{ old('alamat',$siswa->alamat) }}</textarea></label>
<label class="field">Status<select name="aktif"><option value="1" {{ $siswa->aktif?'selected':'' }}>Aktif</option><option value="0" {{ !$siswa->aktif?'selected':'' }}>Tidak Aktif</option></select></label>
</div><div style="margin-top16px"><button class="btn btn-primary">Simpan Perubahan</button></div></form></div>
@endsection
