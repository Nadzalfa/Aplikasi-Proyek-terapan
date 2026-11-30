@extends('layouts.app') @section('title','Generate Penggajian') @section('content')
<div class="page-title"><h1>Generate Penggajian</h1><a class="btn btn-secondary" href="{{ route('penggajian.index') }}">Kembali</a></div>
<div class="card card-pad"><form method="POST" action="{{ route('penggajian.store') }}">@csrf
<div class="form-grid"><label class="field">Bulan<select name="bulan" required>@for($i=1;$i<=12;$i++)<option value="{{ str_pad($i,2,'0',STR_PAD_LEFT) }}" {{ old('bulan',date('m'))==str_pad($i,2,'0',STR_PAD_LEFT)?'selected':'' }}>{{ str_pad($i,2,'0',STR_PAD_LEFT) }}</option>@endfor</select></label><label class="field">Tahun<input name="tahun" value="{{ old('tahun',date('Y')) }}" required></label></div><div style="margin-top16px"><button class="btn btn-primary" x-data x-on:click="$el.disabled=true;$el.form.submit()">Generate Gaji</button></div></form></div>
@endsection
