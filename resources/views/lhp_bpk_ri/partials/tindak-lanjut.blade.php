{{--
    Daftar tindak lanjut entitas satu rekomendasi: tanggal + uraian, bisa lebih dari satu.
    Dipakai Matriks (form LHP) dan halaman Rekomendasi. $nama: awalan nama isian, $daftar: baris isian, $penanda: nama isian penanda.
--}}
@php($hariIni = now(config('app.timezone_tampilan'))->format('Y-m-d'))
<div data-repeater data-repeater-placeholder="__TL__" class="min-w-[26rem] space-y-1 p-1">
    <input type="hidden" name="{{ $penanda }}" value="1" @disabled(! $bisaKelola)>
    <div data-repeater-rows data-next-index="{{ max(1, count($daftar)) }}" class="space-y-1">
        @foreach (array_values($daftar) ?: [['tanggal' => $hariIni]] as $baris)
            @include('lhp_bpk_ri.partials.tindak-lanjut-baris', ['nama' => $nama, 'i' => $loop->index, 'baris' => $baris])
        @endforeach
    </div>
    <template data-repeater-template>
        @include('lhp_bpk_ri.partials.tindak-lanjut-baris', ['nama' => $nama, 'i' => '__TL__', 'baris' => ['tanggal' => $hariIni]])
    </template>
    @if ($bisaKelola)
        <button type="button" data-repeater-add title="Tambah tindak lanjut pada rekomendasi ini"
            class="rounded border border-green-500 px-1.5 py-0.5 text-[11px] font-semibold text-green-600 hover:bg-green-50">+&nbsp;Tindak Lanjut</button>
    @endif
</div>
