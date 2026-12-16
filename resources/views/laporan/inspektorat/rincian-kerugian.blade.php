{{-- 1.3 Rincian Kerugian (manual p29): grup per Jenis Pengawasan, satu baris per Penanggung Jawab (atau per TPGR bila temuan belum memiliki Penanggung Jawab). --}}
<table class="w-full border-collapse text-xs">
    <thead>
        @include('laporan.tabel._judul', ['kolom' => 20])
        <tr>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">NO</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">NOMOR &amp; TGL LHP</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">MASALAH DAN PELAKU (URAIAN RINGKAS)</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">NAMA OBJEK PEMERIKSAAN (SKPD)</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">NAMA TPGR</th>
            <th class="{{ $sel }}" colspan="4" style="{{ $gayaKepala }}">KERUGIAN KEPADA NEGARA</th>
            <th class="{{ $sel }}" colspan="4" style="{{ $gayaKepala }}">KERUGIAN KEPADA DAERAH</th>
            <th class="{{ $sel }}" colspan="4" style="{{ $gayaKepala }}">KERUGIAN KEPADA KAMPUNG</th>
            <th class="{{ $sel }}" colspan="3" style="{{ $gayaKepala }}">KERUGIAN KEPADA NEGARA + DAERAH + KAMPUNG</th>
        </tr>
        <tr>
            @foreach (\App\Services\LaporanInspektorat::JENIS_KERUGIAN as $jenisKerugian)
                @foreach (['NILAI (Rp)', 'DITARIK (Rp)', 'TGL STS', 'SISA (Rp)'] as $kepala)
                    <th class="{{ $sel }}" style="{{ $gayaKepala }}">{{ $kepala }}</th>
                @endforeach
            @endforeach
            @foreach (['NILAI (Rp)', 'DITARIK (Rp)', 'SISA (Rp)'] as $kepala)
                <th class="{{ $sel }}" style="{{ $gayaKepala }}">{{ $kepala }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($data['grup'] as $grup)
            <tr><td class="{{ $sel }}" colspan="20" style="{{ $gayaGrup }}">{{ $grup['jenis']->name }}</td></tr>

            @foreach ($grup['lhps'] as $item)
                @php($lhp = $item['lhp'])
                @php($rentang = max(1, $item['tpgr']->count()))
                @foreach ($item['tpgr']->isEmpty() ? [null] : $item['tpgr'] as $baris)
                    <tr>
                        @if ($loop->first)
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $tengah }}">{{ $loop->parent->iteration }}</td>
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}">{{ $lhp->nomor_lhp }}<br>{{ $tanggal($lhp->tanggal_lhp) }}</td>
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}"><b>{{ $item['temuan']->judul_temuan }}</b><br>{{ $item['temuan']->uraian_ringkas_penyebab }}</td>
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}">{{ $lhp->opd?->nama }}</td>
                        @endif
                        <td class="{{ $sel }}">{{ $baris['tpgr']->nama ?? '-' }}</td>
                        @foreach (\App\Services\LaporanInspektorat::JENIS_KERUGIAN as $jenisKerugian)
                            @php($cocok = $baris && $baris['jenis'] === $jenisKerugian)
                            <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($cocok ? $baris['tpgr']->nilai : 0) }}</td>
                            <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($cocok ? $baris['tpgr']->ditarik : 0) }}</td>
                            <td class="{{ $sel }}" style="{{ $tengah }}">{{ $cocok ? $tanggal($baris['tpgr']->tgl_sts) : '' }}</td>
                            <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($cocok ? $baris['tpgr']->sisa : 0) }}</td>
                        @endforeach
                        @foreach (['nilai', 'ditarik', 'sisa'] as $kunci)
                            <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($baris && $baris['jenis'] ? $baris['tpgr']->{$kunci} : 0) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach

            <tr>
                <td class="{{ $sel }}" colspan="5" style="{{ $gayaJumlah }};text-align:center">Jumlah</td>
                @foreach (\App\Services\LaporanInspektorat::JENIS_KERUGIAN as $jenisKerugian)
                    <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $angka($grup['jumlah'][$jenisKerugian]['nilai']) }}</td>
                    <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $angka($grup['jumlah'][$jenisKerugian]['ditarik']) }}</td>
                    <td class="{{ $sel }}" style="{{ $gayaJumlah }}"></td>
                    <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $angka($grup['jumlah'][$jenisKerugian]['sisa']) }}</td>
                @endforeach
                @foreach (['nilai', 'ditarik', 'sisa'] as $kunci)
                    <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $angka(collect($grup['jumlah'])->sum($kunci)) }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td class="{{ $sel }}" colspan="20" style="{{ $tengah }}">--- Belum Ada Data ----</td></tr>
        @endforelse
    </tbody>
</table>
