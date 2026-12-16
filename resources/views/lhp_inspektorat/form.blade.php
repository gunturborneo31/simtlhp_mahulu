@extends('layouts.app')

@php
    $isEdit = $lhp !== null;
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
    $label = 'mb-1 block text-sm font-medium text-slate-700';
    $tahunOptions = range(now()->year, 2014);
    $old = fn (string $key, $default = null) => old($key, $lhp?->{$key} ?? $default);
    $oldRupiah = fn (string $key, $default = null) => old($key) ?? (($nilai = $lhp?->{$key} ?? $default) === null ? '' : number_format((float) $nilai, 0, ',', '.'));
@endphp

@section('title', ($isEdit ? 'Edit' : 'Tambah') . ' LHP Inspektorat')
@section('page-title', 'Data LHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <a href="{{ route('lhp-inspektorat.index') }}" class="hover:text-sky-600">Inspektorat</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">{{ $isEdit ? 'Edit' : 'Tambah' }}</span>
@endsection

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <a href="{{ route('lhp-inspektorat.index') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            &larr; Kembali
        </a>

        <h2 class="mt-4 text-lg font-bold text-slate-800">{{ $isEdit ? 'Edit' : 'Tambah' }} LHP Inspektorat</h2>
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

        <form method="POST" enctype="multipart/form-data" class="mt-5 space-y-4"
            action="{{ $isEdit ? route('lhp-inspektorat.update', $lhp->id) : route('lhp-inspektorat.store') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="{{ $label }}" for="nomor_lhp">Nomor LHP <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="nomor_lhp" name="nomor_lhp" type="text" required placeholder="Masukkan Nomor LHP" value="{{ $old('nomor_lhp') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="tanggal_lhp">Tanggal LHP <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="tanggal_lhp" name="tanggal_lhp" type="date" required value="{{ old('tanggal_lhp', $lhp?->tanggal_lhp?->format('Y-m-d')) }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="judul_laporan">Judul Laporan <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="judul_laporan" name="judul_laporan" type="text" required placeholder="Masukkan Judul Laporan" value="{{ $old('judul_laporan') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="tahun_pemeriksaan">Tahun Pemeriksaan <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="tahun_pemeriksaan" name="tahun_pemeriksaan" required>
                        @foreach ($tahunOptions as $tahun)
                            <option value="{{ $tahun }}" @selected((string) $old('tahun_pemeriksaan', session('tahun_aktif')) === (string) $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}" for="pagu_anggaran">Pagu Anggaran yang diawasi <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="pagu_anggaran" name="pagu_anggaran" type="text" inputmode="numeric" autocomplete="off" data-rupiah required placeholder="Masukkan Pagu Anggaran yang diawasi" value="{{ $oldRupiah('pagu_anggaran') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="tahun_anggaran_diawasi">Tahun Anggaran yang diawasi <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="tahun_anggaran_diawasi" name="tahun_anggaran_diawasi" required>
                        @foreach ($tahunOptions as $tahun)
                            <option value="{{ $tahun }}" @selected((string) $old('tahun_anggaran_diawasi', session('tahun_aktif')) === (string) $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-4">
                <div>
                    <label class="{{ $label }}" for="bidang_wilayah_kerja_id">Bidang/Wilayah Kerja <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="bidang_wilayah_kerja_id" name="bidang_wilayah_kerja_id" required>
                        <option value="">-- Pilih --</option>
                        @foreach ($bidangOptions as $id => $nama)
                            <option value="{{ $id }}" @selected((string) $old('bidang_wilayah_kerja_id') === (string) $id)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}" for="jenis_pengawasan_id">Jenis Pengawasan/Objek Pemeriksaan <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="jenis_pengawasan_id" name="jenis_pengawasan_id" required>
                        <option value="">-- Pilih --</option>
                        @foreach ($jenisPengawasanOptions as $id => $nama)
                            <option value="{{ $id }}" @selected((string) $old('jenis_pengawasan_id') === (string) $id)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}" for="jumlah_laporan">Jumlah Laporan <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="jumlah_laporan" name="jumlah_laporan" type="number" min="0" required value="{{ $old('jumlah_laporan', 1) }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="opd_id">Nama Objek Pemeriksaan <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="opd_id" name="opd_id" required data-searchable>
                        <option value="">-- Pilih --</option>
                        @foreach ($opdOptions as $id => $nama)
                            <option value="{{ $id }}" @selected((string) $old('opd_id') === (string) $id)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-[1fr_150px_180px_1fr]">
                <div>
                    <label class="{{ $label }}" for="judul_temuan">Judul Temuan <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="judul_temuan" name="judul_temuan" type="text" required placeholder="Masukkan Judul Temuan" value="{{ $old('judul_temuan') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="temuan_id">Kode Temuan <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="temuan_id" name="temuan_id" required data-searchable>
                        <option value="">-- Pilih --</option>
                        @foreach ($temuanOptions as $id => $kode)
                            <option value="{{ $id }}" @selected((string) $old('temuan_id') === (string) $id)>{{ $kode }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}" for="nilai_temuan">Nilai Temuan <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="nilai_temuan" name="nilai_temuan" type="text" inputmode="numeric" autocomplete="off" data-rupiah required value="{{ $oldRupiah('nilai_temuan', 0) }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="uraian_ringkas_penyebab">Uraian Ringkas Penyebab <span class="text-red-500">*</span></label>
                    <textarea class="{{ $input }}" id="uraian_ringkas_penyebab" name="uraian_ringkas_penyebab" rows="2" required placeholder="Masukkan Uraian Ringkas Penyebab">{{ $old('uraian_ringkas_penyebab') }}</textarea>
                </div>
            </div>

            @php
                $rekapFields = [
                    'jumlah_selesai' => ['Jumlah Selesai', 'S'],
                    'jumlah_dalam_proses' => ['Jumlah Dalam Proses', 'DP'],
                    'jumlah_belum_ditindaklanjuti' => ['Jumlah Belum Ditindaklanjuti', 'B'],
                    'jumlah_tidak_dapat_ditindaklanjuti' => ['Jumlah Tidak Dapat Ditindak Lanjuti dengan alasan yang Sah', 'TDDAS'],
                ];
            @endphp

            @unless ($isEdit)
                @php
                    $barisRekomendasi = old('rekomendasi', [[]]);
                @endphp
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
                                @include('lhp_inspektorat.partials.rekomendasi-row', ['index' => $index, 'row' => $row, 'isFirst' => $loop->first])
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if (old('rekomendasi'))
                    <p class="text-xs text-amber-600">File dokumen yang sudah dipilih perlu dipilih ulang setelah ada isian yang salah.</p>
                @endif

                <template data-repeater-template>
                    @include('lhp_inspektorat.partials.rekomendasi-row', ['index' => '__INDEX__', 'row' => [], 'isFirst' => false])
                </template>
            @endunless

            <div class="grid gap-4 md:grid-cols-6">
                <div>
                    <label class="{{ $label }}" for="jumlah_rekomendasi">Jumlah Rekomendasi</label>
                    <input class="{{ $input }} bg-slate-50" id="jumlah_rekomendasi" type="number" readonly tabindex="-1" data-repeater-count
                        value="{{ $isEdit ? $lhp->jumlah_rekomendasi : count($barisRekomendasi) }}">
                </div>
                @foreach ($rekapFields as $field => [$fieldLabel, $kode])
                    <div>
                        <label class="{{ $label }}" for="{{ $field }}">{{ $fieldLabel }}</label>
                        <input class="{{ $input }} bg-slate-50" id="{{ $field }}" type="number" readonly tabindex="-1"
                            data-rekap-kategori="{{ $kode }}" value="{{ $isEdit ? $lhp->{$field} : 0 }}">
                    </div>
                @endforeach
                <div>
                    <label class="{{ $label }}" for="jumlah_sisa">Jumlah Sisa yang belum ditindaklanjuti</label>
                    <input class="{{ $input }} bg-slate-50" id="jumlah_sisa" type="number" readonly tabindex="-1"
                        data-rekap-sisa value="{{ $isEdit ? $lhp->jumlah_sisa : 0 }}">
                    <p class="mt-1 text-xs text-slate-500">(Jumlah Dalam Proses + Belum ditindaklanjuti)</p>
                </div>
            </div>
            <p class="-mt-2 text-xs text-slate-500">
                Jumlah di atas dihitung otomatis dari Kategori setiap rekomendasi{{ $isEdit ? ' (ubah lewat tombol Kelola Rekomendasi)' : '' }}.
            </p>

            <div class="grid gap-4 md:grid-cols-3">
                @foreach (\App\Models\LhpInspektorat::LABEL_NILAI_TINDAK_LANJUT as $field => $fieldLabel)
                    <div>
                        <label class="{{ $label }}" for="{{ $field }}">{{ $fieldLabel }}</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-500">Rp</span>
                            <input class="{{ $input }} pl-10" id="{{ $field }}" name="{{ $field }}" type="text" inputmode="numeric" autocomplete="off" data-rupiah
                                placeholder="0" value="{{ $oldRupiah($field, 0) }}">
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="{{ $label }}" for="nomor_st">Nomor ST <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="nomor_st" name="nomor_st" type="text" required placeholder="Masukkan Nomor ST" value="{{ $old('nomor_st') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="tanggal_st">Tanggal ST <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="tanggal_st" name="tanggal_st" type="date" required value="{{ old('tanggal_st', $lhp?->tanggal_st?->format('Y-m-d')) }}">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit"
                    class="rounded-lg bg-sky-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-sky-700">Simpan</button>
            </div>
        </form>
    </div>
@endsection
