{{-- 1.6 Temuan Kerugian Negara & Daerah (manual p32): nilai dipisah per Jenis Kerugian rekomendasi. --}}
<table class="w-full border-collapse text-xs">
    <thead>
        @include('laporan.tabel._judul', ['kolom' => 25])
        <tr>
            @foreach (['NO', 'JENIS PEMERIKSAAN', 'JUMLAH OBYEK PEMERIKSAAN', 'JUMLAH TEMUAN', 'NILAI TEMUAN', 'JUMLAH REKOMENDASI'] as $kepala)
                <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">{{ $kepala }}</th>
            @endforeach
            <th class="{{ $sel }}" colspan="3" style="{{ $gayaKepala }}">NILAI REKOMENDASI</th>
            @foreach (['SELESAI', 'DALAM PROSES', 'BELUM', 'TDDAS'] as $kepala)
                <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">JUMLAH {{ $kepala }}</th>
                <th class="{{ $sel }}" colspan="3" style="{{ $gayaKepala }}">NILAI {{ $kepala }}</th>
            @endforeach
        </tr>
        <tr>
            @for ($i = 0; $i < 5; $i++)
                @foreach (\App\Services\LaporanInspektorat::JENIS_KERUGIAN as $jenisKerugian)
                    <th class="{{ $sel }}" style="{{ $gayaKepala }}">KERUGIAN {{ strtoupper($jenisKerugian) }}</th>
                @endforeach
            @endfor
        </tr>
    </thead>
    <tbody>
        @foreach ($data['baris'] as $baris)
            <tr>
                <td class="{{ $sel }}" style="{{ $tengah }}">{{ $loop->iteration }}</td>
                <td class="{{ $sel }}">{{ $baris['jenis']->name }}</td>
                @include('laporan.tabel._sel-kerugian', ['ringkas' => $baris['ringkas'], 'gaya' => ''])
            </tr>
        @endforeach
        <tr>
            <td class="{{ $sel }}" colspan="2" style="{{ $gayaJumlah }};text-align:center">TOTAL</td>
            @include('laporan.tabel._sel-kerugian', ['ringkas' => $data['total'], 'gaya' => $gayaJumlah])
        </tr>
        <tr>
            <td class="{{ $sel }}" colspan="9" style="{{ $gayaJumlah }};text-align:center">PERSENTASE PENYELESAIAN</td>
            @foreach (['S', 'DP', 'B', 'TDDAS'] as $status)
                <td class="{{ $sel }}" style="{{ $gayaJumlah }};text-align:center">{{ $persen($data['persentase'][$status]) }}</td>
                @for ($kolom = 0; $kolom < 3; $kolom++)
                    <td class="{{ $sel }}" style="{{ $gayaJumlah }};text-align:center">-</td>
                @endfor
            @endforeach
        </tr>
    </tbody>
</table>
