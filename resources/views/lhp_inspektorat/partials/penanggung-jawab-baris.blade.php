{{--
    Satu baris penanggung jawab: nama, nilai temuan, dan nilai selesai/setoran (diisi manual), serta
    nilai belum = nilai temuan - nilai selesai/setoran (otomatis, hanya-baca, dihitung ulang di server).
    $t: kunci temuan, $i: kunci baris (angka, atau "__PJ__" untuk template JS), $isianBaris: ['nama' => ..., 'nilai_temuan' => ..., ...]
--}}
@php
    $kelasInput = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
@endphp
<tr data-repeater-row data-pj-baris>
    <td class="px-3 py-2 text-slate-500" data-pj-nomor></td>
    <td class="px-3 py-2">
        <input class="{{ $kelasInput }}" name="temuan[{{ $t }}][penanggung_jawab][{{ $i }}][nama]" type="text" required maxlength="255"
            placeholder="Nama penanggung jawab" aria-label="Nama Penanggung Jawab" value="{{ $isianBaris['nama'] ?? '' }}">
    </td>
    @foreach (\App\Models\LhpInspektoratPenanggungJawab::LABEL_NILAI as $kolom => $labelNilai)
        <td class="px-3 py-2">
            @if ($kolom === \App\Models\LhpInspektoratPenanggungJawab::KOLOM_OTOMATIS)
                <input class="{{ $kelasInput }} bg-slate-50" type="text" readonly tabindex="-1" data-pj-nilai="{{ $kolom }}"
                    aria-label="{{ $labelNilai }} Penanggung Jawab (otomatis)" value="{{ $isianBaris[$kolom] ?? '0' }}">
                @continue
            @endif
            <input class="{{ $kelasInput }}" name="temuan[{{ $t }}][penanggung_jawab][{{ $i }}][{{ $kolom }}]" type="text" inputmode="numeric" autocomplete="off"
                data-rupiah data-pj-nilai="{{ $kolom }}" @if ($kolom === 'nilai_temuan') required @endif placeholder="0"
                aria-label="{{ $labelNilai }} Penanggung Jawab" value="{{ $isianBaris[$kolom] ?? '' }}">
        </td>
    @endforeach
    <td class="px-3 py-2">
        <button type="button" data-repeater-remove class="rounded-lg border border-red-500 px-2 py-1 text-xs font-semibold text-red-500 hover:bg-red-50">Hapus</button>
    </td>
</tr>
