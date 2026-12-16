@php
    $idSetoran = $isianSetoran['id'] ?? null;
    $berkasTersimpan = $idSetoran ? (($dokumenSetoran ?? collect())->get((int) $idSetoran) ?? collect()) : collect();
    $namaSetoran = "{$namaAwal}[{$i}][setoran][{$j}]";
@endphp
<div data-repeater-row data-setoran-row class="rounded-lg border border-slate-200 bg-slate-50 p-2.5">
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-semibold text-slate-700">Setoran ke-<span data-setoran-nomor></span></span>
        <button type="button" data-repeater-remove title="Hapus setoran"
            @if ($idSetoran) data-konfirmasi-hapus="Setoran ini sudah tersimpan. Bila dibuang, nilai setoran dan dokumennya ikut dihapus saat Simpan. Lanjutkan?" @endif
            class="rounded border border-red-400 bg-white px-2 py-0.5 text-[11px] font-semibold text-red-500 hover:bg-red-50">Hapus</button>
    </div>
    @if ($idSetoran)
        <input type="hidden" name="{{ $namaSetoran }}[id]" value="{{ $idSetoran }}">
    @endif
    <div class="mt-2 grid grid-cols-[10rem_minmax(0,1fr)] items-start gap-3">
        <div>
            <span class="mb-1 block text-[11px] font-medium text-slate-500" data-pj-label data-pj-label-uang="Nilai Setoran (Rp)" data-pj-label-administrasi="Jumlah Setoran">Nilai Setoran (Rp)</span>
            <input class="w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-200"
                name="{{ $namaSetoran }}[nilai_selesai]" type="text" inputmode="numeric" autocomplete="off" data-rupiah data-setoran-nilai
                data-pj-input-label-uang="Nilai Selesai/Setoran Penanggung Jawab"
                data-pj-input-label-administrasi="Jumlah Selesai/Setoran Penanggung Jawab"
                aria-label="Nilai Selesai/Setoran Penanggung Jawab" placeholder="0" value="{{ $isianSetoran['nilai_selesai'] ?? '' }}">
        </div>
        <div class="min-w-0">
            <span class="mb-1 block text-[11px] font-medium text-slate-500">Dokumen Bukti</span>
            @include('lhp_inspektorat.partials.input-dokumen', [
                'name' => "{$namaSetoran}[dokumen]",
                'pakaiKeterangan' => true,
                'keteranganAwal' => $isianSetoran['dokumen'][0]['keterangan'] ?? '',
            ])
            @if ($berkasTersimpan->isNotEmpty())
                <div class="mt-2 border-t border-slate-200 pt-2">
                    <p class="text-[11px] font-semibold text-slate-600">File tersimpan <span class="font-normal text-slate-500">(centang Hapus untuk membuang)</span></p>
                    @include('lhp_inspektorat.partials.daftar-dokumen-ringkas', ['daftarBerkas' => $berkasTersimpan, 'mode' => 'centang'])
                </div>
            @endif
        </div>
    </div>
</div>
