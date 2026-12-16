{{--
    Satu baris Temuan di dalam Sub Objek Pemeriksaan.
    $s: index sub objek ("__S__" di template); $t: index temuan ("__T__" di template); $row: nilai baris.
--}}
<tr data-repeater-row class="align-top">
    <td class="px-2 py-1.5">
        @if (! empty($row['id']))
            <input type="hidden" name="sub_objek[{{ $s }}][temuan][{{ $t }}][id]" value="{{ $row['id'] }}">
        @endif
        <input class="{{ $input }}" name="sub_objek[{{ $s }}][temuan][{{ $t }}][judul_temuan]" type="text" required
            placeholder="Masukkan Judul Temuan" value="{{ $row['judul_temuan'] ?? '' }}" @disabled(! $bisaKelola)>
    </td>
    <td class="px-2 py-1.5">
        <input class="{{ $input }}" name="sub_objek[{{ $s }}][temuan][{{ $t }}][nilai_temuan]" type="text" inputmode="numeric" autocomplete="off"
            data-rupiah required value="{{ $row['nilai_temuan'] ?? '0' }}" @disabled(! $bisaKelola)>
    </td>
    <td class="px-2 py-1.5">
        <input class="{{ $input }}" name="sub_objek[{{ $s }}][temuan][{{ $t }}][paket_pekerjaan]" type="text" required
            placeholder="Masukkan Nama Paket Pekerjaan" value="{{ $row['paket_pekerjaan'] ?? '' }}" @disabled(! $bisaKelola)>
    </td>
    <td class="px-2 py-1.5">
        <div class="flex gap-1.5">
            @if (! empty($row['id']))
                <a href="{{ route('lhp-bpk-ri.rekomendasi.index', $row['id']) }}" title="Rekomendasi & Rencana Aksi"
                    class="inline-flex items-center gap-1 whitespace-nowrap rounded border border-cyan-500 px-2 py-1.5 text-xs font-semibold text-cyan-600 hover:bg-cyan-50">
                    Rekomendasi ({{ $row['jumlah_rekomendasi'] ?? 0 }})
                </a>
            @endif
            @if ($bisaKelola)
                <button type="button" data-repeater-remove title="Hapus temuan"
                    class="rounded border border-red-500 p-2 text-red-500 hover:bg-red-50">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            @endif
        </div>
    </td>
</tr>
