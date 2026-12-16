{{--
    Kepala tabel DRTLHP (Rekapitulasi 1 & 2): Temuan, Rekomendasi, dan 4 status tindak lanjut (Jumlah + Nilai).
    $kolomAwal: label kolom identitas sebelum Temuan (mis. ['No.', 'Jenis Pengawasan', 'Tahun']).
--}}
<tr>
    @foreach ($kolomAwal as $kepala)
        <th class="{{ $sel }}" rowspan="3" style="{{ $gayaKepala }}">{{ $kepala }}</th>
    @endforeach
    <th class="{{ $sel }}" colspan="2" rowspan="2" style="{{ $gayaKepala }}">Temuan</th>
    <th class="{{ $sel }}" colspan="2" rowspan="2" style="{{ $gayaKepala }}">Rekomendasi</th>
    <th class="{{ $sel }}" colspan="8" style="{{ $gayaKepala }}">Status Pemantauan Tindak Lanjut atas Rekomendasi</th>
</tr>
<tr>
    @foreach ($labelStatus as $label)
        <th class="{{ $sel }}" colspan="2" style="{{ $gayaKepala }}">{{ $label }}</th>
    @endforeach
</tr>
<tr>
    @for ($i = 0; $i < 6; $i++)
        <th class="{{ $sel }}" style="{{ $gayaKepala }}">Jumlah</th>
        <th class="{{ $sel }}" style="{{ $gayaKepala }}">Nilai</th>
    @endfor
</tr>
<tr>
    @for ($nomor = 1; $nomor <= count($kolomAwal) + 12; $nomor++)
        <th class="{{ $sel }}" style="{{ $gayaKepala }}">{{ $nomor }}</th>
    @endfor
</tr>
