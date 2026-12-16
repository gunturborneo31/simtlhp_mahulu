@extends('layouts.app')

@php
    $isEdit = $st !== null;
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
    $label = 'mb-1 block text-sm font-medium text-slate-700';
    $tahunOptions = range(now()->year, 2014);
    $tahunAktif = session('tahun_aktif', auth()->user()->tahun_aktif ?? now()->year);
    $old = fn (string $key) => old($key, $st?->{$key});
    $oldTanggal = fn (string $key) => old($key, $st?->{$key}?->format('Y-m-d'));

    $barisAnggota = old('anggota', $isEdit ? $st->anggotas->pluck('nama')->all() : []) ?: [''];
    $barisLhp = old('lhp', $isEdit
        ? $st->lhps->map(fn ($lhp) => [
            'id' => $lhp->id,
            'nomor_lhp' => $lhp->nomor_lhp,
            'tanggal_lhp' => $lhp->tanggal_lhp?->format('Y-m-d'),
            'opd_id' => $lhp->opd_id,
            'judul_laporan' => $lhp->judul_laporan,
            'tahun_pemeriksaan' => $lhp->tahun_pemeriksaan,
        ])->all()
        : []) ?: [[]];
    $indexBerikutnya = fn (array $baris): int => max(array_map('intval', array_keys($baris))) + 1;

    // Matriks Pemantauan Tindak Lanjut (hanya saat tambah): temuan → rekomendasi per LHP.
    $barisTemuan = $isEdit ? [] : (array) old('temuan', []);
    $pilihanLhp = collect($barisLhp)->map(fn ($lhp, $kunci) => ($lhp['nomor_lhp'] ?? '') ?: 'LHP baris '.((int) $kunci + 1))->all();
@endphp

