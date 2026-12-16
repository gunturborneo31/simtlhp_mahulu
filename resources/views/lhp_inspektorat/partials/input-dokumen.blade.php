@use('App\Models\LhpInspektoratRekomendasi')
@php($teksBatas = 'Bisa beberapa file · PDF, JPG, PNG, Word, Excel · maks ' . LhpInspektoratRekomendasi::batasDokumenTeks() . ' per file')
{{-- Input "Upload dokumen" rekomendasi: boleh memilih beberapa file sekaligus ($name tanpa akhiran []). --}}
<input class="w-full text-sm" type="file" name="{{ $name }}[]" multiple data-maks-kb="{{ LhpInspektoratRekomendasi::batasDokumenKb() }}"
    accept="{{ collect(LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)->map(fn ($e) => '.' . $e)->implode(',') }}">
<p data-dokumen-info data-teks-awal="{{ $teksBatas }}" data-batas="{{ LhpInspektoratRekomendasi::batasDokumenTeks() }}"
    class="mt-1 text-[11px] text-slate-500">{{ $teksBatas }}</p>
