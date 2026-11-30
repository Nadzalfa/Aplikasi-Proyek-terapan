@extends('layouts.app') @section('title','Detail Siswa') @section('content')
<div class="page-title"><h1>Detail Siswa</h1><a class="btn btn-secondary" href="{{ route('siswa.index') }}">Kembali</a></div>
<div class="card card-pad"><table><tbody><tr><th>NIS</th><td>{{ $siswa->nis }}</td></tr><tr><th>Nama</th><td>{{ $siswa->nama }}</td></tr><tr><th>Jenjang Pendidikan</th><td>{{ $siswa->jenjang ?? 'Belum diatur' }}</td></tr><tr><th>Kelas</th><td>{{ $siswa->kelas ? ($siswa->jenjang === 'TK' ? 'TK ' . $siswa->kelas : $siswa->kelas) : '-' }}</td></tr><tr><th>Wali</th><td>{{ $siswa->nama_wali ?? '-' }}</td></tr><tr><th>Telepon</th><td>{{ $siswa->nomor_telepon ?? '-' }}</td></tr><tr><th>Alamat</th><td>{{ $siswa->alamat ?? '-' }}</td></tr></tbody></table></div>
@endsection
