{{--
    Satu blok temuan (isian temuan + repeater rekomendasinya) pada form Tambah LHP.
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
@endphp
<div data-repeater-row data-blok-temuan data-rekap-scope class="rounded-lg border border-sky-200 bg-sky-50/40 p-4">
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

        <div data-repeater>
            <div class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-left text-slate-600">
                            <th class="px-3 py-2 font-semibold">Uraian Rekomendasi <span class="text-red-500">*</span></th>
                            <th class="w-56 px-3 py-2 font-semibold">Kode Rekomendasi <span class="text-red-500">*</span></th>
                            <th class="w-48 px-3 py-2 font-semibold">Kategori <span class="text-red-500">*</span></th>
                            <th class="w-44 px-3 py-2 font-semibold">Jenis Kerugian <span class="text-red-500">*</span></th>
                            <th class="w-52 px-3 py-2 font-semibold">Upload dokumen</th>
                            <th class="w-16 px-3 py-2 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody data-repeater-rows data-next-index="{{ max(array_map('intval', array_keys($barisRekomendasi))) + 1 }}" class="divide-y divide-slate-100 align-top">
                        @foreach ($barisRekomendasi as $index => $row)
                            @include('lhp_inspektorat.partials.rekomendasi-row', ['index' => $index, 'row' => $row, 'isFirst' => false, 'namaAwal' => "temuan[{$t}][rekomendasi]"])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <template data-repeater-template>
                @include('lhp_inspektorat.partials.rekomendasi-row', ['index' => '__INDEX__', 'row' => [], 'isFirst' => false, 'namaAwal' => "temuan[{$t}][rekomendasi]"])
            </template>
            <button type="button" data-repeater-add data-tambah-rekomendasi
                class="mt-2 rounded-lg border border-green-500 px-3 py-1.5 text-xs font-semibold text-green-600 hover:bg-green-50">+ Rekomendasi</button>
        </div>

        @if ($temuanModel && $temuanModel->berkasTlhp->isNotEmpty())
            <div class="space-y-2">
                <p class="text-sm font-semibold text-slate-700">File TLHP Temuan tersimpan ({{ $temuanModel->berkasTlhp->count() }})</p>
                @include('lhp_inspektorat.partials.daftar-tlhp', ['daftarBerkas' => $temuanModel->berkasTlhp, 'labelBerkas' => 'file TLHP temuan', 'bisaHapus' => false, 'pilihHapus' => true])
                <p class="text-xs text-slate-500">Centang <span class="font-semibold">Hapus</span> pada file yang ingin dibuang; file terhapus saat Simpan.</p>
            </div>
        @endif

        @include('lhp_inspektorat.partials.upload-tlhp', ['namaAwal' => "temuan[{$t}][tlhp]", 'idAwal' => "temuan_{$t}_tlhp", 'judul' => 'Upload TLHP Temuan', 'labelFile' => 'File TLHP'])

        @include('lhp_inspektorat.partials.rekap-temuan', ['temuan' => $temuanModel, 'namaAwal' => "temuan[{$t}]", 'kunci' => 'temuan_'.$t, 'dinamis' => true])

        @include('lhp_inspektorat.partials.penanggung-jawab', ['t' => $t, 'baris' => $isian['penanggung_jawab'] ?? []])
    </div>
</div>
