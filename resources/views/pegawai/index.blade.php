@extends('layouts.app') @section('title','Data Pegawai') @section('content')
<div class="page-title"><h1>Data Pegawai</h1>@role('Admin Keuangan')<a class="btn btn-primary" href="{{ route('pegawai.create') }}">Tambah Pegawai</a>@endrole</div>
@role('Admin Keuangan')
<div class="card card-pad" style="margin-bottom:14px">
    <div class="page-title" style="margin-bottom:12px">
        <div><strong>Impor Data Guru/Pegawai</strong><div style="font-size:13px;color:#64748b;margin-top:4px">Gunakan template Excel. Nama, Jabatan, dan Metode Pembayaran wajib. Jika Transfer, Nama Bank dan Nomor Rekening wajib. NIP dibuat otomatis.</div></div>
        <a class="btn btn-secondary" href="{{ route('pegawai.template') }}">Unduh Template</a>
    </div>
    <form method="POST" action="{{ route('pegawai.import') }}" enctype="multipart/form-data" class="filter-bar">
        @csrf
        <label class="field">File Excel<input type="file" name="file" accept=".xlsx,.xls" required></label>
        <button class="btn btn-primary" type="submit">Impor Guru/Pegawai</button>
    </form>
</div>
@endrole
<div class="card table-wrap"><table><thead><tr><th>NIP</th><th>Nama</th><th>Jabatan</th><th>Metode Pembayaran</th><th>Bank/Rekening</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($pegawai as $item)<tr><td>{{ $item->nip }}</td><td>{{ $item->nama }}</td><td>{{ $item->jabatan }}</td><td>{{ $item->metode_pembayaran ?? 'Cash' }}</td><td>{{ ($item->metode_pembayaran ?? 'Cash') === 'Transfer' ? (($item->nama_bank ?: '-') . ' / ' . ($item->nomor_rekening ?: '-')) : '-' }}</td><td><span class="badge {{ $item->aktif?'badge-success':'badge-danger' }}">{{ $item->aktif?'Aktif':'Tidak Aktif' }}</span></td><td class="actions"><a class="btn btn-secondary" href="{{ route('pegawai.show',$item) }}">Detail</a>@role('Admin Keuangan')<a class="btn btn-secondary" href="{{ route('pegawai.edit',$item) }}">Edit</a>@endrole</td></tr>
@empty<tr><td colspan="6" class="empty">Belum ada data pegawai</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $pegawai->links() }}</div>
@endsection
