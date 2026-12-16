{{--
    1.7 Rekapitulasi TLHP SKPD (manual p33): per Jenis Pengawasan → per SKPD.
    Kolom Kode Temuan (kelompok → sub kelompok) dan Kode Rekomendasi dibentuk dari data Master.
    Kolom Tindak Lanjut = jumlah rekomendasi per Kategori; baris terakhir = jumlah seluruh Jenis Pengawasan.
--}}
@php
    $subTemuan = $data['kodeTemuan']->flatMap(fn (array $kelompok) => $kelompok['sub']);
    $jumlahSubTemuan = max(1, $subTemuan->count());
    $jumlahKodeRekomendasi = max(1, $data['kodeRekomendasi']->count());
    $kodeStatus = array_keys($data['total']['tindak_lanjut']);
    $totalKolom = 3 + $jumlahSubTemuan + 1 + $jumlahKodeRekomendasi + 1 + count($kodeStatus);
@endphp
<table class="w-full border-collapse text-xs">
    <thead>
        @include('laporan.tabel._judul', ['kolom' => $totalKolom])
        <tr>
            <th class="{{ $sel }}" rowspan="3" style="{{ $gayaKepala }}">NO</th>
            <th class="{{ $sel }}" rowspan="3" style="{{ $gayaKepala }}">OBYEK PEMERIKSAAN</th>
            <th class="{{ $sel }}" rowspan="3" style="{{ $gayaKepala }}">LHP</th>
            <th class="{{ $sel }}" colspan="{{ $jumlahSubTemuan }}" style="{{ $gayaKepala }}">KODE TEMUAN</th>
            <th class="{{ $sel }}" rowspan="3" style="{{ $gayaKepala }}">Jumlah Temuan</th>
            <th class="{{ $sel }}" colspan="{{ $jumlahKodeRekomendasi }}" rowspan="2" style="{{ $gayaKepala }}">KODE REKOMENDASI</th>
            <th class="{{ $sel }}" rowspan="3" style="{{ $gayaKepala }}">Jumlah Rekomendasi</th>
            <th class="{{ $sel }}" colspan="{{ count($kodeStatus) }}" rowspan="2" style="{{ $gayaKepala }}">TINDAK LANJUT</th>
        </tr>
        <tr>
            @forelse ($data['kodeTemuan'] as $kelompok)
                <th class="{{ $sel }}" colspan="{{ $kelompok['sub']->count() }}" style="{{ $gayaKepala }}">{{ strtoupper($kelompok['deskripsi']) }}</th>
            @empty
                <th class="{{ $sel }}" style="{{ $gayaKepala }}">-</th>
            @endforelse
        </tr>
        <tr>
            @forelse ($subTemuan as $kode => $deskripsi)
                <th class="{{ $sel }}" style="{{ $gayaKepala }}" title="{{ $deskripsi }}">{{ $kode }}</th>
            @empty
                <th class="{{ $sel }}" style="{{ $gayaKepala }}">-</th>
            @endforelse
            @forelse ($data['kodeRekomendasi'] as $kode)
                <th class="{{ $sel }}" style="{{ $gayaKepala }}">{{ $kode }}</th>
            @empty
                <th class="{{ $sel }}" style="{{ $gayaKepala }}">-</th>
            @endforelse
            @foreach ($kodeStatus as $kode)
                <th class="{{ $sel }}" style="{{ $gayaKepala }}" title="{{ $labelStatus[$kode] }}">{{ $kode }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($data['grup'] as $grup)
            <tr><td class="{{ $sel }}" colspan="{{ $totalKolom }}" style="{{ $gayaGrup }}">{{ $grup['jenis']->name }}</td></tr>

            @foreach ([...$grup['baris']->all(), ['total' => 'TOTAL', ...$grup['total']]] as $baris)
                @include('laporan.inspektorat._baris-rekapitulasi-skpd', ['nomor' => $loop->iteration])
            @endforeach
        @endforeach
        @php
            $baris = ['total' => 'JUMLAH SELURUH JENIS PENGAWASAN', ...$data['total']];
        @endphp
        @include('laporan.inspektorat._baris-rekapitulasi-skpd')
    </tbody>
</table>
