@extends('layouts.app') @section('title','Data Pegawai') @section('content')
<div class="page-title"><h1>Data Pegawai</h1>@role('Admin Keuangan')<a class="btn btn-primary" href="{{ route('pegawai.create') }}">Tambah Pegawai</a>@endrole</div>
<div class="card table-wrap"><table><thead><tr><th>NIP</th><th>Nama</th><th>Jabatan</th><th>Bank/Rekening</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($pegawai as $item)<tr><td>{{ $item->nip }}</td><td>{{ $item->nama }}</td><td>{{ $item->jabatan }}</td><td>{{ $item->nama_bank ?: '-' }} / {{ $item->nomor_rekening ?: '-' }}</td><td><span class="badge {{ $item->aktif?'badge-success':'badge-danger' }}">{{ $item->aktif?'Aktif':'Tidak Aktif' }}</span></td><td class="actions"><a class="btn btn-secondary" href="{{ route('pegawai.show',$item) }}">Detail</a>@role('Admin Keuangan')<a class="btn btn-secondary" href="{{ route('pegawai.edit',$item) }}">Edit</a>@endrole</td></tr>
@empty<tr><td colspan="6" class="empty">Belum ada data pegawai</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $pegawai->links() }}</div>
@endsection