@section('title', ($isEdit ? 'Edit' : 'Tambah') . ' LHP BPK RI')
@section('page-title', 'Data LHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <a href="{{ route('lhp-bpk-ri.index') }}" class="hover:text-sky-600">BPK RI</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">{{ $isEdit ? 'Edit' : 'Tambah' }}</span>
@endsection

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <a href="{{ route('lhp-bpk-ri.index') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            &larr; Kembali
        </a>

        <h2 class="mt-4 text-lg font-bold text-slate-800">{{ $isEdit ? 'Edit' : 'Tambah' }} LHP BPK RI</h2>
        <p class="mt-1 text-sm font-semibold text-slate-600">Yang bertanda <span class="text-red-500">*</span> wajib diisi/dipilih.</p>

        @if ($errors->any())
            <div class="mt-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                <p class="font-semibold">Periksa kembali isian berikut:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" class="mt-5 space-y-4" @unless ($isEdit) data-matriks-form enctype="multipart/form-data" @endunless
            action="{{ $isEdit ? route('lhp-bpk-ri.update', $st->id) : route('lhp-bpk-ri.store') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            {{-- Surat Tugas hanya diisi/diubah lewat Edit; saat Tambah datanya diambil dari LHP pertama. --}}
            @if ($isEdit)
            <div class="grid gap-4 md:grid-cols-4">
                <div class="md:col-span-1">
                    <label class="{{ $label }}" for="nomor_st">Nomor ST <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="nomor_st" name="nomor_st" type="text" required placeholder="Masukkan Nomor ST" value="{{ $old('nomor_st') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="tanggal_st">Tanggal ST <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="tanggal_st" name="tanggal_st" type="date" required value="{{ $oldTanggal('tanggal_st') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="tanggal_mulai_st">Tanggal Mulai ST <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="tanggal_mulai_st" name="tanggal_mulai_st" type="date" required value="{{ $oldTanggal('tanggal_mulai_st') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="tanggal_berakhir_st">Tanggal Berakhir ST <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="tanggal_berakhir_st" name="tanggal_berakhir_st" type="date" required value="{{ $oldTanggal('tanggal_berakhir_st') }}">
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="{{ $label }}" for="perihal_surat_tugas">Perihal Surat Tugas <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="perihal_surat_tugas" name="perihal_surat_tugas" type="text" required placeholder="Masukkan Perihal Surat Tugas" value="{{ $old('perihal_surat_tugas') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="objek_pemeriksaan">Obyek Pemeriksaan</label>
                    <input class="{{ $input }}" id="objek_pemeriksaan" name="objek_pemeriksaan" type="text" placeholder="Contoh: LKPD TA 2015" value="{{ $old('objek_pemeriksaan') }}">
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="{{ $label }}" for="penanggung_jawab">Penanggung Jawab</label>
                    <input class="{{ $input }}" id="penanggung_jawab" name="penanggung_jawab" type="text" placeholder="Masukkan Penanggung Jawab" value="{{ $old('penanggung_jawab') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="pengendali_teknis">Pengendali Teknis</label>
                    <input class="{{ $input }}" id="pengendali_teknis" name="pengendali_teknis" type="text" placeholder="Masukkan Pengendali Teknis" value="{{ $old('pengendali_teknis') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="ketua_tim">Ketua Tim</label>
                    <input class="{{ $input }}" id="ketua_tim" name="ketua_tim" type="text" placeholder="Masukkan Ketua Tim" value="{{ $old('ketua_tim') }}">
                </div>
            </div>

            <div data-repeater class="rounded-lg border border-slate-200 p-3">
                <p class="{{ $label }}">Anggota</p>
                <div data-repeater-rows data-next-index="{{ $indexBerikutnya($barisAnggota) }}" class="space-y-2">
                    @foreach ($barisAnggota as $index => $nama)
                        @include('lhp_bpk_ri.partials.anggota-row', ['index' => $index, 'nama' => $nama, 'isFirst' => $loop->first])
                    @endforeach
                </div>
                <template data-repeater-template>
                    @include('lhp_bpk_ri.partials.anggota-row', ['index' => '__INDEX__', 'nama' => '', 'isFirst' => false])
                </template>
            </div>
            @endif

            <div data-repeater class="rounded-lg border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-3 py-2">
                    <p class="text-sm font-semibold text-slate-700">Daftar LHP <span class="text-red-500">*</span></p>
                    <button type="button" data-repeater-add
                        class="rounded-lg bg-green-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-600">+ Tambah LHP</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-slate-600">
                                <th class="w-48 px-2 py-2 font-semibold">Nomor LHP <span class="text-red-500">*</span></th>
                                <th class="w-40 px-2 py-2 font-semibold">Tanggal LHP <span class="text-red-500">*</span></th>
                                @if ($isEdit)
                                    <th class="w-72 px-2 py-2 font-semibold">OPD Penanggung Jawab <span class="text-red-500">*</span></th>
                                @endif
                                <th class="px-2 py-2 font-semibold">Judul Laporan</th>
                                <th class="w-28 px-2 py-2 font-semibold">Tahun Pemeriksaan <span class="text-red-500">*</span></th>
                                <th class="w-14 px-2 py-2 font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody data-repeater-rows data-next-index="{{ $indexBerikutnya($barisLhp) }}" class="divide-y divide-slate-100">
                            @foreach ($barisLhp as $index => $row)
                                @include('lhp_bpk_ri.partials.lhp-row', ['index' => $index, 'row' => $row])
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <template data-repeater-template>
                    @include('lhp_bpk_ri.partials.lhp-row', ['index' => '__INDEX__', 'row' => []])
                </template>
                @if ($isEdit)
                    <p class="px-3 pb-2 text-xs text-amber-600">Menghapus baris LHP yang sudah tersimpan juga menghapus Sub Objek dan Temuan di dalamnya.</p>
                @endif
            </div>

            @unless ($isEdit)
                @php
                    $th = 'border border-slate-300 px-1.5 py-1 text-center align-middle font-semibold';
                    $kosong = 'border border-slate-300 px-1 py-1';
                @endphp
                <div data-matriks data-impor-url="{{ route('lhp-bpk-ri.impor-matriks') }}" class="rounded-lg border border-slate-200">
                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-3 py-2">
                        <label for="file_matriks" class="text-xs font-semibold text-slate-600">Isi dari file Excel (.xlsx):</label>
                        <input id="file_matriks" type="file" accept=".xlsx,.xls" data-matriks-file
                            class="text-xs file:mr-2 file:rounded file:border-0 file:bg-slate-200 file:px-3 file:py-1.5 file:text-xs file:font-semibold">
                        <button type="button" data-matriks-impor
                            class="rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-700 disabled:opacity-50">Baca File</button>
                        <p data-matriks-pesan class="text-xs"></p>
                        <button type="button" data-matriks-tambah-temuan
                            class="ml-auto rounded-lg bg-green-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-600">+ Tambah Temuan</button>
                    </div>

                    <div class="px-3 pt-3">
                        <div class="flex items-start justify-between gap-4">
                            <p class="flex-1 text-center text-sm font-bold text-slate-800">MATRIKS PEMANTAUAN TINDAK LANJUT</p>
                            <p class="text-xs text-slate-600">Lampiran 1</p>
                        </div>
                        <p data-matriks-judul class="mt-1 text-center text-xs font-semibold text-slate-700"></p>
                    </div>

                    <div class="overflow-x-auto p-3">
                        <table data-matriks-tabel class="w-full min-w-[2300px] border-collapse text-xs">
                            <colgroup>
                                <col class="w-10"><col class="w-56"><col class="w-10"><col class="w-32">
                                <col class="w-80"><col class="w-10"><col class="w-32">
                                <col class="w-52">
                                <col class="w-80">
                                <col class="w-10"><col class="w-28"><col class="w-10"><col class="w-28">
                                <col class="w-10"><col class="w-28"><col class="w-10"><col class="w-28">
                                <col class="w-64"><col class="w-32"><col class="w-72"><col class="w-14">
                            </colgroup>
                            <thead class="bg-slate-100 text-slate-700">
                                <tr>
                                    <th rowspan="3" class="{{ $th }}">No</th>
                                    <th rowspan="2" colspan="3" class="{{ $th }}">Temuan Pemeriksaan</th>
                                    <th rowspan="2" colspan="3" class="{{ $th }}">Rekomendasi</th>
                                    <th rowspan="3" class="{{ $th }}">OPD Penanggung Jawab</th>
                                    <th rowspan="3" class="{{ $th }}">Tindak Lanjut Entitas yang Diperiksa</th>
                                    <th colspan="8" class="{{ $th }}">Hasil Pemantauan Tindak Lanjut</th>
                                    <th rowspan="3" class="{{ $th }}">Kesimpulan</th>
                                    <th rowspan="3" class="{{ $th }}">Nilai Penyerahan aset atau penyetoran uang ke kas negara/daerah</th>
                                    <th rowspan="3" class="{{ $th }}">Berkas Tindak Lanjut &amp; Keterangan</th>
                                    <th rowspan="4" class="{{ $th }} bg-slate-200">Aksi</th>
                                </tr>
                                <tr>
                                    <th colspan="2" class="{{ $th }}">Sesuai</th>
                                    <th colspan="2" class="{{ $th }}">Belum Sesuai</th>
                                    <th colspan="2" class="{{ $th }}">Belum Ditindaklanjuti</th>
                                    <th colspan="2" class="{{ $th }}">Tidak Dapat Ditindaklanjuti dengan alasan yang sah</th>
                                </tr>
                                <tr>
                                    <th class="{{ $th }}">Judul</th><th class="{{ $th }}">Jml</th><th class="{{ $th }}">Nilai</th>
                                    <th class="{{ $th }}">Uraian</th><th class="{{ $th }}">Jml</th><th class="{{ $th }}">Nilai</th>
                                    @foreach (range(1, 4) as $_)
                                        <th class="{{ $th }}">Jml</th><th class="{{ $th }}">Nilai</th>
                                    @endforeach
                                </tr>
                                <tr class="font-normal">
                                    @foreach (range(1, 19) as $nomorKolom)
                                        <th class="{{ $th }} font-normal italic text-slate-500">{{ $nomorKolom }}</th>
                                        @if ($nomorKolom === 7)
                                            {{-- Kolom tambahan (tidak ada di Lampiran 1), penomoran 1-18 tetap mengikuti Excel. --}}
                                            <th class="{{ $th }} font-normal italic text-slate-500">&ndash;</th>
                                        @endif
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody data-matriks-kosong>
                                <tr>
                                    <td colspan="21" class="{{ $kosong }} py-4 text-center font-semibold text-slate-400">--- Belum Ada Temuan. Klik "+ Tambah Temuan" atau isi dari file Excel ----</td>
                                </tr>
                            </tbody>
                            @foreach ($barisTemuan as $t => $row)
                                @include('lhp_bpk_ri.partials.matriks-temuan-block', ['t' => $t, 'row' => $row])
                            @endforeach
                            <tfoot data-matriks-jumlah data-next-t="{{ $barisTemuan ? $indexBerikutnya($barisTemuan) : 0 }}" class="bg-slate-100 font-semibold text-slate-700">
                                <tr>
                                    <td class="{{ $kosong }}"></td>
                                    <td class="{{ $kosong }} text-center">Jumlah</td>
                                    <td data-jumlah="temuan_jml" class="{{ $kosong }} text-center"></td>
                                    <td data-jumlah="temuan" class="{{ $kosong }} text-right"></td>
                                    <td class="{{ $kosong }} text-center">Jumlah</td>
                                    <td data-jumlah="rekomendasi_jml" class="{{ $kosong }} text-center"></td>
                                    <td data-jumlah="rekomendasi" class="{{ $kosong }} text-right"></td>
                                    <td class="{{ $kosong }}"></td>
                                    <td class="{{ $kosong }} text-center">Jumlah</td>
                                    @foreach (array_keys(\App\Models\LhpBpkRiTemuanRekomendasi::KOLOM_NILAI_STATUS) as $status)
                                        <td data-jumlah="{{ $status }}_jml" class="{{ $kosong }} text-center"></td>
                                        <td data-jumlah="{{ $status }}" class="{{ $kosong }} text-right"></td>
                                    @endforeach
                                    <td class="{{ $kosong }}"></td>
                                    <td data-jumlah="penyetoran" class="{{ $kosong }} text-right"></td>
                                    <td class="{{ $kosong }}"></td>
                                    <td class="{{ $kosong }}"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <template data-matriks-template-temuan>
                        @include('lhp_bpk_ri.partials.matriks-temuan-block', ['t' => '__T__', 'row' => []])
                    </template>
                    <template data-matriks-template-rekomendasi>
                        @include('lhp_bpk_ri.partials.matriks-rekomendasi-row', ['t' => '__T__', 'r' => '__R__', 'row' => [], 'temuan' => [], 'pertama' => false, 'jumlahBaris' => 1])
                    </template>
                </div>
            @endunless

            <div class="flex justify-end">
                <button type="submit"
                    class="rounded-lg bg-green-500 px-5 py-2 text-sm font-semibold text-white hover:bg-green-600">Simpan</button>
            </div>
        </form>
    </div>
@endsection
