{{-- Rekapitulasi Hasil Pemantauan TLHP BPK (manual p46): satu baris per Tahun Pemeriksaan. --}}
<table class="w-full border-collapse text-xs">
    <thead>
        @include('laporan.tabel._judul', ['kolom' => 13])
        @include('laporan.tabel._kepala-status', ['kolomAwal' => ['Tahun'], 'labelStatus' => $labelStatusBpk])
    </thead>
    <tbody>
        @forelse ($data['baris'] as $tahun => $ringkas)
            <tr>
                <td class="{{ $sel }}" style="{{ $tengah }}">{{ $tahun }}</td>
                @include('laporan.tabel._sel-status', ['ringkas' => $ringkas, 'gaya' => ''])
            </tr>
        @empty
            <tr><td class="{{ $sel }}" colspan="13" style="{{ $tengah }}">--- Belum Ada Data ----</td></tr>
        @endforelse
        <tr>
            <td class="{{ $sel }}" style="{{ $gayaJumlah }};text-align:center">TOTAL</td>
            @include('laporan.tabel._sel-status', ['ringkas' => $data['total'], 'gaya' => $gayaJumlah])
        </tr>
        @include('laporan.tabel._persentase', ['persentase' => $data['persentase'], 'kolomLabel' => 5])
    </tbody>
</table>
