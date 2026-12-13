@extends('layouts.app') @section('title','Pembayaran SPP') @section('content')
<div class="page-title"><h1>Pembayaran SPP</h1></div>
@role('Admin Keuangan')
    <section class="dashboard-section">
        <div class="section-heading"><span class="section-marker marker-master">Pengaturan</span><h2>Nominal SPP per Jenjang</h2></div>
        <form class="card card-pad" method="POST" action="{{ route('data-spp.nominal.update') }}">
            @csrf
            <div class="form-grid">
                @foreach(['SDLB', 'SMPLB', 'SMALB'] as $jenjang)
                    <label class="field">SPP {{ $jenjang }} per Bulan
                        <input type="number" name="nominal_spp[{{ $jenjang }}]" min="1" step="0.01" value="{{ old('nominal_spp.' . $jenjang, $nominalSpp->get($jenjang, '')) }}" required>
                    </label>
                @endforeach
            </div>
            <div style="margin-top:16px"><button class="btn btn-primary">Simpan Nominal</button></div>
        </form>
    </section>
@endrole
@php
    $selectedSiswa = $siswa->firstWhere('id', request('siswa_id'));
    $siswaOptions = $siswa->map(fn ($item) => [
        'id' => (string) $item->id,
        'label' => $item->nis . ' - ' . $item->nama,
    ])->prepend(['id' => '', 'label' => 'Semua Siswa'])->values();
@endphp
<form class="filter-bar card card-pad" method="GET">
    <div
        class="field spp-student-picker"
        x-data="{
            open: false,
            search: '',
            selectedId: @js((string) request('siswa_id', '')),
            selectedLabel: @js($selectedSiswa ? $selectedSiswa->nis . ' - ' . $selectedSiswa->nama : 'Semua Siswa'),
            students: @js($siswaOptions)
        }"
        @click.outside="open = false"
    >
        <label for="spp-student-search">Siswa</label>
        <input
            id="spp-student-search"
            class="spp-student-picker-input"
            type="text"
            role="combobox"
            aria-autocomplete="list"
            aria-controls="spp-student-options"
            :aria-expanded="open.toString()"
            :value="open ? search : selectedLabel"
            placeholder="Cari berdasarkan NIS atau nama siswa"
            autocomplete="off"
            @focus="open = true; search = ''"
            @click="open = true; search = ''"
            @input="open = true; search = $event.target.value"
            @keydown.escape="open = false"
            @keydown.enter.prevent="
                const matches = students.filter(student => student.label.toLowerCase().includes(search.toLowerCase()));
                if (matches.length) {
                    selectedId = matches[0].id;
                    selectedLabel = matches[0].label;
                    open = false;
                    $nextTick(() => $el.closest('form').submit());
                }
            "
        >
        <input type="hidden" name="siswa_id" :value="selectedId">
        <div class="spp-student-picker-menu" id="spp-student-options" role="listbox" x-show="open" x-cloak>
            <template
                x-for="student in students.filter(student => student.label.toLowerCase().includes(search.toLowerCase()))"
                :key="student.id"
            >
                <button
                    class="spp-student-picker-option"
                    type="button"
                    role="option"
                    :aria-selected="(selectedId === student.id).toString()"
                    x-text="student.label"
                    @click="
                        selectedId = student.id;
                        selectedLabel = student.label;
                        search = '';
                        open = false;
                        $nextTick(() => $el.closest('form').submit());
                    "
                ></button>
            </template>
            <p class="spp-student-picker-empty" x-show="students.filter(student => student.label.toLowerCase().includes(search.toLowerCase())).length === 0">
                Siswa tidak ditemukan.
            </p>
        </div>
    </div>
    <label class="field">Jenjang<select name="jenjang"><option value="">Semua Jenjang</option>@foreach(['SDLB','SMPLB','SMALB'] as $jenjang)<option value="{{ $jenjang }}" {{ request('jenjang')===$jenjang?'selected':'' }}>{{ $jenjang }}</option>@endforeach</select></label>
    <button class="btn btn-primary">Filter</button>
</form>

<section class="dashboard-section">
    <div class="section-heading"><span class="section-marker marker-master">Data Siswa</span><h2>Riwayat Pembayaran SPP per Siswa</h2></div>
    <div class="card table-wrap">
        <table>
            <thead><tr><th>NIS</th><th>Nama Siswa</th><th>Jenjang</th><th>Kelas</th><th>SPP per Bulan</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($daftarSiswa as $item)
                    <tr>
                        <td>{{ $item->nis }}</td>
                        <td>{{ $item->nama }}</td>
                        <td>{{ $item->jenjang ?? '-' }}</td>
                        <td>{{ $item->kelas ?? '-' }}</td>
                        <td class="currency">{{ $item->nominal_spp ? 'Rp ' . number_format($item->nominal_spp,0,',','.') : '-' }}</td>
                        <td>
                            <a class="btn btn-secondary" href="{{ route('data-spp.show', $item) }}">Detail</a>
                            @role('Admin Keuangan')
                                @if($item->dapatBayarSpp())
                                    <a class="btn btn-primary" href="{!! route('kas-masuk.create', ['jenis_sumber' => 'SPP', 'siswa_id' => $item->id]) !!}">Bayar</a>
                                @else
                                    <button class="btn btn-primary" type="button" disabled title="Siswa belum memenuhi syarat pembayaran SPP.">Bayar</button>
                                @endif
                            @endrole
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada data siswa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $daftarSiswa->links() }}</div>
</section>
@endsection
