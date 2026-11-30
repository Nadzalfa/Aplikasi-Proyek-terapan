@extends('layouts.app') @section('title','Log Aktivitas') @section('content')
<div class="page-title"><h1>Log Aktivitas</h1></div>
<div class="card table-wrap"><table><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Entitas</th><th>Deskripsi</th></tr></thead><tbody>
@forelse($log as $item)<tr><td>{{ $item->created_at->format('d/m/Y H:i') }}</td><td>{{ $item->pengguna->name ?? '-' }}</td><td>{{ $item->aksi }}</td><td>{{ $item->entitas }}</td><td>{{ $item->deskripsi }}</td></tr>
@empty<tr><td colspan="5" class="empty">Belum ada aktivitas</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $log->links() }}</div>
@endsection
