{{--
    Tabel baca-saja daftar penanggung jawab: nilai temuan, nilai selesai/setoran, nilai belum, dokumennya, dan total tiap kolom.
    $daftarPenanggungJawab: koleksi penanggung jawab (mis. milik satu rekomendasi); bawaan semua penanggung jawab $temuan
    $temuan: LhpInspektoratTemuan; bila diisi, ditampilkan kecocokan total Nilai Temuan dengan Nilai Temuan temuan
--}}
@php
    $temuan ??= null;
    $daftarPenanggungJawab ??= $temuan->penanggungJawabs;
    $kolomNilai = \App\Models\LhpInspektoratPenanggungJawab::LABEL_NILAI;
    $rupiah = fn ($angka) => 'Rp '.number_format((float) $angka, 0, ',', '.');
    $selisihPenanggungJawab = $temuan ? round((float) $temuan->nilai_temuan - (float) $daftarPenanggungJawab->sum('nilai_temuan'), 2) : 0;
@endphp
<div>
    <p class="mb-1 text-sm font-semibold text-slate-700">Penanggung Jawab ({{ $daftarPenanggungJawab->count() }})</p>
    @if ($daftarPenanggungJawab->isEmpty())
        <p class="text-xs text-slate-500">Belum ada penanggung jawab.</p>
    @else
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-slate-50 text-left text-slate-600">
                        <th class="w-10 px-3 py-2 font-semibold">No</th>
                        <th class="px-3 py-2 font-semibold">Nama Penanggung Jawab</th>
                        @foreach ($kolomNilai as $labelNilai)
                            <th class="w-44 px-3 py-2 text-right font-semibold">{{ $labelNilai }}</th>
                        @endforeach
                        <th class="w-56 px-3 py-2 font-semibold">Dokumen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($daftarPenanggungJawab as $penanggungJawab)
                        <tr>
                            <td class="px-3 py-2 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-3 py-2 text-slate-800">{{ $penanggungJawab->nama }}</td>
                            @foreach (array_keys($kolomNilai) as $kolom)
                                <td class="px-3 py-2 text-right text-slate-800">{{ $rupiah($penanggungJawab->{$kolom}) }}</td>
                            @endforeach
                            <td class="px-3 py-2">
                                @if ($penanggungJawab->berkasDokumen->isEmpty())
                                    <span class="text-xs text-slate-400">-</span>
                                @else
                                    @include('lhp_inspektorat.partials.daftar-dokumen-ringkas', ['daftarBerkas' => $penanggungJawab->berkasDokumen])
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t border-slate-200 bg-slate-50 font-semibold text-slate-700">
                        <td colspan="2" class="px-3 py-2 text-right">Total</td>
                        @foreach (array_keys($kolomNilai) as $kolom)
                            <td class="px-3 py-2 text-right">{{ $rupiah($daftarPenanggungJawab->sum($kolom)) }}</td>
                        @endforeach
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @if (! $temuan)
        @elseif ($selisihPenanggungJawab == 0)
            <p class="mt-1 text-xs font-semibold text-green-700">Total Nilai Temuan sesuai dengan Nilai Temuan.</p>
        @else
            <p class="mt-1 text-xs font-semibold text-red-600">
                Total Nilai Temuan tidak sesuai dengan Nilai Temuan ({{ $rupiah($temuan->nilai_temuan) }}),
                selisih {{ $rupiah(abs($selisihPenanggungJawab)) }}.
            </p>
        @endif
    @endif
</div>
