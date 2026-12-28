{{--
    Satu blok Sub Objek Pemeriksaan beserta tabel Temuannya.
    Blok ini sekaligus baris repeater Sub Objek (placeholder "__S__") dan
    wadah repeater Temuan (placeholder "__T__").
--}}
@php
    $barisTemuan = $sub['temuan'] ?? [];
    $tersimpan = $temuanTersimpan->get((int) ($sub['id'] ?? 0)) ?? collect();
@endphp
<div data-repeater-row data-repeater data-repeater-placeholder="__T__" class="rounded-lg border border-slate-200">
    <div class="flex items-start gap-2 border-b border-slate-200 bg-slate-50 p-3">
        <div class="flex-1">
            @if (! empty($sub['id']))
                <input type="hidden" name="sub_objek[{{ $s }}][id]" value="{{ $sub['id'] }}">
            @endif
            <label class="mb-1 block text-xs font-semibold text-slate-600">Sub Objek Pemeriksaan <span class="text-red-500">*</span></label>
            <input class="{{ $input }}" name="sub_objek[{{ $s }}][nama_sub_objek]" type="text" required
                placeholder="Contoh: Kepatuhan terhadap Ketentuan Peraturan Perundang-undangan"
                value="{{ $sub['nama_sub_objek'] ?? '' }}" @disabled(! $bisaKelola)>
        </div>
        @if ($bisaKelola)
            <div class="flex gap-1.5 pt-5">
                <button type="button" data-repeater-add title="Tambah temuan"
                    class="rounded border border-green-500 p-2 text-green-500 hover:bg-green-50">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                </button>
                @if ($tersimpan->isEmpty())
                <button type="button" data-repeater-remove title="Hapus sub objek"
                    class="rounded border border-red-500 p-2 text-red-500 hover:bg-red-50">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                </button>
                @endif
            </div>
        @endif
    </div>

    <div class="overflow-x-auto p-2">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-600">
                    <th class="px-2 py-1.5 font-semibold">Judul Temuan <span class="text-red-500">*</span></th>
                    <th class="w-48 px-2 py-1.5 font-semibold">Nilai Temuan (Rp) <span class="text-red-500">*</span></th>
                    <th class="w-72 px-2 py-1.5 font-semibold">Paket Pekerjaan <span class="text-red-500">*</span></th>
                    <th class="w-44 px-2 py-1.5 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody data-repeater-rows data-next-index="{{ $barisTemuan ? max(array_map('intval', array_keys($barisTemuan))) + 1 : 0 }}">
                <tr class="hidden only:table-row">
                    <td colspan="4" class="px-2 py-3 text-center text-xs font-semibold text-slate-400">--- Belum Ada Data ----</td>
                </tr>
                @foreach ($tersimpan as $temuan)
                    <tr data-temuan-tersimpan class="align-top text-slate-700">
                        <td class="px-2 py-2">{{ $temuan->judul_temuan }}</td>
                        <td class="px-2 py-2">{{ \App\Services\Rupiah::format($temuan->nilai_temuan) }}</td>
                        <td class="px-2 py-2">{{ $temuan->paket_pekerjaan ?: '-' }}</td>
                        <td class="px-2 py-1.5">
                            <a href="{{ route('lhp-bpk-ri.rekomendasi.index', $temuan->id) }}" title="Rekomendasi & Rencana Aksi"
                                class="inline-flex items-center gap-1 whitespace-nowrap rounded border border-cyan-500 px-2 py-1.5 text-xs font-semibold text-cyan-600 hover:bg-cyan-50">
                                Rekomendasi ({{ $temuan->rekomendasis_count }})
                            </a>
                        </td>
                    </tr>
                @endforeach
                @foreach ($barisTemuan as $t => $row)
                    @include('lhp_bpk_ri.partials.temuan-row', ['s' => $s, 't' => $t, 'row' => $row])
                @endforeach
            </tbody>
        </table>
    </div>

    <template data-repeater-template>
        @include('lhp_bpk_ri.partials.temuan-row', ['s' => $s, 't' => '__T__', 'row' => []])
    </template>
</div>
