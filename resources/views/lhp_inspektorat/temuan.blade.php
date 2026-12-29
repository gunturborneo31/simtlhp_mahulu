@extends('layouts.app')

@section('title', 'Kelola Temuan & Rekomendasi LHP Inspektorat')
@section('page-title', 'Data LHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <a href="{{ route('lhp-inspektorat.index') }}" class="hover:text-sky-600">Inspektorat</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">Temuan &amp; Rekomendasi</span>
@endsection

@php
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
    $labelKecil = 'mb-1 block text-xs font-medium text-slate-600';
    $formAktif = old('_form');
    $barisRekomendasiBaru = $formAktif === 'temuan-baru' ? old('rekomendasi', [[]]) : [[]];
@endphp

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('lhp-inspektorat.index') }}"
                class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                &larr; Kembali
            </a>
            <a href="{{ route('lhp-inspektorat.edit', $lhp->id) }}"
                class="rounded-lg border border-sky-500 px-4 py-2 text-sm font-semibold text-sky-600 hover:bg-sky-50">Edit Data LHP</a>
        </div>

        <h2 class="mt-4 text-lg font-bold text-slate-800">Kelola Temuan &amp; Rekomendasi LHP</h2>

        <div class="mt-3 rounded-lg border border-amber-300 bg-amber-50/50 px-4 py-3 text-sm">
            <p class="font-semibold text-amber-600">&#9432; Informasi LHP :</p>
            <ul class="mt-1 list-inside list-disc text-slate-700">
                <li>Nomor LHP = {{ $lhp->nomor_lhp }}</li>
                <li>Tanggal LHP = {{ $lhp->tanggal_lhp->locale('id')->translatedFormat('d F Y') }}</li>
                <li>Judul Laporan = {{ $lhp->judul_laporan }}</li>
                <li>Objek Pemeriksaan = {{ $lhp->opd?->nama ?? '-' }}</li>
                <li>Jumlah Temuan = {{ $lhp->temuans->count() }}, Jumlah Rekomendasi = {{ $lhp->temuans->sum(fn ($temuan) => $temuan->rekomendasis->count()) }}</li>
            </ul>
            <p class="mt-2 text-xs text-slate-500">Data LHP di atas berlaku untuk semua temuan di halaman ini, jadi tidak perlu diisi ulang per temuan.</p>
        </div>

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

        <section id="upload-tlhp" class="mt-6 space-y-3 rounded-xl border border-slate-200 p-4">
            <h3 class="font-semibold text-slate-800">File Upload LHP ({{ $lhp->berkasTlhp->count() }})</h3>
            @include('lhp_inspektorat.partials.daftar-tlhp', ['lhp' => $lhp, 'bisaHapus' => true])

            <form method="POST" enctype="multipart/form-data" action="{{ route('lhp-inspektorat.tlhp.store', $lhp->id) }}" class="space-y-3">
                @csrf
                <input type="hidden" name="_form" value="tlhp">
                @include('lhp_inspektorat.partials.upload-tlhp', ['pakaiOld' => $formAktif === 'tlhp'])
                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Unggah File LHP</button>
            </form>
        </section>

        <div class="mt-6 space-y-5">
            @forelse ($lhp->temuans as $temuan)
                <section data-temuan="{{ $temuan->id }}" class="rounded-xl border border-slate-200">
                    <div class="flex flex-wrap items-start justify-between gap-3 rounded-t-xl bg-slate-50 px-4 py-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-sky-600">Temuan {{ $loop->iteration }}</p>
                            <p class="font-semibold text-slate-800">{{ $temuan->judul_temuan }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Kode {{ $temuan->temuan?->kode_lengkap ?? '-' }}
                                &middot; Nilai Rp {{ \App\Services\Rupiah::format($temuan->nilai_temuan) }}
                                &middot; {{ $temuan->rekomendasis->count() }} rekomendasi
                            </p>
                        </div>
                        <div class="flex gap-1.5">
                            <button type="button" data-show-target="[data-ubah-temuan='{{ $temuan->id }}']"
                                class="rounded-lg border border-sky-500 px-3 py-1.5 text-xs font-semibold text-sky-600 hover:bg-sky-50">Ubah Temuan</button>
                            <button type="button" title="Hapus temuan beserta rekomendasinya"
                                data-delete data-delete-action="{{ route('lhp-inspektorat.temuan.destroy', [$lhp->id, $temuan->id]) }}"
                                data-delete-name="temuan &quot;{{ \Illuminate\Support\Str::limit($temuan->judul_temuan, 40) }}&quot; beserta seluruh rekomendasinya"
                                class="rounded-lg border border-red-500 px-3 py-1.5 text-xs font-semibold text-red-500 hover:bg-red-50">Hapus Temuan</button>
                        </div>
                    </div>

                    <div class="space-y-3 p-4">
                        <form data-ubah-temuan="{{ $temuan->id }}" method="POST" action="{{ route('lhp-inspektorat.temuan.update', [$lhp->id, $temuan->id]) }}"
                            class="{{ $formAktif === 'temuan-'.$temuan->id ? '' : 'hidden' }} space-y-3 rounded-lg border border-sky-200 bg-sky-50/40 p-4">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_form" value="temuan-{{ $temuan->id }}">
                            <input type="hidden" name="_versi" value="{{ $formAktif === 'temuan-'.$temuan->id ? old('_versi') : \App\Services\VersiData::baris($temuan) }}">
                            @include('lhp_inspektorat.partials.isian-temuan', ['temuan' => $temuan, 'kunci' => (string) $temuan->id, 'pakaiOld' => $formAktif === 'temuan-'.$temuan->id])
                            @include('lhp_inspektorat.partials.rekap-temuan', ['temuan' => $temuan, 'kunci' => 'ubah_'.$temuan->id, 'pakaiOld' => $formAktif === 'temuan-'.$temuan->id])
                            <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan Temuan</button>
                        </form>

                        @if ($temuan->uraian_ringkas_penyebab)
                            <p class="text-sm text-slate-600"><span class="font-medium text-slate-700">Uraian Ringkas Penyebab:</span> {{ $temuan->uraian_ringkas_penyebab }}</p>
                        @endif

                        @include('lhp_inspektorat.partials.daftar-penanggung-jawab', ['temuan' => $temuan])
                        <p class="text-xs text-slate-500">Daftar penanggung jawab diubah lewat <a href="{{ route('lhp-inspektorat.edit', $lhp->id) }}" class="font-semibold text-sky-600 underline">Edit LHP</a>.</p>

                        @include('lhp_inspektorat.partials.ringkasan-rekap-temuan', ['temuan' => $temuan])

                        <div data-tlhp-temuan="{{ $temuan->id }}" class="space-y-2 rounded-lg border border-emerald-200 p-3">
                            <h4 class="text-sm font-semibold text-slate-800">File TLHP Temuan {{ $loop->iteration }} ({{ $temuan->berkasTlhp->count() }})</h4>
                            @include('lhp_inspektorat.partials.daftar-tlhp', ['lhp' => $lhp, 'daftarBerkas' => $temuan->berkasTlhp, 'labelBerkas' => 'file TLHP temuan', 'bisaHapus' => true])
                        </div>

                        @if ($temuan->rekomendasis->isEmpty())
                            <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-700">Temuan ini belum memiliki rekomendasi. LHP baru bisa diajukan bila setiap temuan memiliki minimal satu rekomendasi.</p>
                        @endif

                        @foreach ($temuan->rekomendasis as $rekomendasi)
                            <form method="POST" enctype="multipart/form-data"
                                action="{{ route('lhp-inspektorat.rekomendasi.update', [$lhp->id, $rekomendasi->id]) }}"
                                class="grid gap-3 rounded-lg border border-slate-200 p-4 md:grid-cols-[1fr_140px_140px_160px_180px_200px_auto]">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="_versi" value="{{ \App\Services\VersiData::baris($rekomendasi) }}">
                                <div class="empty:hidden md:col-span-full">@include('lhp_inspektorat.partials.peringatan-kategori', ['pesan' => $rekomendasi->peringatanKategori()])</div>
                                <div>
                                    <label class="{{ $labelKecil }}">Uraian Rekomendasi {{ $loop->iteration }} <span class="text-red-500">*</span></label>
                                    <textarea class="{{ $input }}" name="uraian_rekomendasi" rows="2" required>{{ $rekomendasi->uraian_rekomendasi }}</textarea>
                                </div>
                                <div>
                                    <label class="{{ $labelKecil }}">Kode Rekomendasi <span class="text-red-500">*</span></label>
                                    <select class="{{ $input }}" name="rekomendasi_id" required>
                                        @if ($rekomendasi->rekomendasi_id === null)
                                            <option value="">-- Pilih --</option>
                                        @endif
                                        @foreach ($rekomendasiOptions as $id => $kode)
                                            <option value="{{ $id }}" @selected($rekomendasi->rekomendasi_id === $id)>{{ $kode }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="{{ $labelKecil }}">Jenis Rekomendasi <span class="text-red-500">*</span></label>
                                    <select class="{{ $input }}" name="jenis_rekomendasi" required>
                                        <option value="{{ \App\Models\LhpInspektoratRekomendasi::JENIS_UANG }}" @selected($rekomendasi->jenis_rekomendasi === \App\Models\LhpInspektoratRekomendasi::JENIS_UANG)>Uang</option>
                                        <option value="{{ \App\Models\LhpInspektoratRekomendasi::JENIS_ADMINISTRASI }}" @selected($rekomendasi->jenis_rekomendasi === \App\Models\LhpInspektoratRekomendasi::JENIS_ADMINISTRASI)>Administrasi</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="{{ $labelKecil }}">Kategori <span class="text-red-500">*</span></label>
                                    <select class="{{ $input }}" name="jenis_status_id" required>
                                        @if ($rekomendasi->jenis_status_id === null)
                                            <option value="">-- Pilih --</option>
                                        @endif
                                        @foreach ($kategoriOptions as $id => $kode)
                                            <option value="{{ $id }}" @selected($rekomendasi->jenis_status_id === $id)>{{ $kode }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="{{ $labelKecil }}">Jenis Kerugian <span class="text-red-500">*</span></label>
                                    <select class="{{ $input }}" name="jenis_kerugian_id" required>
                                        @if ($rekomendasi->jenis_kerugian_id === null)
                                            <option value="">-- Pilih --</option>
                                        @endif
                                        @foreach ($jenisKerugianOptions as $id => $nama)
                                            <option value="{{ $id }}" @selected($rekomendasi->jenis_kerugian_id === $id)>{{ $nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="{{ $labelKecil }}">Dokumen</label>
                                    @include('lhp_inspektorat.partials.input-dokumen', ['name' => 'dokumen'])
                                    @include('lhp_inspektorat.partials.daftar-dokumen-ringkas', ['daftarBerkas' => $rekomendasi->berkasDokumen, 'mode' => 'hapus', 'labelBerkas' => 'dokumen rekomendasi'])
                                </div>
                                <div class="flex items-end gap-1.5">
                                    <button type="submit" title="Simpan"
                                        class="rounded-lg bg-sky-600 px-3 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan</button>
                                    <button type="button" title="Hapus"
                                        data-delete data-delete-action="{{ route('lhp-inspektorat.rekomendasi.destroy', [$lhp->id, $rekomendasi->id]) }}"
                                        data-delete-name="{{ \Illuminate\Support\Str::limit($rekomendasi->uraian_rekomendasi, 30) }}"
                                        class="rounded-lg border border-red-500 px-3 py-2 text-sm font-semibold text-red-500 hover:bg-red-50">Hapus</button>
                                </div>
                                <div class="md:col-span-full">
                                    <label class="{{ $labelKecil }}">Dokumen Bahan Tindak Lanjut yang Harus Ada</label>
                                    <textarea class="{{ $input }}" name="dokumen_bahan_tl" rows="2">{{ $rekomendasi->dokumen_bahan_tl }}</textarea>
                                </div>
                            </form>
                        @endforeach

                        @php
                            $formRekomendasiBaru = 'rekomendasi-baru-'.$temuan->id;
                            $oldIni = fn (string $kolom) => $formAktif === $formRekomendasiBaru ? old($kolom) : null;
                        @endphp
                        <button type="button" data-show-target="[data-rekomendasi-baru='{{ $temuan->id }}']"
                            class="rounded-lg border border-green-500 px-3 py-1.5 text-xs font-semibold text-green-600 hover:bg-green-50">+ Tambah Rekomendasi untuk Temuan {{ $loop->iteration }}</button>
                        <form data-rekomendasi-baru="{{ $temuan->id }}" method="POST" enctype="multipart/form-data"
                            action="{{ route('lhp-inspektorat.rekomendasi.store', [$lhp->id, $temuan->id]) }}"
                            class="{{ $formAktif === $formRekomendasiBaru ? '' : 'hidden' }} grid gap-3 rounded-lg border border-green-200 bg-green-50/40 p-4 md:grid-cols-[1fr_140px_140px_160px_180px_200px_auto]">
                            @csrf
                            <input type="hidden" name="_form" value="{{ $formRekomendasiBaru }}">
                            <div>
                                <label class="{{ $labelKecil }}">Uraian Rekomendasi <span class="text-red-500">*</span></label>
                                <textarea class="{{ $input }}" name="uraian_rekomendasi" rows="2" required placeholder="Masukkan Uraian Rekomendasi">{{ $oldIni('uraian_rekomendasi') }}</textarea>
                            </div>
                            <div>
                                <label class="{{ $labelKecil }}">Kode Rekomendasi <span class="text-red-500">*</span></label>
                                <select class="{{ $input }}" name="rekomendasi_id" required>
                                    <option value="">--</option>
                                    @foreach ($rekomendasiOptions as $id => $kode)
                                        <option value="{{ $id }}" @selected((string) $oldIni('rekomendasi_id') === (string) $id)>{{ $kode }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="{{ $labelKecil }}">Jenis Rekomendasi <span class="text-red-500">*</span></label>
                                <select class="{{ $input }}" name="jenis_rekomendasi" required>
                                    <option value="{{ \App\Models\LhpInspektoratRekomendasi::JENIS_UANG }}" @selected($oldIni('jenis_rekomendasi') === \App\Models\LhpInspektoratRekomendasi::JENIS_UANG)>Uang</option>
                                    <option value="{{ \App\Models\LhpInspektoratRekomendasi::JENIS_ADMINISTRASI }}" @selected($oldIni('jenis_rekomendasi') === \App\Models\LhpInspektoratRekomendasi::JENIS_ADMINISTRASI)>Administrasi</option>
                                </select>
                            </div>
                            <div>
                                <label class="{{ $labelKecil }}">Kategori <span class="text-red-500">*</span></label>
                                <select class="{{ $input }}" name="jenis_status_id" required>
                                    <option value="">--Pilih Kategori--</option>
                                    @foreach ($kategoriOptions as $id => $kode)
                                        <option value="{{ $id }}" @selected((string) $oldIni('jenis_status_id') === (string) $id)>{{ $kode }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="{{ $labelKecil }}">Jenis Kerugian <span class="text-red-500">*</span></label>
                                <select class="{{ $input }}" name="jenis_kerugian_id" required>
                                    <option value="">--Pilih Jenis Kerugian--</option>
                                    @foreach ($jenisKerugianOptions as $id => $nama)
                                        <option value="{{ $id }}" @selected((string) $oldIni('jenis_kerugian_id') === (string) $id)>{{ $nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="{{ $labelKecil }}">Dokumen</label>
                                @include('lhp_inspektorat.partials.input-dokumen', ['name' => 'dokumen'])
                            </div>
                            <div class="self-end">
                                <button type="submit"
                                    class="rounded-lg bg-green-500 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600">Simpan</button>
                            </div>
                            <div class="md:col-span-full">
                                <label class="{{ $labelKecil }}">Dokumen Bahan Tindak Lanjut yang Harus Ada</label>
                                <textarea class="{{ $input }}" name="dokumen_bahan_tl" rows="2" placeholder="Mis. Bukti setor pajak (SSP) yang divalidasi bank">{{ $oldIni('dokumen_bahan_tl') }}</textarea>
                            </div>
                        </form>
                    </div>
                </section>
            @empty
                <p class="rounded-lg border border-slate-200 px-4 py-6 text-center font-semibold text-slate-500">--- Belum Ada Temuan ----</p>
            @endforelse
        </div>

        <section id="tambah-temuan" class="mt-8 rounded-xl border-2 border-dashed border-sky-300 p-4">
            <h3 class="font-semibold text-slate-800">+ Tambah Temuan pada LHP ini</h3>
            <p class="mt-0.5 text-xs text-slate-500">Cukup isi data temuan dan rekomendasinya. Nomor, tanggal, ST, dan objek pemeriksaan otomatis mengikuti LHP di atas.</p>

            <form method="POST" enctype="multipart/form-data" action="{{ route('lhp-inspektorat.temuan.store', $lhp->id) }}" data-repeater data-rekap-scope class="mt-3 space-y-4">
                @csrf
                <input type="hidden" name="_form" value="temuan-baru">
                @include('lhp_inspektorat.partials.isian-temuan', ['temuan' => null, 'kunci' => 'baru', 'pakaiOld' => $formAktif === 'temuan-baru'])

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
                        <tbody data-repeater-rows data-next-index="{{ max(array_map('intval', array_keys($barisRekomendasiBaru))) + 1 }}" class="divide-y divide-slate-100 align-top">
                            @foreach ($barisRekomendasiBaru as $index => $row)
                                @include('lhp_inspektorat.partials.rekomendasi-row', ['index' => $index, 'row' => $row, 'isFirst' => $loop->first])
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <template data-repeater-template>
                    @include('lhp_inspektorat.partials.rekomendasi-row', ['index' => '__INDEX__', 'row' => [], 'isFirst' => false])
                </template>

                @include('lhp_inspektorat.partials.rekap-temuan', ['temuan' => null, 'kunci' => 'baru', 'pakaiOld' => $formAktif === 'temuan-baru', 'dinamis' => true])

                <button type="submit" class="rounded-lg bg-sky-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-sky-700">Simpan Temuan</button>
            </form>
        </section>
    </div>
@endsection
