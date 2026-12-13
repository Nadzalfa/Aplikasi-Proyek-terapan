@extends('layouts.app') @section('title','Perbaiki Penggajian') @section('content')
<div class="page-title"><h1>Perbaiki Penggajian</h1><a class="btn btn-secondary" href="{{ route('penggajian.show',$detail->periode) }}">Kembali</a></div>
<div class="card card-pad">
    <h2>{{ $detail->pegawai?->nama ?? ('Data pegawai tidak ditemukan (ID: ' . $detail->pegawai_id . ')') }}</h2>
    <p>Periode {{ $detail->periode->bulan }}/{{ $detail->periode->tahun }}</p>
    <div class="badge badge-danger">Alasan penolakan: {{ $detail->alasan_penolakan ?: 'Tidak ada alasan yang dicatat.' }}</div>
    <p>Periksa dan perbaiki nominal di bawah ini. Setelah disimpan, penggajian akan diajukan ulang kepada Kepala Sekolah untuk persetujuan.</p>
    <form method="POST" action="{{ route('penggajian.detail.update',$detail) }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <label class="field">Gaji Pokok
                <input type="number" name="gaji_pokok" value="{{ old('gaji_pokok',$detail->gaji_pokok) }}" min="0" step="0.01" required>
                @error('gaji_pokok')<small>{{ $message }}</small>@enderror
            </label>
            <label class="field">Tunjangan Transportasi
                <input type="number" name="tunjangan_transportasi" value="{{ old('tunjangan_transportasi',$detail->tunjangan_transportasi) }}" min="0" step="0.01" required>
                @error('tunjangan_transportasi')<small>{{ $message }}</small>@enderror
            </label>
            <label class="field">Tunjangan BPJS
                <input type="number" name="tunjangan_bpjs" value="{{ old('tunjangan_bpjs',$detail->tunjangan_bpjs) }}" min="0" step="0.01" required>
                @error('tunjangan_bpjs')<small>{{ $message }}</small>@enderror
            </label>
            <label class="field">Tunjangan Lainnya
                <input type="number" name="tunjangan_lain" value="{{ old('tunjangan_lain',$detail->tunjangan_lain) }}" min="0" step="0.01" required>
                @error('tunjangan_lain')<small>{{ $message }}</small>@enderror
            </label>
        </div>
        @error('penggajian')<p class="badge badge-danger">{{ $message }}</p>@enderror
        <div style="margin-top:16px"><button class="btn btn-primary">Simpan &amp; Ajukan Ulang</button></div>
    </form>
</div>
@endsection
