{{--
    Input "Upload dokumen" rekomendasi: beberapa file sekaligus ($name tanpa akhiran []).
    Setiap kotak boleh memilih banyak file (Ctrl/Cmd), dan tombol "+ Tambah file" menambah kotak lain;
    semua kotak bernama "{$name}[]" sehingga file-filenya terkirim sebagai satu daftar.
--}}
@use('App\Models\LhpInspektoratRekomendasi')
@php
    $teksBatas = 'Bisa beberapa file · PDF, JPG, PNG, Word, Excel · maks '.LhpInspektoratRekomendasi::batasDokumenTeks().' per file';
    $atributInput = 'class="w-full text-sm" type="file" name="'.e($name).'[]" multiple data-maks-kb="'.LhpInspektoratRekomendasi::batasDokumenKb().'" accept="'
        .collect(LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)->map(fn ($e) => '.'.$e)->implode(',').'"';
@endphp
<div data-repeater data-repeater-placeholder="__DOKUMEN__" data-input-dokumen>
    <div data-repeater-rows data-next-index="1" class="space-y-1.5">
        <div>
            <input {!! $atributInput !!}>
            <p data-dokumen-info data-teks-awal="{{ $teksBatas }}" data-batas="{{ LhpInspektoratRekomendasi::batasDokumenTeks() }}"
                class="mt-1 text-[11px] text-slate-500">{{ $teksBatas }}</p>
        </div>
    </div>
    <template data-repeater-template>
        <div data-repeater-row class="flex items-start gap-1">
            <div class="min-w-0 flex-1">
                <input {!! $atributInput !!}>
                <p data-dokumen-info data-teks-awal="" data-batas="{{ LhpInspektoratRekomendasi::batasDokumenTeks() }}" class="text-[11px] text-slate-500"></p>
            </div>
            <button type="button" data-repeater-remove title="Buang kotak file ini"
                class="shrink-0 rounded border border-red-400 px-1.5 text-xs leading-5 text-red-500 hover:bg-red-50">&times;</button>
        </div>
    </template>
    <button type="button" data-repeater-add
        class="mt-1 rounded border border-green-500 px-2 py-0.5 text-[11px] font-semibold text-green-600 hover:bg-green-50">+ Tambah file</button>
</div>
