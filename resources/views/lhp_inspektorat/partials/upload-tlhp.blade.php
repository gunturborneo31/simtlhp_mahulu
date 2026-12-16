{{--
    Isian "Upload TLHP": baris-baris unggahan, setiap baris bisa memuat beberapa file sekaligus beserta satu keterangan.
    $pakaiOld: isi ulang keterangan dari old() setelah validasi gagal (default true)
--}}
@php
    $pakaiOld ??= true;
    $barisTlhp = $pakaiOld ? old('tlhp', [[]]) : [[]];
    $barisTlhp = $barisTlhp === [] ? [[]] : $barisTlhp;
@endphp
<div data-repeater data-repeater-placeholder="__TLHP__" class="rounded-lg border border-emerald-200 bg-emerald-50/40 p-4">
    <h3 class="font-semibold text-slate-800">Upload TLHP</h3>
    <p class="mt-0.5 text-xs text-slate-500">
        Pilih beberapa file sekaligus (tahan Ctrl/Cmd saat memilih) dan beri keterangan. Keterangan berlaku untuk semua file di baris yang sama.
        Klik <span class="font-semibold">+</span> untuk menambah baris dengan keterangan berbeda. Boleh dikosongkan.
    </p>

    <div data-repeater-rows data-next-index="{{ max(array_map('intval', array_keys($barisTlhp))) + 1 }}" class="mt-3 space-y-3">
        @foreach ($barisTlhp as $kunci => $baris)
            @include('lhp_inspektorat.partials.upload-tlhp-baris', ['kunci' => $kunci, 'baris' => $baris, 'isFirst' => $loop->first])
        @endforeach
    </div>
    <template data-repeater-template>
        @include('lhp_inspektorat.partials.upload-tlhp-baris', ['kunci' => '__TLHP__', 'baris' => [], 'isFirst' => false])
    </template>
    @if ($pakaiOld && old('tlhp'))
        <p class="mt-2 text-xs text-amber-600">File TLHP yang sudah dipilih perlu dipilih ulang setelah ada isian yang salah.</p>
    @endif
</div>
