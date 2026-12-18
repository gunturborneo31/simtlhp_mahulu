{{--
    Daftar Kerugian Negara/Daerah Per Laporan BPK: grup per Sub Objek + baris Jumlah.
    "Nomor & Tgl LHP" digabung (rowspan) untuk temuan berurutan dengan LHP yang sama — di web maupun di Excel.
--}}
@php
    $kepalaKerugian = [
        'NO', 'NOMOR & TGL LHP', 'NAMA TEMUAN', 'RINCIAN TEMUAN (URAIAN RINGKAS)', 'OPD PENANGGUNG JAWAB', 'NAMA PAKET PEKERJAAN',
        'NILAI REKOMENDASI (Rp)', 'NILAI TINDAK LANJUT SESUAI (Rp)', 'SETOR (Rp)', 'SISA (Rp)', 'TGL SETOR', 'SEMESTER', 'BUKTI (EVIDENCE & KETERANGAN)',
    ];
    $jumlahKolom = count($kepalaKerugian);
    // Beberapa nilai dalam satu sel dipisah baris baru (web dan Excel).
    $daftar = fn ($nilai) => collect($nilai)->filter()->map(fn ($teks) => e($teks))->implode('<br>');
@endphp
<table class="w-full border-collapse text-xs">
    <thead>
        @include('laporan.tabel._judul', ['kolom' => $jumlahKolom])
        <tr>
            @foreach ($kepalaKerugian as $kepala)
                <th class="{{ $sel }}" style="{{ $gayaKepala }}">{{ $kepala }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($data['grup'] as $namaSubObjek => $grup)
            <tr><td class="{{ $sel }}" colspan="{{ $jumlahKolom }}" style="{{ $gayaGrup }}">{{ $namaSubObjek }}</td></tr>
            @foreach ($grup['baris'] as $baris)
                @php($lhp = $baris['lhp'])
                <tr>
                    <td class="{{ $sel }}" style="{{ $tengah }}">{{ $loop->iteration }}</td>
                    @if ($baris['rentang_lhp'] > 0)
                        <td class="{{ $sel }}" rowspan="{{ $baris['rentang_lhp'] }}" style="vertical-align:top">{{ $lhp->nomor_lhp }}<br>{{ $tanggal($lhp->tanggal_lhp) }}</td>
                    @endif
                    <td class="{{ $sel }}">{{ $baris['temuan']->judul_temuan }}</td>
                    <td class="{{ $sel }}">
                        @if ($baris['rincian']->count() > 1)
                            {!! $baris['rincian']->map(fn ($teks, $i) => ($i + 1).'. '.e($teks))->implode('<br>') !!}
                        @else
                            {{ $baris['rincian']->first() }}
                        @endif
                    </td>
                    <td class="{{ $sel }}">{!! $daftar($baris['opd']) !!}</td>
                    <td class="{{ $sel }}">{{ $baris['temuan']->paket_pekerjaan }}</td>
                    <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($baris['nilai']) }}</td>
                    <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($baris['tindak_lanjut']) }}</td>
                    <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($baris['setor']) }}</td>
                    <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($baris['sisa']) }}</td>
                    <td class="{{ $sel }}">{!! $daftar($baris['tanggal_setor']->map(fn ($tgl) => $tanggal($tgl))) !!}</td>
                    <td class="{{ $sel }}">{!! $daftar($baris['semester']) !!}</td>
                    <td class="{{ $sel }}">
                        @foreach ($baris['bukti'] as $berkas)
                            @if ($untukExcel)
                                {{ $berkas->file_name }}{{ $berkas->keterangan ? ' — '.$berkas->keterangan : '' }}@unless ($loop->last)<br>@endunless
                            @else
                                <div @class(['mt-1' => ! $loop->first])>
                                    <a href="{{ route('lhp-bpk-ri.berkas.unduh', $berkas->id) }}" class="text-sky-700 underline hover:text-sky-900">{{ $berkas->file_name }}</a>
                                    @if ($berkas->keterangan)
                                        <span class="block text-slate-500">{{ $berkas->keterangan }}</span>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </td>
                </tr>
            @endforeach
            <tr>
                <td class="{{ $sel }}" colspan="6" style="{{ $gayaJumlah }};text-align:center">Jumlah</td>
                @foreach (['nilai', 'tindak_lanjut', 'setor', 'sisa'] as $kunci)
                    <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $angka($grup['jumlah'][$kunci]) }}</td>
                @endforeach
                <td class="{{ $sel }}" colspan="3" style="{{ $gayaJumlah }}"></td>
            </tr>
        @empty
            <tr><td class="{{ $sel }}" colspan="{{ $jumlahKolom }}" style="{{ $tengah }}">--- Belum Ada Data ----</td></tr>
        @endforelse
    </tbody>
</table>
