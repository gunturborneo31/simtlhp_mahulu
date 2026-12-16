{{-- 1.4 Data Rekapitulasi 1 / DRTLHP per semester (manual p30). --}}
<table class="w-full border-collapse text-xs">
    <thead>
        @include('laporan.tabel._judul', ['kolom' => 14])
        @include('laporan.tabel._kepala-status', ['kolomAwal' => ['No.', 'Jenis Pengawasan / Objek Pemeriksaan']])
    </thead>
    <tbody>
        @foreach ($data['baris'] as $baris)
            <tr>
                <td class="{{ $sel }}" style="{{ $tengah }}">{{ $loop->iteration }}</td>
                <td class="{{ $sel }}">{{ $baris['jenis']->name }}</td>
                @include('laporan.tabel._sel-status', ['ringkas' => $baris['ringkas'], 'gaya' => ''])
            </tr>
        @endforeach
        <tr>
            <td class="{{ $sel }}" colspan="2" style="{{ $gayaJumlah }};text-align:center">TOTAL</td>
            @include('laporan.tabel._sel-status', ['ringkas' => $data['total'], 'gaya' => $gayaJumlah])
        </tr>
        @include('laporan.tabel._persentase', ['persentase' => $data['persentase'], 'kolomLabel' => 6])
    </tbody>
</table>
