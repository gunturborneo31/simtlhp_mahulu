{{-- DRTLHP BPK (manual p45): satu baris per Obyek Pemeriksaan untuk satu semester. --}}
<table class="w-full border-collapse text-xs">
    <thead>
        @include('laporan.tabel._judul', ['kolom' => 14])
        @include('laporan.tabel._kepala-status', ['kolomAwal' => ['No.', 'Objek Pemeriksaan'], 'labelStatus' => $labelStatusBpk])
    </thead>
    <tbody>
        @forelse ($data['baris'] as $baris)
            <tr>
                <td class="{{ $sel }}" style="{{ $tengah }}">{{ $loop->iteration }}</td>
                <td class="{{ $sel }}">{{ $baris['objek'] }}</td>
                @include('laporan.tabel._sel-status', ['ringkas' => $baris['ringkas'], 'gaya' => ''])
            </tr>
        @empty
            <tr><td class="{{ $sel }}" colspan="14" style="{{ $tengah }}">--- Belum Ada Data ----</td></tr>
        @endforelse
        <tr>
            <td class="{{ $sel }}" colspan="2" style="{{ $gayaJumlah }};text-align:center">TOTAL</td>
            @include('laporan.tabel._sel-status', ['ringkas' => $data['total'], 'gaya' => $gayaJumlah])
        </tr>
        @include('laporan.tabel._persentase', ['persentase' => $data['persentase'], 'kolomLabel' => 6])
    </tbody>
</table>
