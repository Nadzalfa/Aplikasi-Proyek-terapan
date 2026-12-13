@extends('layouts.app') @section('title', $jenisTerpilih === 'SPP' ? 'Pembayaran SPP' : 'Transaksi Kas Masuk') @section('content')
<div class="page-title"><h1>{{ $jenisTerpilih === 'SPP' ? 'Pembayaran SPP' : 'Transaksi Kas Masuk' }}</h1><a class="btn btn-secondary" href="{{ $jenisTerpilih === 'SPP' ? route('data-spp.index') : route('kas-masuk.index') }}">Kembali</a></div>
<div class="card card-pad">
<form method="POST" action="{{ route('kas-masuk.store') }}" enctype="multipart/form-data"
    x-data="{
        jenis: @js(old('jenis_sumber', $jenisTerpilih)),
        metodePembayaran: @js(old('metode_pembayaran', 'Cash')),
        siswaId: @js((string) old('siswa_id', request('siswa_id', ''))),
        siswaQuery: '',
        openSiswa: false,
        siswaOptions: @js($siswa->map(fn ($item) => ['id' => (string) $item->id, 'label' => $item->nis . ' - ' . $item->nama . ' (' . $item->jenjang . ' ' . $item->kelas . ')'])->values()),
        nominalSpp: '',
        bulanSpp: [],
        periodeSpp: @js(old('periode_spp', request('periode_spp', ''))),
        requestedPeriodeSpp: @js(old('periode_spp', request('periode_spp', ''))),
        periodeSppTerkunci: false,
        errorSpp: '',
        infoUrl: @js(route('kas-masuk.spp-info', ['siswa' => '__SISWA__'])),
        filteredSiswa() {
            const query = this.siswaQuery.trim().toLowerCase();
            return query
                ? this.siswaOptions.filter(item => item.label.toLowerCase().includes(query))
                : this.siswaOptions;
        },
        bukaPilihanSiswa() {
            this.openSiswa = true;
            this.siswaQuery = '';
        },
        tutupPilihanSiswa() {
            this.openSiswa = false;
            const selected = this.siswaOptions.find(item => item.id === this.siswaId);
            this.siswaQuery = selected ? selected.label : '';
        },
        labelPeriodeSpp() {
            const bulan = this.bulanSpp.find(item => item.periode === this.periodeSpp);
            return bulan ? bulan.label : '';
        },
        pilihSiswaDariDaftar(item) {
            this.siswaId = item.id;
            this.siswaQuery = item.label;
            this.openSiswa = false;
            this.periodeSpp = '';
            this.requestedPeriodeSpp = '';
            this.periodeSppTerkunci = false;
            this.pilihSiswa();
        },
        async pilihSiswa() {
            this.nominalSpp = '';
            this.bulanSpp = [];
            this.errorSpp = '';
            if (!this.siswaId) return;
            try {
                const infoResponse = await fetch(this.infoUrl.replace('__SISWA__', encodeURIComponent(this.siswaId)), {headers: {'Accept': 'application/json'}});
                const info = await infoResponse.json();
                if (!infoResponse.ok) throw new Error(info.message || 'Data tagihan SPP tidak dapat dimuat.');
                this.nominalSpp = info.nominal_spp;
                this.bulanSpp = info.tagihan;
                const periodeDipilih = this.requestedPeriodeSpp || this.periodeSpp;
                if (this.bulanSpp.some(item => item.periode === periodeDipilih)) {
                    this.periodeSpp = periodeDipilih;
                    this.periodeSppTerkunci = Boolean(this.requestedPeriodeSpp);
                    this.requestedPeriodeSpp = '';
                } else {
                    this.periodeSpp = '';
                    this.periodeSppTerkunci = false;
                }
            } catch (error) {
                this.errorSpp = error.message;
            }
        }
    }"
    x-init="$nextTick(() => { tutupPilihanSiswa(); pilihSiswa(); })">
    @csrf
    <div class="form-grid">
        <label class="field">Jenis Sumber<select name="jenis_sumber" x-model="jenis" required><option value="SPP">SPP</option><option value="Dana BOS">Dana BOS</option><option value="Donatur">Donatur</option></select></label>
        <label class="field">Metode Pembayaran
            <select name="metode_pembayaran" x-model="metodePembayaran" required>
                <option value="Cash">Cash</option>
                <option value="Transfer">Transfer</option>
            </select>
        </label>
        <template x-if="metodePembayaran==='Transfer'">
            <label class="field">Bukti Transfer
                <input type="file" name="bukti_transfer" accept=".jpg,.jpeg,.png,.pdf" required>
                <small>Format JPG, PNG, atau PDF; maksimal 5 MB.</small>
            </label>
        </template>
        <template x-if="jenis==='SPP'">
            <div class="field">
                <label for="siswa-id" style="margin-top:8px">Pilih Siswa</label>
                <div class="student-combobox" @click.outside="tutupPilihanSiswa()">
                    <input
                        id="siswa-id"
                        type="search"
                        role="combobox"
                        autocomplete="off"
                        x-model="siswaQuery"
                        placeholder="Cari nama atau NIS siswa"
                        aria-haspopup="listbox"
                        :aria-expanded="openSiswa"
                        @focus="bukaPilihanSiswa()"
                        @input="openSiswa = true"
                        @keydown.escape.prevent="tutupPilihanSiswa()"
                        @keydown.down.prevent="openSiswa = true"
                        required>
                    <input type="hidden" name="siswa_id" x-model="siswaId">
                    <div class="student-options" x-show="openSiswa" role="listbox">
                        <template x-for="item in filteredSiswa()" :key="item.id">
                            <button type="button" role="option" @mousedown.prevent @click="pilihSiswaDariDaftar(item)" x-text="item.label"></button>
                        </template>
                        <div class="student-empty" x-show="filteredSiswa().length === 0">Siswa tidak ditemukan</div>
                    </div>
                </div>
                <small x-show="errorSpp" x-text="errorSpp" style="color:#b64c4c"></small>
            </div>
        </template>
        <template x-if="jenis!=='SPP'"><label class="field"><span x-text="jenis==='Dana BOS'?'Nama Sumber Dana BOS':'Nama Donatur'"></span><select name="sumber_dana_id" x-bind:required="jenis!=='SPP'"><option value="">Pilih sumber dana</option>@foreach($sumberDana as $item)<option value="{{ $item->id }}" data-jenis="{{ $item->jenis }}" {{ old('sumber_dana_id')==$item->id?'selected':'' }} x-bind:hidden="'{{ $item->jenis }}'!==jenis">{{ $item->nama }}</option>@endforeach</select></label></template>
        <template x-if="jenis==='SPP' && periodeSppTerkunci">
            <label class="field">Periode SPP
                <input type="text" :value="labelPeriodeSpp()" readonly>
                <input type="hidden" name="periode_spp" x-model="periodeSpp">
                <small>Bulan mengikuti tombol Bayar yang dipilih.</small>
            </label>
        </template>
        <template x-if="jenis==='SPP' && !periodeSppTerkunci">
            <label class="field">Bulan SPP
                <select name="periode_spp" x-model="periodeSpp" required>
                    <option value="">Pilih bulan SPP</option>
                    <template x-for="bulan in bulanSpp" :key="bulan.periode">
                        <option :value="bulan.periode" x-text="bulan.label"></option>
                    </template>
                </select>
                <small x-show="siswaId && !errorSpp && bulanSpp.length===0">Tidak ada bulan SPP yang dapat dibayar pada periode ini.</small>
            </label>
        </template>
        <label class="field">Tanggal Pembayaran<input type="date" name="tanggal" value="{{ old('tanggal',now()->toDateString()) }}" required></label>
        <template x-if="jenis==='SPP'"><label class="field">Nominal SPP<input type="number" name="nominal" min="1" step="0.01" x-model="nominalSpp" readonly required></label></template>
        <template x-if="jenis!=='SPP'"><label class="field">Nominal<input type="number" name="nominal" min="1" step="0.01" value="{{ old('nominal') }}" required></label></template>
        <label class="field full">Keterangan<textarea name="keterangan" maxlength="255" x-bind:required="jenis==='SPP'">{{ old('keterangan') }}</textarea></label>
    </div>
    <div style="margin-top16px"><button class="btn btn-primary" x-text="jenis==='SPP'?'Simpan Pembayaran SPP':'Simpan Transaksi'"></button></div>
</form></div>
@endsection
