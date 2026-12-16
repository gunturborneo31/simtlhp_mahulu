{{--
    Satu blok temuan pada form Tambah/Edit LHP: isian temuan lalu kartu-kartu rekomendasi; setiap rekomendasi memuat
    Upload TLHP dan Penanggung Jawab-nya sendiri. Jumlah & nominal per temuan tidak diisi di sini (lihat panel Akumulasi).
    Blok bisa ditambah lewat tombol "+ Temuan" sehingga satu LHP baru langsung memuat banyak temuan.
    $t: kunci temuan (angka, atau "__TEMUAN__" untuk template JS)
    $isian: nilai lama blok dari old('temuan.$t'), boleh kosong
    $nomor: nomor urut yang ditampilkan (null untuk template; diperbarui JS)
    $bisaDihapus: blok pertama tidak bisa dihapus
    $temuanModel: temuan tersimpan yang sedang diubah (form Edit LHP), null untuk temuan baru
--}}
@php
    $temuanModel ??= null;
    $barisRekomendasi = $isian['rekomendasi'] ?? [[]];
    $barisRekomendasi = $barisRekomendasi === [] ? [[]] : $barisRekomendasi;
    $pesanPenanggungJawab = $errors->first("temuan.{$t}.penanggung_jawab");
    // Nominal tindak lanjut tersimpan, dipakai panel Akumulasi untuk temuan yang tidak memiliki penanggung jawab.
    $nominalTersimpan = collect(array_keys(\App\Models\LhpInspektorat::LABEL_NILAI_TINDAK_LANJUT))
        ->mapWithKeys(fn (string $kolom) => [$kolom => (int) round((float) ($temuanModel?->{$kolom} ?? 0))])->all();
@endphp
<div data-repeater-row data-blok-temuan data-nominal-tersimpan='@json($nominalTersimpan)' class="rounded-lg border border-sky-200 bg-sky-50/40 p-4">
    @if (! empty($isian['id']))
        <input type="hidden" name="temuan[{{ $t }}][id]" value="{{ $isian['id'] }}">
    @endif
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <h3 class="font-semibold text-slate-800">Temuan <span data-nomor-temuan>{{ $nomor }}</span></h3>
            <p class="mt-0.5 text-xs text-slate-500">Isi temuan beserta minimal satu rekomendasinya.</p>
        </div>
        @if ($bisaDihapus)
            <button type="button" data-repeater-remove
                @if (! empty($isian['id'])) data-konfirmasi-hapus="Temuan ini sudah tersimpan. Bila dibuang, temuan beserta semua rekomendasi, dokumen, dan file TLHP-nya akan dihapus saat Simpan. Lanjutkan?" @endif
                class="rounded-lg border border-red-500 px-3 py-1.5 text-xs font-semibold text-red-500 hover:bg-red-50">Hapus Temuan Ini</button>
        @endif
    </div>

    <div class="mt-3 space-y-4">
        @include('lhp_inspektorat.partials.isian-temuan', ['temuan' => $temuanModel, 'kunci' => 'temuan_'.$t, 'namaAwal' => "temuan[{$t}]"])

        <div data-repeater class="space-y-3">
            <div data-repeater-rows data-next-index="{{ max(array_map('intval', array_keys($barisRekomendasi))) + 1 }}" class="space-y-3">
                @foreach ($barisRekomendasi as $r => $row)
                    @include('lhp_inspektorat.partials.rekomendasi-kartu', ['t' => $t, 'r' => $r, 'row' => is_array($row) ? $row : [], 'bisaDihapus' => true])
                @endforeach
            </div>
            <template data-repeater-template>
                @include('lhp_inspektorat.partials.rekomendasi-kartu', ['t' => $t, 'r' => '__INDEX__', 'row' => [], 'bisaDihapus' => true])
            </template>
            <button type="button" data-repeater-add data-tambah-rekomendasi
                class="rounded-lg border border-green-500 px-3 py-1.5 text-xs font-semibold text-green-600 hover:bg-green-50">+ Rekomendasi</button>
        </div>

        <p data-pj-status class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs {{ $pesanPenanggungJawab ? 'font-semibold text-red-600' : 'text-slate-500' }}">
            {{ $pesanPenanggungJawab ?: 'Belum ada penanggung jawab.' }}
        </p>

        @if ($temuanModel && $temuanModel->berkasTlhp->isNotEmpty())
            <div class="space-y-2">
                <p class="text-sm font-semibold text-slate-700">File TLHP Temuan tersimpan ({{ $temuanModel->berkasTlhp->count() }})</p>
                @include('lhp_inspektorat.partials.daftar-tlhp', ['daftarBerkas' => $temuanModel->berkasTlhp, 'labelBerkas' => 'file TLHP temuan', 'bisaHapus' => false, 'pilihHapus' => true])
                <p class="text-xs text-slate-500">File TLHP lama milik temuan. Upload TLHP baru dilakukan di setiap rekomendasi. Centang <span class="font-semibold">Hapus</span> untuk membuang file.</p>
            </div>
        @endif
    </div>
</div>
