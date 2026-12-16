{{--
    Satu temuan pada Matriks Pemantauan Tindak Lanjut (kolom 1-4 file Excel) beserta
    tabel rekomendasinya. Blok ini sekaligus baris repeater Temuan (placeholder "__T__")
    dan wadah repeater Rekomendasi (placeholder "__R__").
    $t: kunci temuan, $row: nilai isian, $pilihanLhp: [kunci baris LHP => label].
--}}
@php
    $barisRekomendasi = $row['rekomendasi'] ?? [];
    $sel = 'w-full rounded border border-slate-300 px-2 py-1.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
    $th = 'px-1.5 py-1.5 font-semibold';
@endphp
<div data-repeater-row data-repeater data-repeater-placeholder="__R__" data-matriks-temuan class="rounded-lg border border-slate-200">
    <div class="grid items-start gap-2 border-b border-slate-200 bg-slate-50 p-3 md:grid-cols-12">
        <div class="md:col-span-1">
            <label class="mb-1 block text-xs font-semibold text-slate-600">No</label>
            <p data-matriks-nomor class="py-1.5 text-sm font-bold text-slate-700">&ndash;</p>
        </div>
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-semibold text-slate-600">LHP <span class="text-red-500">*</span></label>
            <select name="temuan[{{ $t }}][lhp]" required data-pilih-lhp data-terpilih="{{ $row['lhp'] ?? '' }}" class="{{ $sel }}">
                @foreach ($pilihanLhp as $kunci => $labelLhp)
                    <option value="{{ $kunci }}" @selected((string) ($row['lhp'] ?? '') === (string) $kunci)>{{ $labelLhp }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-6">
            <label class="mb-1 block text-xs font-semibold text-slate-600">Judul Temuan <span class="text-red-500">*</span></label>
            <textarea name="temuan[{{ $t }}][judul_temuan]" rows="2" required maxlength="255" class="{{ $sel }}" placeholder="Judul temuan pemeriksaan">{{ $row['judul_temuan'] ?? '' }}</textarea>
        </div>
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-semibold text-slate-600">Nilai Temuan (Rp) <span class="text-red-500">*</span></label>
            <input name="temuan[{{ $t }}][nilai_temuan]" type="text" inputmode="decimal" autocomplete="off" required data-matriks-nilai="temuan"
                class="{{ $sel }} text-right" value="{{ $row['nilai_temuan'] ?? '0' }}">
        </div>
        <div class="flex justify-end gap-1.5 pt-5 md:col-span-1">
            <button type="button" data-repeater-add title="Tambah rekomendasi"
                class="rounded border border-green-500 p-2 text-green-500 hover:bg-green-50">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            </button>
            <button type="button" data-repeater-remove title="Hapus temuan beserta rekomendasinya"
                class="rounded border border-red-500 p-2 text-red-500 hover:bg-red-50">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    <div class="overflow-x-auto p-2">
        <table class="w-full min-w-[1500px] text-xs">
            <thead class="text-slate-600">
                <tr class="text-center">
                    <th rowspan="2" class="{{ $th }} w-72 text-left">Uraian Rekomendasi <span class="text-red-500">*</span></th>
                    <th rowspan="2" class="{{ $th }} w-32 text-left">Nilai (Rp)</th>
                    <th rowspan="2" class="{{ $th }} w-64 text-left">Tindak Lanjut Entitas</th>
                    <th colspan="2" class="{{ $th }} border-l border-slate-100 bg-green-50">Sesuai</th>
                    <th colspan="2" class="{{ $th }} border-l border-slate-100 bg-yellow-50">Belum Sesuai</th>
                    <th colspan="2" class="{{ $th }} border-l border-slate-100 bg-red-50">Belum Ditindaklanjuti</th>
                    <th colspan="2" class="{{ $th }} border-l border-slate-100 bg-slate-100">Tidak Dapat Ditindaklanjuti (alasan sah)</th>
                    <th rowspan="2" class="{{ $th }} w-56 border-l border-slate-100 text-left">Kesimpulan</th>
                    <th rowspan="2" class="{{ $th }} w-32 text-left">Nilai Penyerahan Aset / Setor Kas (Rp)</th>
                    <th rowspan="2" class="{{ $th }} w-10"></th>
                </tr>
                <tr class="text-center">
                    @foreach (range(1, 4) as $_)
                        <th class="{{ $th }} w-10 border-l border-slate-100">&#10003;</th>
                        <th class="{{ $th }} w-28">Nilai</th>
                    @endforeach
                </tr>
            </thead>
            <tbody data-repeater-rows data-next-index="{{ $barisRekomendasi ? max(array_map('intval', array_keys($barisRekomendasi))) + 1 : 0 }}" class="divide-y divide-slate-100">
                <tr class="hidden only:table-row">
                    <td colspan="14" class="px-2 py-3 text-center text-xs font-semibold text-slate-400">--- Belum Ada Rekomendasi ----</td>
                </tr>
                @foreach ($barisRekomendasi as $r => $rekomendasi)
                    @include('lhp_bpk_ri.partials.matriks-rekomendasi-row', ['t' => $t, 'r' => $r, 'row' => $rekomendasi])
                @endforeach
            </tbody>
        </table>
    </div>

    <template data-repeater-template>
        @include('lhp_bpk_ri.partials.matriks-rekomendasi-row', ['t' => $t, 'r' => '__R__', 'row' => []])
    </template>
</div>
