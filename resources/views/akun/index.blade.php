@extends('layouts.app') @section('title','Daftar Akun') @section('content')
<div class="page-title"><h1>Daftar Akun (COA)</h1><a class="btn btn-primary" href="{{ route('akun.create') }}">Tambah Akun</a></div>
<div class="card table-wrap"><table><thead><tr><th>Kode</th><th>Nama Akun</th><th>Jenis</th><th>Posisi Normal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($akun as $item)<tr><td>{{ $item->kode }}</td><td>{{ $item->nama }}</td><td>{{ ucfirst($item->jenis) }}</td><td>{{ ucfirst($item->posisi_normal) }}</td><td><span class="badge {{ $item->aktif?'badge-success':'badge-danger' }}">{{ $item->aktif?'Aktif':'Tidak Aktif' }}</span></td><td><a class="btn btn-secondary" href="{{ route('akun.edit',$item) }}">Edit</a></td></tr>
@empty<tr><td colspan="6" class="empty">Belum ada akun</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $akun->links() }}</div>
@endsection
