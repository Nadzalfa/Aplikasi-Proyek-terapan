@extends('layouts.app')
@section('title', 'Riwayat Penggajian Pegawai')
@section('content')
<div class="page-title">
    <div>
        <h1>Riwayat Penggajian</h1>
        <small>{{ $pegawai?->nama ?? ('Data pegawai tidak ditemukan (ID: ' . $pegawaiId . ')') }}{{ $pegawai?->nip ? ' · ' . $pegawai->nip : '' }}</small>
    </div>
    <a class="btn btn-secondary" href="{{ route('penggajian.index', request()->query()) }}">Kembali</a>
</div>

<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Periode</th>
                <th>Gaji Pokok</th>
                <th>Transportasi</th>
                <th>BPJS</th>
                <th>Tunjangan Lain</th>
                <th>Total Penghasilan</th>
                <th>Status</th>
                <th>Metode Pembayaran</th>
                <th>Tanggal Pembayaran</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($riwayat as $item)
                @php($badgeClass = $item->status === 'Dibayarkan' || $item->status === 'Disetujui' ? 'badge-success' : ($item->status === 'Ditolak' ? 'badge-danger' : 'badge-warning'))
                <tr>
                    <td>{{ $item->periode->bulan }}/{{ $item->periode->tahun }}</td>
                    <td>Rp {{ number_format($item->gaji_pokok, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($item->tunjangan_transportasi, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($item->tunjangan_bpjs, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($item->tunjangan_lain, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($item->total_gaji, 0, ',', '.') }}</td>
                    <td>
                        <span class="badge {{ $badgeClass }}">{{ $item->status }}</span>
                        @if($item->status === 'Ditolak')
                            <div>{{ $item->alasan_penolakan ?: 'Alasan penolakan belum dicatat.' }}</div>
                        @endif
                    </td>
                    <td>{{ $item->kasKeluar?->metode_pembayaran ?? '-' }}</td>
                    <td>{{ $item->tanggal_pembayaran?->format('d/m/Y') ?? '-' }}</td>
                    <td>
                        @if($item->status === 'Ditolak')
                            <a class="btn btn-primary" href="{{ route('penggajian.detail.edit', $item) }}">Perbaiki &amp; Ajukan Ulang</a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="empty">Belum ada riwayat penggajian</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $riwayat->links() }}</div>
@endsection
