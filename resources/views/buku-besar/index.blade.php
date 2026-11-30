@extends('layouts.app') @section('title','Buku Besar') @section('content')
<div class="page-title"><h1>Buku Besar</h1></div>
<form class="filter-bar card card-pad" method="GET"><label class="field">Akun<select name="akun_id"><option value="">Pilih akun</option>@foreach($akun as $item)<option value="{{ $item->id }}" {{ request('akun_id')==$item->id?'selected':'' }}>{{ $item->kode }} - {{ $item->nama }}</option>@endforeach</select></label><label class="field">Dari<input type="date" name="dari" value="{{ request('dari') }}"></label><label class="field">Sampai<input type="date" name="sampai" value="{{ request('sampai') }}"></label><button class="btn btn-primary">Tampilkan</button></form>
@if($akunDipilih)<div class="card card-pad" style="margin-bottom14px"><strong>{{ $akunDipilih->kode }} - {{ $akunDipilih->nama }}</strong></div>@endif
<div class="card table-wrap"><table><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Debit</th><th>Kredit</th><th>Saldo Berjalan</th></tr></thead><tbody>
@forelse($baris as $item)<tr><td>{{ $item->jurnal->tanggal->format('d/m/Y') }}</td><td>{{ $item->jurnal->keterangan }}</td><td>{{ (float) $item->debit != 0 ? 'Rp ' . number_format($item->debit,0,',','.') : '-' }}</td><td>{{ (float) $item->kredit != 0 ? 'Rp ' . number_format($item->kredit,0,',','.') : '-' }}</td><td>{{ (float) $item->saldo_berjalan != 0 ? 'Rp ' . number_format($item->saldo_berjalan,0,',','.') : '-' }}</td></tr>
@empty<tr><td colspan="5" class="empty">Pilih akun untuk menampilkan buku besar</td></tr>@endforelse</tbody></table></div>
@endsection
