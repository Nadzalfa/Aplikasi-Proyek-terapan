@extends('layouts.app') @section('title','Data Siswa') @section('content')
<div class="page-title"><h1>Data Siswa</h1>@role('Admin Keuangan')<a class="btn btn-primary" href="{{ route('siswa.create') }}">Tambah Siswa</a>@endrole</div>
<div class="card table-wrap"><table>
<thead><tr><th>NIS</th><th>Nama</th><th>Jenjang</th><th>Kelas</th><th>Telepon</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody>
@forelse($siswa as $item)
<tr>
<td>{{ $item->nis }}</td>
<td>{{ $item->nama }}</td>
<td>{{ $item->jenjang ?? 'Belum diatur' }}</td>
<td>{{ $item->kelas ? ($item->jenjang === 'TK' ? 'TK ' . $item->kelas : $item->kelas) : '-' }}</td>
<td>{{ $item->nomor_telepon ?? '-' }}</td>
<td><span class="badge {{ $item->aktif?'badge-success':'badge-danger' }}">{{ $item->aktif?'Aktif':'Tidak Aktif' }}</span></td>
<td class="actions"><a class="btn btn-secondary" href="{{ route('siswa.show',$item) }}">Detail</a>@role('Admin Keuangan')<a class="btn btn-secondary" href="{{ route('siswa.edit',$item) }}">Edit</a>@endrole</td>
</tr>
@empty
<tr><td colspan="7" class="empty">Belum ada data siswa</td></tr>
@endforelse
</tbody>
</table></div>
<div class="pagination">{{ $siswa->links() }}</div>
@endsection
