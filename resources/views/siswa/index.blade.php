@extends('layouts.app') @section('title','Data Siswa') @section('content')
<div class="page-title"><h1>Data Siswa</h1>@role('Admin Keuangan')<a class="btn btn-primary" href="{{ route('siswa.create') }}">Tambah Siswa</a>@endrole</div>
@role('Admin Keuangan')
<div class="card card-pad" style="margin-bottom:14px">
    <div class="page-title" style="margin-bottom:12px">
        <div><strong>Impor Data Siswa</strong><div style="font-size:13px;color:#64748b;margin-top:4px">Gunakan template Excel. Kolom wajib: NIS, Nama, Jenjang, dan Kelas. Jenjang: SDLB, SMPLB, atau SMALB; kelas menyesuaikan jenjang. Kolom Periode Mulai dan Periode Selesai menggunakan format YYYY-MM-DD. Isi NIS dan telepon sebagai teks agar angka nol di depan tidak hilang.</div></div>
        <a class="btn btn-secondary" href="{{ route('siswa.template') }}">Unduh Template</a>
    </div>
    <form method="POST" action="{{ route('siswa.import') }}" enctype="multipart/form-data" class="filter-bar">
        @csrf
        <label class="field">File Excel<input type="file" name="file" accept=".xlsx,.xls" required></label>
        <button class="btn btn-primary" type="submit">Impor Siswa</button>
    </form>
</div>
@endrole
<div class="card table-wrap"><table>
<thead><tr><th>NIS</th><th>Nama</th><th>Jenjang</th><th>Kelas</th><th>Telepon</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody>
@forelse($siswa as $item)
<tr>
<td>{{ $item->nis }}</td>
<td>{{ $item->nama }}</td>
<td>{{ $item->jenjang ?? '-' }}</td>
<td>{{ $item->kelas ?? '-' }}</td>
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
