{{--
    Input "Upload dokumen": beberapa file sekaligus. Setiap kotak boleh memilih banyak file (Ctrl/Cmd),
    dan tombol "+ Tambah file" menambah kotak lain.
    $name: awalan nama input (tanpa akhiran [])
    $pakaiKeterangan: setiap kotak punya kolom Keterangan yang berlaku untuk semua file di kotak itu;
                      nama input menjadi "{$name}[k][berkas][]" dan "{$name}[k][keterangan]" (default false:
                      semua kotak bernama "{$name}[]" sehingga file-filenya terkirim sebagai satu daftar)
    $keteranganAwal: isi Keterangan kotak pertama (mis. dari old() setelah validasi gagal)
--}}
@use('App\Models\LhpInspektoratRekomendasi')
@php
    $pakaiKeterangan ??= false;
    $keteranganAwal ??= '';
    $teksBatas = 'Bisa beberapa file · PDF, JPG, PNG, Word, Excel · maks '.LhpInspektoratRekomendasi::batasDokumenTeks().' per file';
    $namaBerkas = fn (string $kotak) => $pakaiKeterangan ? "{$name}[{$kotak}][berkas][]" : "{$name}[]";
    $atributInput = fn (string $kotak) => 'class="w-full text-xs text-slate-600 file:mr-2 file:cursor-pointer file:rounded file:border file:border-sky-300 file:bg-sky-50 file:px-2 file:py-1 file:text-xs file:font-semibold file:text-sky-700 hover:file:bg-sky-100" type="file" name="'.e($namaBerkas($kotak)).'" multiple data-maks-kb="'.LhpInspektoratRekomendasi::batasDokumenKb().'" accept="'
        .collect(LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)->map(fn ($e) => '.'.$e)->implode(',').'"';
    $kelasKeterangan = 'mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-200';
@endphp
<div data-repeater data-repeater-placeholder="__DOKUMEN__" data-input-dokumen>
    <div data-repeater-rows data-next-index="1" class="space-y-1.5">
        <div>
            <input {!! $atributInput('0') !!}>
            <p data-dokumen-info data-teks-awal="{{ $teksBatas }}" data-batas="{{ LhpInspektoratRekomendasi::batasDokumenTeks() }}"
                class="mt-1 text-[11px] text-slate-500">{{ $teksBatas }}</p>
            @if ($pakaiKeterangan)
                <input class="{{ $kelasKeterangan }}" type="text" name="{{ $name }}[0][keterangan]" maxlength="1000"
                    placeholder="Keterangan file (mis. Bukti setor STS)" aria-label="Keterangan dokumen" value="{{ $keteranganAwal }}">
            @endif
        </div>
    </div>
    <template data-repeater-template>
        <div data-repeater-row class="flex items-start gap-1">
            <div class="min-w-0 flex-1">
                <input {!! $atributInput('__DOKUMEN__') !!}>
                <p data-dokumen-info data-teks-awal="" data-batas="{{ LhpInspektoratRekomendasi::batasDokumenTeks() }}" class="text-[11px] text-slate-500"></p>
                @if ($pakaiKeterangan)
                    <input class="{{ $kelasKeterangan }}" type="text" name="{{ $name }}[__DOKUMEN__][keterangan]" maxlength="1000"
                        placeholder="Keterangan file" aria-label="Keterangan dokumen">
                @endif
            </div>
            <button type="button" data-repeater-remove title="Buang kotak file ini"
                class="shrink-0 rounded border border-red-400 px-1.5 text-xs leading-5 text-red-500 hover:bg-red-50">&times;</button>
        </div>
    </template>
    <button type="button" data-repeater-add
        class="mt-1 rounded border border-green-500 px-2 py-0.5 text-[11px] font-semibold text-green-600 hover:bg-green-50">+ Tambah file</button>
</div>
