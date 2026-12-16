{{--
    Isian unggahan banyak file: baris-baris unggahan, setiap baris bisa memuat beberapa file sekaligus beserta satu keterangan.
    Dipakai untuk "Upload LHP" (tingkat LHP) dan "Upload TLHP" (per temuan).
    $pakaiOld: isi ulang keterangan dari old() setelah validasi gagal (default true)
    $namaAwal: nama input dasar, mis. "tlhp" atau "temuan[0][tlhp]" (default "tlhp")
    $idAwal: awalan id elemen agar unik bila ada beberapa isian di satu halaman
    $judul / $labelFile: teks judul kotak dan label kolom file
--}}
@php
    $pakaiOld ??= true;
    $namaAwal ??= 'tlhp';
    $idAwal ??= preg_replace('/[^A-Za-z0-9_]+/', '_', $namaAwal);
    $judul ??= 'Upload LHP';
    $labelFile ??= 'File LHP';
    $kunciOldTlhp = str_replace(['[', ']'], ['.', ''], $namaAwal);
    $barisTlhp = $pakaiOld ? old($kunciOldTlhp, [[]]) : [[]];
    $barisTlhp = is_array($barisTlhp) ? $barisTlhp : [[]];
    $barisTlhp = $barisTlhp === [] ? [[]] : $barisTlhp;
@endphp
<div data-repeater data-repeater-placeholder="__TLHP__" class="rounded-lg border border-emerald-200 bg-emerald-50/40 p-4">
    <h3 class="font-semibold text-slate-800">{{ $judul }}</h3>
    <p class="mt-0.5 text-xs text-slate-500">
        Pilih beberapa file sekaligus (tahan Ctrl/Cmd saat memilih) dan beri keterangan. Keterangan berlaku untuk semua file di baris yang sama.
        Klik <span class="font-semibold">+</span> untuk menambah baris dengan keterangan berbeda. Boleh dikosongkan.
    </p>

    <div data-repeater-rows data-next-index="{{ max(array_map('intval', array_keys($barisTlhp))) + 1 }}" class="mt-3 space-y-3">
        @foreach ($barisTlhp as $kunci => $baris)
            @include('lhp_inspektorat.partials.upload-tlhp-baris', ['kunci' => $kunci, 'baris' => $baris, 'isFirst' => $loop->first, 'namaAwal' => $namaAwal, 'idAwal' => $idAwal, 'labelFile' => $labelFile, 'judul' => $judul, 'batasKb' => $batasKb ?? null, 'batasTeks' => $batasTeks ?? null])
        @endforeach
    </div>
    <template data-repeater-template>
        @include('lhp_inspektorat.partials.upload-tlhp-baris', ['kunci' => '__TLHP__', 'baris' => [], 'isFirst' => false, 'namaAwal' => $namaAwal, 'idAwal' => $idAwal, 'labelFile' => $labelFile, 'judul' => $judul, 'batasKb' => $batasKb ?? null, 'batasTeks' => $batasTeks ?? null])
    </template>
    @if ($pakaiOld && old($kunciOldTlhp))
        <p class="mt-2 text-xs text-amber-600">{{ $labelFile }} yang sudah dipilih perlu dipilih ulang setelah ada isian yang salah.</p>
    @endif
</div>
