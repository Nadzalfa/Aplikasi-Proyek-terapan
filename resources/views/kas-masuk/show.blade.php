@extends('layouts.app') @section('title','Detail Kas Masuk') @section('content')
<div class="page-title"><h1>{{ $kasMasuk->nomor_transaksi }}</h1><a class="btn btn-secondary" href="{{ route('kas-masuk.index') }}">Kembali</a></div>
<div class="card card-pad"><table><tbody><tr><th>Tanggal</th><td>{{ $kasMasuk->tanggal->format('d/m/Y') }}</td></tr><tr><th>Jenis</th><td>{{ $kasMasuk->jenis_sumber }}</td></tr><tr><th>Sumber</th><td>{{ $kasMasuk->jenis_sumber==='SPP'?($kasMasuk->siswa->nama ?? '-'):($kasMasuk->nama_sumber ?? '-') }}</td></tr><tr><th>Jenjang</th><td>{{ $kasMasuk->jenjang ?? '-' }}</td></tr><tr><th>Nominal</th><td>Rp {{ number_format($kasMasuk->nominal,0,',','.') }}</td></tr><tr><th>Keterangan</th><td>{{ $kasMasuk->keterangan ?? '-' }}</td></tr></tbody></table></div>
@endsection
