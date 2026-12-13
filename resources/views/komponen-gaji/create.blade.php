@extends('layouts.app') @section('title','Tambah Komponen Gaji') @section('content')
<div class="page-title"><h1>Tambah Komponen Gaji</h1><a class="btn btn-secondary" href="{{ route('penggajian.index') }}">Kembali</a></div>
@error('pegawai_id')<div class="alert alert-error">{{ $message }}</div>@enderror
@if($pegawai->isEmpty())
    <div class="card card-pad">
        <p>Semua pegawai aktif sudah memiliki komponen gaji aktif.</p>
        <p>Edit komponen yang sudah ada atau nonaktifkan komponen sebelumnya untuk menambahkan yang baru.</p>
        <a class="btn btn-secondary" href="{{ route('penggajian.index') }}">Kembali ke Penggajian</a>
    </div>
@else
<div class="card card-pad"><form method="POST" action="{{ route('komponen-gaji.store') }}" x-data="{ periode: @js($pegawai->mapWithKeys(fn ($item) => [$item->id => ['mulai' => optional($item->periode_mulai)->toDateString(), 'selesai' => optional($item->periode_selesai)->toDateString()]])), pegawaiId: @js((string) old('pegawai_id', '')), berlakuMulai: @js(old('berlaku_mulai', now()->toDateString())), berlakuSelesai: @js(old('berlaku_selesai', '')), pilihPegawai() { const item = this.periode[this.pegawaiId]; if (item) { this.berlakuMulai = item.mulai || this.berlakuMulai; this.berlakuSelesai = item.selesai || ''; } } }" x-init="pilihPegawai()">@csrf
<div class="form-grid"><label class="field">Pegawai<select name="pegawai_id" x-model="pegawaiId" @change="pilihPegawai()" required><option value="">Pilih pegawai</option>@foreach($pegawai as $item)<option value="{{ $item->id }}">{{ $item->nip }} - {{ $item->nama }}</option>@endforeach</select></label><label class="field">Gaji Pokok<input type="number" name="gaji_pokok" min="0" value="{{ old('gaji_pokok') }}" required></label><label class="field">Tunjangan Transportasi<input type="number" name="tunjangan_transportasi" min="0" value="{{ old('tunjangan_transportasi',0) }}" required></label><label class="field">Tunjangan BPJS<input type="number" name="tunjangan_bpjs" min="0" value="{{ old('tunjangan_bpjs',0) }}" required></label><label class="field">Tunjangan Lainnya<input type="number" name="tunjangan_lain" min="0" value="{{ old('tunjangan_lain',0) }}" required></label><label class="field">Periode Mulai Pegawai<input type="date" name="berlaku_mulai" x-model="berlakuMulai" readonly required><small>Otomatis mengikuti periode pada data pegawai.</small></label><label class="field">Periode Selesai Pegawai<input type="date" name="berlaku_selesai" x-model="berlakuSelesai" readonly><small>Otomatis mengikuti periode pada data pegawai.</small></label></div><div style="margin-top16px"><button class="btn btn-primary">Simpan Komponen Gaji</button></div></form></div>
@endif
@endsection
