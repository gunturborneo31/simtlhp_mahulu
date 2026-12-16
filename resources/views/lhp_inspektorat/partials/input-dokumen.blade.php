@use('App\Models\LhpInspektoratRekomendasi')
@php($teksBatas = 'PDF, JPG, PNG, Word, Excel · maks ' . LhpInspektoratRekomendasi::batasDokumenTeks())
<input class="w-full text-sm" type="file" name="{{ $name }}" data-maks-kb="{{ LhpInspektoratRekomendasi::batasDokumenKb() }}"
    accept="{{ collect(LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)->map(fn ($e) => '.' . $e)->implode(',') }}">
<p data-dokumen-info data-teks-awal="{{ $teksBatas }}" data-batas="{{ LhpInspektoratRekomendasi::batasDokumenTeks() }}"
    class="mt-1 text-[11px] text-slate-500">{{ $teksBatas }}</p>
