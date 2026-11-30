@extends('layouts.app')
@section('title','Jurnal Umum')
@section('content')
<div class="page-title"><h1>Jurnal Umum</h1>@role('Admin Keuangan')<a class="btn btn-primary" href="{{ route('jurnal.create') }}">Tambah Jurnal Manual</a>@endrole</div>
<form class="filter-bar card card-pad" method="GET"><label class="field">Dari<input type="date" name="dari" value="{{ request('dari') }}"></label><label class="field">Sampai<input type="date" name="sampai" value="{{ request('sampai') }}"></label><button class="btn btn-primary">Filter</button></form>
<div class="card table-wrap"><table><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Ref</th><th>Debet</th><th>Kredit</th></tr></thead><tbody>
@forelse($jurnal as $item)
    @foreach($item->detail as $index => $baris)
        <tr>
            @if($index === 0)
                <td rowspan="{{ $item->detail->count() }}">{{ $item->tanggal->format('d/m/Y') }}</td>
            @endif
            <td><a href="{{ route('jurnal.show',$item) }}">{{ $baris->akun->nama }}</a><br><small>{{ $item->keterangan }} · {{ $item->nomor_jurnal }}</small></td>
            <td>{{ $baris->akun->kode }}</td>
            <td>{{ (float) $baris->debit != 0 ? 'Rp ' . number_format($baris->debit,0,',','.') : '-' }}</td>
            <td>{{ (float) $baris->kredit != 0 ? 'Rp ' . number_format($baris->kredit,0,',','.') : '-' }}</td>
        </tr>
    @endforeach
    <tr>
        <th colspan="3">Total Jurnal</th>
        <th>{{ (float) $item->detail->sum('debit') != 0 ? 'Rp ' . number_format($item->detail->sum('debit'),0,',','.') : '-' }}</th>
        <th>{{ (float) $item->detail->sum('kredit') != 0 ? 'Rp ' . number_format($item->detail->sum('kredit'),0,',','.') : '-' }}</th>
    </tr>
@empty
    <tr><td colspan="5" class="empty">Belum ada jurnal</td></tr>
@endforelse
</tbody></table></div><div class="pagination">{{ $jurnal->links() }}</div>
@endsection
