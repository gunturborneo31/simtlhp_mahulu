{{--
    Daftar Kerugian Negara/Daerah Per Laporan BPK: grup per Sub Objek + baris Jumlah.
    "Nomor & Tgl LHP" digabung (rowspan) untuk temuan berurutan dengan LHP yang sama — di web maupun di Excel.
--}}
@php
    $kepalaKerugian = [
        'NO', 'NOMOR & TGL LHP', 'NAMA TEMUAN', 'OPD PENANGGUNG JAWAB', 'NAMA PAKET PEKERJAAN', 'NAMA PENYEDIA', 'NILAI PAKET (Rp)',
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
                @php($rentang = max(1, $baris['pakets']->count()))
                @php($paketPertama = $baris['pakets']->first())
                <tr>
                    <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $tengah }}">{{ $loop->iteration }}</td>
                    @if ($baris['rentang_lhp'] > 0)
                        <td class="{{ $sel }}" rowspan="{{ $baris['rentang_lhp'] }}" style="vertical-align:top">{{ $lhp->nomor_lhp }}<br>{{ $tanggal($lhp->tanggal_lhp) }}</td>
                    @endif
                    <td class="{{ $sel }}" rowspan="{{ $rentang }}">{{ $baris['temuan']->judul_temuan }}</td>
                    <td class="{{ $sel }}" rowspan="{{ $rentang }}">{!! $daftar($baris['opd']) !!}</td>
                    <td class="{{ $sel }}">{{ $paketPertama?->nama_paket ?? $baris['temuan']->paket_pekerjaan }}</td>
                    <td class="{{ $sel }}">{{ $paketPertama?->nama_penyedia }}</td>
                    <td class="{{ $sel }}" style="{{ $kanan }}">{{ (float) $paketPertama?->nilai > 0 ? $angka($paketPertama->nilai) : '' }}</td>
                    <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $kanan }}">{{ $angka($baris['nilai']) }}</td>
                    <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $kanan }}">{{ $angka($baris['tindak_lanjut']) }}</td>
                    <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $kanan }}">{{ $angka($baris['setor']) }}</td>
                    <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $kanan }}">{{ $angka($baris['sisa']) }}</td>
                    <td class="{{ $sel }}" rowspan="{{ $rentang }}">{!! $daftar($baris['tanggal_setor']->map(fn ($tgl) => $tanggal($tgl))) !!}</td>
                    <td class="{{ $sel }}" rowspan="{{ $rentang }}">{!! $daftar($baris['semester']) !!}</td>
                    <td class="{{ $sel }}" rowspan="{{ $rentang }}">
                        @foreach ($baris['bukti'] as $berkas)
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
                @foreach ($baris['pakets']->skip(1) as $paket)
                    <tr>
                        <td class="{{ $sel }}">{{ $paket->nama_paket }}</td>
                        <td class="{{ $sel }}">{{ $paket->nama_penyedia }}</td>
                        <td class="{{ $sel }}" style="{{ $kanan }}">{{ (float) $paket->nilai > 0 ? $angka($paket->nilai) : '' }}</td>
                    </tr>
                @endforeach
            @endforeach
            <tr>
                <td class="{{ $sel }}" colspan="7" style="{{ $gayaJumlah }};text-align:center">Jumlah</td>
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
