{{--
    1.2 Matrik Temuan — format "Daftar Temuan dan Tindak Lanjut Hasil Pemeriksaan" Inspektorat:
    per Nomor LHP (kolom NO & LHP digabung) → per temuan (kolom temuan & tindak lanjut digabung) → satu baris per rekomendasi.
--}}
@php
    $rupiah = fn ($nilai): string => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
@endphp
<table class="w-full border-collapse text-xs">
    <thead>
        @include('laporan.tabel._judul', ['kolom' => 13])
        <tr>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">NO</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">BIDANG<br>NOMOR DAN TANGGAL LHP</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">TEMUAN</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">KODE TEMUAN</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">NILAI (Rp)</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">REKOMENDASI<br>(URAIAN RINGKAS)</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">KODE REKOMENDASI</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">NILAI REKOMENDASI (Rp)</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">TINDAK LANJUT ENTITAS YANG DIPERIKSA</th>
            <th class="{{ $sel }}" colspan="2" style="{{ $gayaKepala }}">STATUS TINDAK LANJUT</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">NILAI YANG BELUM SELESAI (Rp)</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">DOKUMEN BAHAN TINDAK LANJUT YANG HARUS ADA</th>
        </tr>
        <tr>
            <th class="{{ $sel }}" style="{{ $gayaKepala }}">STATUS</th>
            <th class="{{ $sel }}" style="{{ $gayaKepala }}">NILAI YANG SESUAI (Rp)</th>
        </tr>
        <tr>
            @foreach (range(1, 11) as $nomor)
                <th class="{{ $sel }}" style="{{ $gayaKepala }}">{{ $nomor }}</th>
            @endforeach
            <th class="{{ $sel }}" style="{{ $gayaKepala }}">12 = 8 - 11</th>
            <th class="{{ $sel }}" style="{{ $gayaKepala }}">13</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($data['grup'] as $grup)
            @php
                $lhpUtama = $grup['lhp'];
            @endphp
            <tr>
                <td class="{{ $sel }}" colspan="13" style="{{ $gayaGrup }}">
                    OBYEK PEMERIKSAAN : {{ strtoupper($lhpUtama->opd?->nama ?? '-') }}
                    &nbsp;|&nbsp; KECAMATAN : {{ strtoupper($lhpUtama->opd?->kecamatan ?? '-') }}
                    &nbsp;|&nbsp; JENIS PENGAWASAN : {{ strtoupper($lhpUtama->jenisPengawasan?->name ?? '-') }}
                    &nbsp;|&nbsp; ANGGARAN YANG DIAWASI : {{ $rupiah($lhpUtama->pagu_anggaran) }}
                </td>
            </tr>
            @foreach ($grup['temuan'] as $temuan)
                @php
                    $lhp = $temuan['temuan'];
                    $rentangTemuan = max(1, $temuan['rekomendasi']->count());
                    $barisRekomendasi = $temuan['rekomendasi']->isEmpty() ? [null] : $temuan['rekomendasi']->all();
                @endphp
                @foreach ($barisRekomendasi as $baris)
                    <tr>
                        @if ($loop->parent->first && $loop->first)
                            <td class="{{ $sel }}" rowspan="{{ $grup['jumlah_baris'] }}" style="{{ $tengah }}">{{ $loop->parent->parent->iteration }}</td>
                            <td class="{{ $sel }}" rowspan="{{ $grup['jumlah_baris'] }}">
                                {{ $lhpUtama->bidangWilayahKerja?->name }}<br>
                                {{ $lhpUtama->nomor_lhp }}<br>
                                {{ strtoupper($tanggal($lhpUtama->tanggal_lhp)) }}
                                @if ($lhpUtama->nomor_st)
                                    <br>ST: {{ $lhpUtama->nomor_st }}<br>{{ $tanggal($lhpUtama->tanggal_st) }}
                                @endif
                            </td>
                        @endif
                        @if ($loop->first)
                            <td class="{{ $sel }}" rowspan="{{ $rentangTemuan }}">
                                <strong>{{ $loop->parent->iteration }}. {{ $lhp->judul_temuan }}</strong>
                                @if ($lhp->uraian_ringkas_penyebab)
                                    <br>{{ $lhp->uraian_ringkas_penyebab }}
                                @endif
                            </td>
                            <td class="{{ $sel }}" rowspan="{{ $rentangTemuan }}" style="{{ $tengah }}">{{ $lhp->temuan?->kode_lengkap }}</td>
                            <td class="{{ $sel }}" rowspan="{{ $rentangTemuan }}" style="{{ $kanan }}">{{ $angka($lhp->nilai_temuan) }}</td>
                        @endif
                        @if ($baris)
                            <td class="{{ $sel }}">{{ $baris['rekomendasi']->uraian_rekomendasi }}</td>
                            <td class="{{ $sel }}" style="{{ $tengah }}">{{ $baris['rekomendasi']->rekomendasi?->kode_rekomendasi }}</td>
                            <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($baris['nilai']) }}</td>
                        @else
                            <td class="{{ $sel }}" colspan="3" style="{{ $tengah }}">-</td>
                        @endif
                        @if ($loop->first)
                            <td class="{{ $sel }}" rowspan="{{ $rentangTemuan }}">
                                @forelse ($temuan['tindak_lanjut'] as $butir)
                                    <div class="flex gap-1">
                                        @if ($temuan['tindak_lanjut']->count() > 1)
                                            <span>{{ $loop->iteration }}.</span>
                                        @endif
                                        <div class="min-w-0">
                                            @if ($butir['dokumen_id'])
                                                @include('laporan.inspektorat._berkas-tindak-lanjut', ['butir' => $butir])
                                            @else
                                                {{ $butir['teks'] }}
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    -
                                @endforelse
                            </td>
                        @endif
                        @if ($baris)
                            @php
                                $kodeStatus = $baris['rekomendasi']->jenisStatus?->kode_status;
                            @endphp
                            <td class="{{ $sel }}" style="{{ $tengah }}">{{ $kodeStatus ? ($labelStatus[$kodeStatus] ?? $kodeStatus) . " ({$kodeStatus})" : '-' }}</td>
                            <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($baris['sesuai']) }}</td>
                            <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($baris['belum']) }}</td>
                            <td class="{{ $sel }}">{!! nl2br(e($baris['rekomendasi']->dokumen_bahan_tl ?? '-')) !!}</td>
                        @else
                            <td class="{{ $sel }}" colspan="4" style="{{ $tengah }}">-</td>
                        @endif
                    </tr>
                @endforeach
            @endforeach
        @empty
            <tr><td class="{{ $sel }}" colspan="13" style="{{ $tengah }}">--- Belum Ada Data ----</td></tr>
        @endforelse
        @if ($data['grup']->isNotEmpty())
            <tr>
                <td class="{{ $sel }}" colspan="4" style="{{ $gayaJumlah }};{{ $tengah }}">JUMLAH</td>
                <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $angka($data['total']['temuan']) }}</td>
                <td class="{{ $sel }}" colspan="2" style="{{ $gayaJumlah }}"></td>
                <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $angka($data['total']['nilai']) }}</td>
                <td class="{{ $sel }}" colspan="2" style="{{ $gayaJumlah }}"></td>
                <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $angka($data['total']['sesuai']) }}</td>
                <td class="{{ $sel }}" style="{{ $gayaJumlah }};{{ $kanan }}">{{ $angka($data['total']['belum']) }}</td>
                <td class="{{ $sel }}" style="{{ $gayaJumlah }}"></td>
            </tr>
        @endif
    </tbody>
</table>
