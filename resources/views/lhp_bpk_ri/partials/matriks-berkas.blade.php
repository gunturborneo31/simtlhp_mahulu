{{--
    Kolom 19 Matriks Pemantauan: unggah beberapa berkas tindak lanjut untuk satu rekomendasi.
    Setiap baris memuat satu/lebih file dan satu keterangan; tombol + menambah baris dengan keterangan lain.
    Nama input "berkas_matriks[T][R][B][berkas][]" sengaja di luar "temuan[...]" agar tidak ikut dikemas ke JSON.
    $t, $r: kunci temuan & rekomendasi (atau "__T__"/"__R__" untuk template JS)
--}}
@use('App\Models\LhpInspektoratRekomendasi')
@php
    $namaBerkas = fn (string $b): string => "berkas_matriks[{$t}][{$r}][{$b}]";
    $terima = collect(LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)->map(fn ($e) => '.'.$e)->implode(',');
    $tombol = 'rounded border p-0.5';
@endphp
<div data-repeater data-repeater-placeholder="__B__" data-matriks-berkas>
    <div data-repeater-rows data-next-index="1" class="space-y-1">
        @foreach ([0] as $b)
            @include('lhp_bpk_ri.partials.matriks-berkas-baris', ['b' => $b, 'pertama' => true])
        @endforeach
    </div>
    <template data-repeater-template>
        @include('lhp_bpk_ri.partials.matriks-berkas-baris', ['b' => '__B__', 'pertama' => false])
    </template>
    <p class="px-1.5 pb-1 text-[10px] leading-tight text-slate-400">PDF, JPG, PNG, Word, Excel · maks {{ LhpInspektoratRekomendasi::batasDokumenTeks() }}/file</p>
</div>
