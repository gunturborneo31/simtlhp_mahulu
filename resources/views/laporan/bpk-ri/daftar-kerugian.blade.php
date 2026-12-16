{{-- Daftar Kerugian Negara/Daerah Per Laporan BPK (manual p44): grup per Sub Objek + baris Jumlah. --}}
<table class="w-full border-collapse text-xs">
    <thead>
        @include('laporan.tabel._judul', ['kolom' => 8])
        <tr>
            @foreach (['NO', 'NOMOR & TGL LHP', 'RINCIAN TEMUAN (URAIAN RINGKAS)', 'OPD PENANGGUNG JAWAB', 'NAMA PAKET PEKERJAAN', 'NILAI TEMUAN (Rp)', 'NILAI TINDAK LANJUT SESUAI (Rp)', 'SISA (Rp)'] as $kepala)
                <th class="{{ $sel }}" style="{{ $gayaKepala }}">{{ $kepala }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($data['grup'] as $namaSubObjek => $grup)
            <tr><td class="{{ $sel }}" colspan="8" style="{{ $gayaGrup }}">{{ $namaSubObjek }}</td></tr>
            @foreach ($grup['baris'] as $baris)
                @php($lhp = $baris['temuan']->subObjek->lhp)
                <tr>
                    <td class="{{ $sel }}" style="{{ $tengah }}">{{ $loop->iteration }}</td>
                    <td class="{{ $sel }}">{{ $lhp->nomor_lhp }}<br>{{ $tanggal($lhp->tanggal_lhp) }}</td>
                    <td class="{{ $sel }}">{{ $baris['temuan']->judul_temuan }}</td>
                    <td class="{{ $sel }}">{{ $lhp->opd?->nama }}</td>
                    <td class="{{ $sel }}">{{ $baris['temuan']->paket_pekerjaan }}</td>
                    <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($baris['nilai']) }}</td>
                    <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($baris['tindak_lanjut']) }}</td>
                    <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($baris['sisa']) }}</td>
                </tr>
            @endforeach
            <tr>
                <td class="{{ $sel }}" colspan="5" style="{{ $gayaJumlah }};text-align:center">Jumlah</td>
                <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $angka($grup['jumlah']['nilai']) }}</td>
                <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $angka($grup['jumlah']['tindak_lanjut']) }}</td>
                <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $angka($grup['jumlah']['sisa']) }}</td>
            </tr>
        @empty
            <tr><td class="{{ $sel }}" colspan="8" style="{{ $tengah }}">--- Belum Ada Data ----</td></tr>
        @endforelse
    </tbody>
</table>
