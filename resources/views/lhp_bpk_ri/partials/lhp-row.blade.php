{{--
    Satu baris LHP pada form LHP BPK RI.
    $index: kunci array atau "__INDEX__"; $row: nilai baris (old() atau data tersimpan).
    Menghapus baris LHP yang sudah tersimpan ikut menghapus Sub Objek & Temuannya saat disimpan.
--}}
<tr data-repeater-row class="align-top">
    <td class="px-2 py-2">
        @if (! empty($row['id']))
            <input type="hidden" name="lhp[{{ $index }}][id]" value="{{ $row['id'] }}">
        @endif
        <input class="{{ $input }}" name="lhp[{{ $index }}][nomor_lhp]" type="text" required placeholder="Masukkan Nomor LHP" value="{{ $row['nomor_lhp'] ?? '' }}">
    </td>
    <td class="px-2 py-2">
        <input class="{{ $input }}" name="lhp[{{ $index }}][tanggal_lhp]" type="date" required value="{{ $row['tanggal_lhp'] ?? '' }}">
    </td>
    {{-- Saat Tambah, OPD LHP diambil dari OPD rekomendasi di Matriks; diubah lewat Edit. --}}
    @if ($isEdit)
        <td class="px-2 py-2">
            <select class="{{ $input }}" name="lhp[{{ $index }}][opd_id]" required data-searchable>
                <option value="">-- Pilih OPD --</option>
                @foreach ($opdOptions as $id => $nama)
                    <option value="{{ $id }}" @selected((string) ($row['opd_id'] ?? '') === (string) $id)>{{ $nama }}</option>
                @endforeach
            </select>
        </td>
    @endif
    <td class="px-2 py-2">
        <input class="{{ $input }}" name="lhp[{{ $index }}][judul_laporan]" type="text" placeholder="Masukkan Judul Laporan" value="{{ $row['judul_laporan'] ?? '' }}">
    </td>
    <td class="px-2 py-2">
        <select class="{{ $input }}" name="lhp[{{ $index }}][tahun_pemeriksaan]" required>
            @foreach ($tahunOptions as $tahun)
                <option value="{{ $tahun }}" @selected((string) ($row['tahun_pemeriksaan'] ?? $tahunAktif) === (string) $tahun)>{{ $tahun }}</option>
            @endforeach
        </select>
    </td>
    <td class="px-2 py-2">
        <button type="button" data-repeater-remove title="Hapus LHP"
            class="rounded border border-red-500 p-2 text-red-500 hover:bg-red-50">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>
    </td>
</tr>
