{{-- 2.2 Matriks Pemantauan Tindak Lanjut BPK (Lampiran 1, kolom 1–18): satu tabel per LHP, satu baris per rekomendasi. --}}
@php($kosongkan = fn ($nilai) => (float) $nilai ? $angka($nilai) : '')
@foreach ($data['lhp']->isEmpty() ? [null] : $data['lhp'] as $isi)
    <table class="mb-6 w-full border-collapse text-xs">
        <thead>
            @include('laporan.tabel._judul', ['kolom' => 18])
            @if ($isi)
                <tr><th class="{{ $sel }}" colspan="18" style="{{ $tengah }}">{{ $isi['lhp']->judul_laporan ?: 'Laporan Hasil Pemeriksaan BPK RI Nomor '.$isi['lhp']->nomor_lhp }}</th></tr>
            @endif
            <tr>
                <th class="{{ $sel }}" rowspan="3" style="{{ $gayaKepala }}">No</th>
                <th class="{{ $sel }}" colspan="3" rowspan="2" style="{{ $gayaKepala }}">Temuan Pemeriksaan</th>
                <th class="{{ $sel }}" colspan="3" rowspan="2" style="{{ $gayaKepala }}">Rekomendasi</th>
                <th class="{{ $sel }}" rowspan="3" style="{{ $gayaKepala }}">Tindak Lanjut Entitas yang Diperiksa</th>
                <th class="{{ $sel }}" colspan="8" style="{{ $gayaKepala }}">Hasil Pemantauan Tindak Lanjut</th>
                <th class="{{ $sel }}" rowspan="3" style="{{ $gayaKepala }}">Kesimpulan</th>
                <th class="{{ $sel }}" rowspan="3" style="{{ $gayaKepala }}">Nilai Penyerahan aset atau penyetoran uang ke kas negara/daerah</th>
            </tr>
            <tr>
                @foreach (['Sesuai', 'Belum Sesuai', 'Belum Ditindaklanjuti', 'Tidak Dapat Ditindaklanjuti dengan alasan yang sah'] as $label)
                    <th class="{{ $sel }}" colspan="2" style="{{ $gayaKepala }}">{{ $label }}</th>
                @endforeach
            </tr>
            <tr>
                @foreach (['Judul', 'Jml', 'Nilai', 'Uraian', 'Jml', 'Nilai', 'Jml', 'Nilai', 'Jml', 'Nilai', 'Jml', 'Nilai', 'Jml', 'Nilai'] as $kepala)
                    <th class="{{ $sel }}" style="{{ $gayaKepala }}">{{ $kepala }}</th>
                @endforeach
            </tr>
            <tr>
                @for ($nomor = 1; $nomor <= 18; $nomor++)
                    <th class="{{ $sel }}" style="{{ $gayaKepala }}">{{ $nomor }}</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @if (! $isi)
                <tr><td class="{{ $sel }}" colspan="18" style="{{ $tengah }}">--- Belum Ada Data ----</td></tr>
            @else
                @php($total = ['temuan_jml' => 0, 'temuan' => 0, 'rek_jml' => 0, 'rek' => 0, 'setor' => 0, 'status' => []])
                @foreach ($isi['temuans'] as $temuan)
                    @php($rentang = max(1, $temuan->rekomendasis->count()))
                    @php($total['temuan_jml'] += $temuan->jumlah_temuan ?: 1)
                    @php($total['temuan'] += $temuan->nilai_temuan)
                    @foreach ($temuan->rekomendasis->isEmpty() ? [null] : $temuan->rekomendasis as $rekomendasi)
                        <tr>
                            @if ($loop->first)
                                <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $tengah }}">{{ $loop->parent->iteration }}</td>
                                <td class="{{ $sel }}" rowspan="{{ $rentang }}">{{ $temuan->judul_temuan }}</td>
                                <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $tengah }}">{{ $temuan->jumlah_temuan ?: 1 }}</td>
                                <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $kanan }}">{{ $angka($temuan->nilai_temuan) }}</td>
                            @endif
                            @if ($rekomendasi)
                                @php($total['rek_jml'] += $rekomendasi->jumlah_rekomendasi ?: 1)
                                @php($total['rek'] += $rekomendasi->nilai_rekomendasi)
                                @php($total['setor'] += $rekomendasi->nilai_penyetoran)
                                <td class="{{ $sel }}">{{ $rekomendasi->uraian_rekomendasi }}</td>
                                <td class="{{ $sel }}" style="{{ $tengah }}">{{ $rekomendasi->jumlah_rekomendasi ?: 1 }}</td>
                                <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($rekomendasi->nilai_rekomendasi) }}</td>
                                <td class="{{ $sel }}" style="white-space: pre-line">{{ $rekomendasi->tindak_lanjut }}</td>
                                @foreach (\App\Services\LaporanBpkRi::hasilPemantauan($rekomendasi) as $status => $isian)
                                    @php($total['status'][$status]['jml'] = ($total['status'][$status]['jml'] ?? 0) + $isian['jml'])
                                    @php($total['status'][$status]['nilai'] = ($total['status'][$status]['nilai'] ?? 0) + $isian['nilai'])
                                    <td class="{{ $sel }}" style="{{ $tengah }}">{{ $isian['jml'] ?: '' }}</td>
                                    <td class="{{ $sel }}" style="{{ $kanan }}">{{ $kosongkan($isian['nilai']) }}</td>
                                @endforeach
                                <td class="{{ $sel }}" style="white-space: pre-line">{{ $rekomendasi->kesimpulan }}</td>
                                <td class="{{ $sel }}" style="{{ $kanan }}">{{ $kosongkan($rekomendasi->nilai_penyetoran) }}</td>
                            @else
                                <td class="{{ $sel }}" colspan="14" style="{{ $tengah }}">-</td>
                            @endif
                        </tr>
                    @endforeach
                @endforeach
                <tr style="font-weight: bold">
                    <td class="{{ $sel }}"></td>
                    <td class="{{ $sel }}">Jumlah</td>
                    <td class="{{ $sel }}" style="{{ $tengah }}">{{ $total['temuan_jml'] }}</td>
                    <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($total['temuan']) }}</td>
                    <td class="{{ $sel }}">Jumlah</td>
                    <td class="{{ $sel }}" style="{{ $tengah }}">{{ $total['rek_jml'] }}</td>
                    <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($total['rek']) }}</td>
                    <td class="{{ $sel }}">Jumlah</td>
                    @foreach (array_keys(\App\Models\LhpBpkRiTemuanRekomendasi::STATUS) as $status)
                        <td class="{{ $sel }}" style="{{ $tengah }}">{{ $total['status'][$status]['jml'] ?? 0 }}</td>
                        <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($total['status'][$status]['nilai'] ?? 0) }}</td>
                    @endforeach
                    <td class="{{ $sel }}"></td>
                    <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($total['setor']) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
@endforeach
