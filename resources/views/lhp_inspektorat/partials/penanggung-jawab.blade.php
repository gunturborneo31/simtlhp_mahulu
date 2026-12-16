{{--
    Daftar penanggung jawab satu rekomendasi pada form Tambah/Edit LHP: nama, nilai temuan, nilai selesai/setoran
    (diisi manual), dan nilai belum (otomatis = nilai temuan - nilai selesai/setoran). Totalnya dijumlah otomatis.
    Total Nilai Temuan penanggung jawab rekomendasi Uang satu temuan wajib sama dengan Nilai Temuan temuan
    (dicek JS lewat [data-pj-status] di blok temuan, dan di server). Rekomendasi Administrasi tidak ikut pemeriksaan ini.
    $namaAwal: nama input dasar, mis. "temuan[0][rekomendasi][1][penanggung_jawab]"
    $baris: isian baris dari old() atau data tersimpan, boleh kosong
--}}
@php
    $baris = array_values(array_filter((array) $baris, 'is_array'));
@endphp
<div data-repeater data-repeater-placeholder="__PJ__" data-penanggung-jawab class="rounded-lg border border-slate-200 bg-white p-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <p class="text-sm font-semibold text-slate-700">Penanggung Jawab</p>
            <p class="text-xs text-slate-500" data-pj-keterangan
                data-pj-keterangan-uang="Isi nama, nilai temuan, dan nilai selesai/setoran; Nilai Belum terisi otomatis (Nilai Temuan − Nilai Selesai/Setoran). Dokumen tiap penanggung jawab diunggah di kolom Upload dokumen (boleh beberapa file)."
                data-pj-keterangan-administrasi="Isi nama, jumlah temuan, dan jumlah selesai/setoran; Jumlah Belum terisi otomatis (Jumlah Temuan − Jumlah Selesai/Setoran). Dokumen tiap penanggung jawab diunggah di kolom Upload dokumen (boleh beberapa file).">Isi nama, nilai temuan, dan nilai selesai/setoran; Nilai Belum terisi otomatis (Nilai Temuan − Nilai Selesai/Setoran). Dokumen tiap penanggung jawab diunggah di kolom Upload dokumen (boleh beberapa file).</p>
        </div>
        <button type="button" data-repeater-add
            class="rounded-lg border border-green-500 px-3 py-1.5 text-xs font-semibold text-green-600 hover:bg-green-50">+ Penanggung Jawab</button>
    </div>

    <div class="mt-2 overflow-x-auto">
        <table class="w-full min-w-[1040px] text-sm">
            <thead>
                <tr class="bg-slate-50 text-left text-slate-600">
                    <th class="w-10 px-3 py-2 font-semibold">No</th>
                    <th class="px-3 py-2 font-semibold">Nama Penanggung Jawab <span class="text-red-500">*</span></th>
                    @foreach (\App\Models\LhpInspektoratPenanggungJawab::LABEL_NILAI as $kolom => $labelNilai)
                        <th class="w-44 px-3 py-2 font-semibold">
                            <span data-pj-label data-pj-label-uang="{{ $labelNilai }} (Rp)" data-pj-label-administrasi="{{ str_replace('Nilai ', 'Jumlah ', $labelNilai) }}">{{ $labelNilai }} (Rp)</span>
                            @if ($kolom === 'nilai_temuan')<span class="text-red-500">*</span>@elseif ($kolom === \App\Models\LhpInspektoratPenanggungJawab::KOLOM_OTOMATIS)<span class="block text-xs font-normal text-slate-500">otomatis</span>@endif
                        </th>
                    @endforeach
                    <th class="w-56 px-3 py-2 font-semibold">Upload dokumen</th>
                    <th class="w-16 px-3 py-2 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody data-repeater-rows data-next-index="{{ count($baris) }}" class="divide-y divide-slate-100">
                @foreach ($baris as $i => $isianBaris)
                    @include('lhp_inspektorat.partials.penanggung-jawab-baris', ['namaAwal' => $namaAwal, 'i' => $i, 'isianBaris' => $isianBaris])
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t border-slate-200 bg-slate-50 font-semibold text-slate-700">
                    <td colspan="2" class="px-3 py-2 text-right">Total</td>
                    @foreach (array_keys(\App\Models\LhpInspektoratPenanggungJawab::LABEL_NILAI) as $kolom)
                        <td class="px-3 py-2"><span data-pj-total-satuan data-pj-total-satuan-uang="Rp " data-pj-total-satuan-administrasi=""></span><span data-pj-total="{{ $kolom }}">0</span></td>
                    @endforeach
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <template data-repeater-template>
        @include('lhp_inspektorat.partials.penanggung-jawab-baris', ['namaAwal' => $namaAwal, 'i' => '__PJ__', 'isianBaris' => []])
    </template>
</div>
