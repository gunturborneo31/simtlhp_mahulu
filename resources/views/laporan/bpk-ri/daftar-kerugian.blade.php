{{--
    Daftar Kerugian Negara/Daerah Per Laporan BPK: grup per Sub Objek, satu baris per paket pekerjaan, + baris Jumlah.
    "Nomor & Tgl LHP" digabung (rowspan) untuk temuan berurutan dengan LHP yang sama — di web maupun di Excel.
--}}
@php
    $kepalaKerugian = [
        'NO', 'NOMOR & TGL LHP', 'NAMA TEMUAN', 'OPD PENANGGUNG JAWAB', 'NAMA PAKET PEKERJAAN', 'NAMA PENYEDIA',
        'NILAI REKOMENDASI (Rp)', 'NILAI TINDAK LANJUT SESUAI (Rp)', 'SETOR (Rp)', 'SISA (Rp)', 'TGL SETOR', 'SEMESTER', 'BUKTI (EVIDENCE & KETERANGAN)',
    ];
    $jumlahKolom = count($kepalaKerugian);
    // Beberapa nilai dalam satu sel dipisah baris baru (web dan Excel).
    // Rupiah sampai sen; minus dalam kurung dan nol "-". Di Excel diatur lewat format kolom.
    $rupiah = fn ($nilai) => match (true) {
        $untukExcel => (float) $nilai,
        (float) $nilai == 0 => '-',
        default => ($nilai < 0 ? '(' : '').number_format(abs((float) $nilai), 2, ',', '.').($nilai < 0 ? ')' : ''),
    };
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
                @php($rentang = $baris['rincian']->count())
                @php($nomor = $loop->iteration)
                @foreach ($baris['rincian'] as $rincian)
                    <tr>
                        @if ($loop->first)
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $tengah }}">{{ $nomor }}</td>
                            @if ($baris['rentang_lhp'] > 0)
                                <td class="{{ $sel }}" rowspan="{{ $baris['rentang_lhp'] }}" style="vertical-align:top">{{ $lhp->nomor_lhp }}<br>{{ $tanggal($lhp->tanggal_lhp) }}</td>
                            @endif
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}">{{ $baris['temuan']->judul_temuan }}</td>
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}">{!! $daftar($baris['opd']) !!}</td>
                        @endif
                        <td class="{{ $sel }}">{!! $daftar($rincian['paket']) !!}</td>
                        <td class="{{ $sel }}">{!! $daftar($rincian['penyedia']) !!}</td>
                        @foreach (['nilai', 'tindak_lanjut', 'setor', 'sisa'] as $kunci)
                            <td class="{{ $sel }}" style="{{ $kanan }}">{{ $rupiah($rincian[$kunci]) }}</td>
                        @endforeach
                        <td class="{{ $sel }}">
                            @forelse ($rincian['cicilan'] as $setoran)
                                {{ $setoran->tanggal ? $tanggal($setoran->tanggal) : 'Tanpa tanggal' }}: Rp {{ number_format((float) $setoran->nilai, 2, ',', '.') }}@unless ($loop->last)<br>@endunless
                            @empty
                                {{ $rincian['tanggal_setor'] ? $tanggal($rincian['tanggal_setor']) : '' }}
                            @endforelse
                        </td>
                        <td class="{{ $sel }}">{!! $daftar(explode("\n", (string) $rincian['semester'])) !!}</td>
                        <td class="{{ $sel }}">
                            @foreach ($rincian['bukti']->concat($rincian['bukti_umum']) as $berkas)
                                @if ($untukExcel)
                                    {{ $berkas->file_name }}{{ $berkas->keterangan ? ' — '.$berkas->keterangan : '' }}@unless ($loop->last)<br>@endunless
                                @elseif (in_array($berkas->mime_type, ['image/jpeg', 'image/png'], true))
                                    <div @class(['mt-2 flex flex-col items-center gap-1' => ! $loop->first, 'flex flex-col items-center gap-1' => $loop->first])>
                                        <div class="group relative w-28 max-w-full">
                                            <img src="{{ route('lhp-bpk-ri.berkas.pratinjau', $berkas->id) }}"
                                                alt="{{ $berkas->file_name }}"
                                                loading="lazy"
                                                class="h-20 w-full rounded border border-slate-200 bg-slate-50 object-contain">
                                            <div class="absolute inset-0 flex items-center justify-center gap-2 rounded bg-slate-950/50 opacity-0 transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
                                                <a href="{{ route('lhp-bpk-ri.berkas.pratinjau', $berkas->id) }}" target="_blank" rel="noopener"
                                                    aria-label="Perbesar {{ $berkas->file_name }}" title="Perbesar gambar"
                                                    class="inline-flex size-8 items-center justify-center rounded-full bg-white text-slate-800 shadow hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600">
                                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607ZM10.5 7.5v6m3-3h-6"/></svg>
                                                </a>
                                                <a href="{{ route('lhp-bpk-ri.berkas.unduh', $berkas->id) }}"
                                                    aria-label="Unduh {{ $berkas->file_name }}" title="Unduh gambar"
                                                    class="inline-flex size-8 items-center justify-center rounded-full bg-white text-slate-800 shadow hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600">
                                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                                </a>
                                            </div>
                                        </div>
                                        <span class="max-w-full break-all text-center text-xs text-slate-700">{{ $berkas->file_name }}</span>
                                        @if ($berkas->keterangan)
                                            <span class="block text-center text-xs text-slate-500">{{ $berkas->keterangan }}</span>
                                        @endif
                                    </div>
                                @else
                                    <div @class(['mt-1' => ! $loop->first])>
                                        <a href="{{ route('lhp-bpk-ri.berkas.pratinjau', $berkas->id) }}" target="_blank" rel="noopener"
                                            title="Klik untuk pratinjau; format yang tidak didukung akan diunduh"
                                            class="text-sky-700 underline hover:text-sky-900">{{ $berkas->file_name }}</a>
                                        @if ($berkas->keterangan)
                                            <span class="block text-slate-500">{{ $berkas->keterangan }}</span>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            @endforeach
            <tr>
                <td class="{{ $sel }}" colspan="6" style="{{ $gayaJumlah }};text-align:center">Jumlah</td>
                @foreach (['nilai', 'tindak_lanjut', 'setor', 'sisa'] as $kunci)
                    <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $rupiah($grup['jumlah'][$kunci]) }}</td>
                @endforeach
                <td class="{{ $sel }}" colspan="3" style="{{ $gayaJumlah }}"></td>
            </tr>
        @empty
            <tr><td class="{{ $sel }}" colspan="{{ $jumlahKolom }}" style="{{ $tengah }}">--- Belum Ada Data ----</td></tr>
        @endforelse
    </tbody>
</table>
