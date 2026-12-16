@extends('layouts.app')

@section('title', 'Kelola Rekomendasi LHP Inspektorat')
@section('page-title', 'Data LHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <a href="{{ route('lhp-inspektorat.index') }}" class="hover:text-sky-600">Inspektorat</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">Rekomendasi</span>
@endsection

@php($input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200')

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <a href="{{ route('lhp-inspektorat.index') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            &larr; Kembali
        </a>

        <h2 class="mt-4 text-lg font-bold text-slate-800">Kelola Rekomendasi LHP</h2>

        <div class="mt-3 rounded-lg border border-amber-300 bg-amber-50/50 px-4 py-3 text-sm">
            <p class="font-semibold text-amber-600">&#9432; Informasi LHP :</p>
            <ul class="mt-1 list-inside list-disc text-slate-700">
                <li>Nomor LHP = {{ $lhp->nomor_lhp }}</li>
                <li>Tanggal LHP = {{ $lhp->tanggal_lhp->locale('id')->translatedFormat('d F Y') }}</li>
                <li>Judul Laporan = {{ $lhp->judul_laporan }}</li>
                <li>Judul Temuan = {{ $lhp->judul_temuan }}</li>
            </ul>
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

        <h3 class="mt-6 font-semibold text-slate-700">Tambah Rekomendasi</h3>
        <form method="POST" enctype="multipart/form-data" action="{{ route('lhp-inspektorat.temuan.store', $lhp->id) }}"
            class="mt-2 grid gap-3 rounded-lg border border-slate-200 p-4 md:grid-cols-[1fr_140px_160px_180px_200px_auto]">
            @csrf
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Uraian Rekomendasi <span class="text-red-500">*</span></label>
                <textarea class="{{ $input }}" name="uraian_rekomendasi" rows="2" required placeholder="Masukkan Uraian Rekomendasi">{{ old('uraian_rekomendasi') }}</textarea>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Kode Rekomendasi <span class="text-red-500">*</span></label>
                <select class="{{ $input }}" name="rekomendasi_id" required>
                    <option value="">--</option>
                    @foreach ($rekomendasiOptions as $id => $kode)
                        <option value="{{ $id }}" @selected((string) old('rekomendasi_id') === (string) $id)>{{ $kode }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Kategori <span class="text-red-500">*</span></label>
                <select class="{{ $input }}" name="jenis_status_id" required>
                    <option value="">--Pilih Kategori--</option>
                    @foreach ($kategoriOptions as $id => $kode)
                        <option value="{{ $id }}" @selected((string) old('jenis_status_id') === (string) $id)>{{ $kode }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Jenis Kerugian <span class="text-red-500">*</span></label>
                <select class="{{ $input }}" name="jenis_kerugian_id" required>
                    <option value="">--Pilih Jenis Kerugian--</option>
                    @foreach ($jenisKerugianOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('jenis_kerugian_id') === (string) $id)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Dokumen</label>
                @include('lhp_inspektorat.partials.input-dokumen', ['name' => 'dokumen'])
            </div>
            <div class="self-end">
                <button type="submit"
                    class="rounded-lg bg-green-500 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600">Simpan</button>
            </div>
            <div class="md:col-span-full">
                <label class="mb-1 block text-xs font-medium text-slate-600">Dokumen Bahan Tindak Lanjut yang Harus Ada</label>
                <textarea class="{{ $input }}" name="dokumen_bahan_tl" rows="2" placeholder="Mis. Bukti setor pajak (SSP) yang divalidasi bank">{{ old('dokumen_bahan_tl') }}</textarea>
            </div>
        </form>

        <h3 class="mt-6 font-semibold text-slate-700">Uraian Rekomendasi</h3>
        <div class="mt-2 space-y-3">
            @forelse ($lhp->rekomendasis as $rekomendasi)
                <form method="POST" enctype="multipart/form-data"
                    action="{{ route('lhp-inspektorat.temuan.update', [$lhp->id, $rekomendasi->id]) }}"
                    class="grid gap-3 rounded-lg border border-slate-200 p-4 md:grid-cols-[1fr_140px_160px_180px_200px_auto]">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Uraian Rekomendasi <span class="text-red-500">*</span></label>
                        <textarea class="{{ $input }}" name="uraian_rekomendasi" rows="2" required>{{ $rekomendasi->uraian_rekomendasi }}</textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Kode Rekomendasi <span class="text-red-500">*</span></label>
                        <select class="{{ $input }}" name="rekomendasi_id" required>
                            @foreach ($rekomendasiOptions as $id => $kode)
                                <option value="{{ $id }}" @selected($rekomendasi->rekomendasi_id === $id)>{{ $kode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Kategori <span class="text-red-500">*</span></label>
                        <select class="{{ $input }}" name="jenis_status_id" required>
                            @foreach ($kategoriOptions as $id => $kode)
                                <option value="{{ $id }}" @selected($rekomendasi->jenis_status_id === $id)>{{ $kode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Jenis Kerugian <span class="text-red-500">*</span></label>
                        <select class="{{ $input }}" name="jenis_kerugian_id" required>
                            @foreach ($jenisKerugianOptions as $id => $nama)
                                <option value="{{ $id }}" @selected($rekomendasi->jenis_kerugian_id === $id)>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Dokumen</label>
                        @include('lhp_inspektorat.partials.input-dokumen', ['name' => 'dokumen'])
                        @if ($rekomendasi->dokumen_path)
                            <a href="{{ route('lhp-inspektorat.dokumen', $rekomendasi->id) }}" class="text-xs text-cyan-600 hover:underline">Download dokumen saat ini</a>
                        @endif
                    </div>
                    <div class="flex items-end gap-1.5">
                        <button type="submit" title="Simpan"
                            class="rounded-lg bg-sky-600 px-3 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan</button>
                        <button type="button" title="Hapus"
                            data-delete data-delete-action="{{ route('lhp-inspektorat.temuan.destroy', [$lhp->id, $rekomendasi->id]) }}"
                            data-delete-name="{{ \Illuminate\Support\Str::limit($rekomendasi->uraian_rekomendasi, 30) }}"
                            class="rounded-lg border border-red-500 px-3 py-2 text-sm font-semibold text-red-500 hover:bg-red-50">Hapus</button>
                    </div>
                    <div class="md:col-span-full">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Dokumen Bahan Tindak Lanjut yang Harus Ada</label>
                        <textarea class="{{ $input }}" name="dokumen_bahan_tl" rows="2">{{ $rekomendasi->dokumen_bahan_tl }}</textarea>
                    </div>
                </form>
            @empty
                <p class="rounded-lg border border-slate-200 px-4 py-6 text-center font-semibold text-slate-500">--- Belum Ada Data ----</p>
            @endforelse
        </div>
    </div>
@endsection
