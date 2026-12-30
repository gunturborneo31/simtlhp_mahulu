@extends('layouts.app')

@use('App\Models\LhpInspektoratRekomendasi')
@use('App\Models\Penomoran')
@php
    $isEdit = $penomoran !== null;
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
    $label = 'mb-1 block text-sm font-medium text-slate-700';
    $terima = collect(LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)->map(fn ($e) => '.'.$e)->implode(',');
@endphp

@section('title', ($isEdit ? 'Perbaiki' : 'Ajukan') . ' Nomor LHP/NHP')
@section('page-title', 'Penomoran LHP & NHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <a href="{{ route('penomoran.index') }}" class="hover:text-sky-600">Penomoran</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">{{ $isEdit ? 'Perbaiki' : 'Ajukan' }}</span>
@endsection

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <a href="{{ route('penomoran.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">&larr; Kembali</a>

        <h2 class="mt-4 text-lg font-bold text-slate-800">{{ $isEdit ? 'Perbaiki Pengajuan Nomor' : 'Ajukan Nomor LHP/NHP' }}</h2>
        <p class="mt-1 text-sm font-semibold text-slate-600">Yang bertanda <span class="text-red-500">*</span> wajib diisi/dipilih.</p>

        @if ($penomoran?->catatan)
            <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><span class="font-semibold">Dikembalikan petugas:</span> {{ $penomoran->catatan }}</p>
        @endif
        @include('penomoran._galat')

        <form method="POST" enctype="multipart/form-data" class="mt-5 space-y-4" action="{{ $isEdit ? route('penomoran.update', $penomoran->id) : route('penomoran.store') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="{{ $label }}" for="jenis_dokumen">Dokumen <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="jenis_dokumen" name="jenis_dokumen" required>
                        <option value="">-- Pilih --</option>
                        @foreach (Penomoran::JENIS_DOKUMEN as $kode => $teks)
                            <option value="{{ $kode }}" @selected(old('jenis_dokumen', $penomoran?->jenis_dokumen) === $kode)>{{ $teks }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}" for="kode_jenis">Jenis Kegiatan <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="kode_jenis" name="kode_jenis" required>
                        <option value="">-- Pilih --</option>
                        @foreach (Penomoran::KODE_JENIS as $kode => $teks)
                            <option value="{{ $kode }}" @selected(old('kode_jenis', $penomoran?->kode_jenis) === $kode)>{{ $kode }} - {{ $teks }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}" for="judul">Judul <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="judul" name="judul" type="text" required maxlength="255" placeholder="Judul LHP/NHP" value="{{ old('judul', $penomoran?->judul) }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="opd_id">Objek Pengawasan</label>
                    <select class="{{ $input }}" id="opd_id" name="opd_id" data-searchable>
                        <option value="">-- Tidak khusus satu OPD --</option>
                        @foreach ($opdOptions as $id => $nama)
                            <option value="{{ $id }}" @selected((string) old('opd_id', $penomoran?->opd_id) === (string) $id)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}" for="nomor_st">Nomor Surat Tugas <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="nomor_st" name="nomor_st" type="text" required maxlength="255" value="{{ old('nomor_st', $penomoran?->nomor_st) }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="tanggal_st">Tanggal Surat Tugas <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="tanggal_st" name="tanggal_st" type="date" min="2000-01-01" max="2099-12-31" required value="{{ old('tanggal_st', $penomoran?->tanggal_st?->format('Y-m-d')) }}">
                </div>
                @foreach (Penomoran::BERKAS as $isian => $jenis)
                    @php($tersimpan = $penomoran?->documents->firstWhere('document_type', $jenis))
                    <div>
                        <label class="{{ $label }}" for="{{ $isian }}">{{ Penomoran::LABEL_BERKAS[$isian] }} <span class="text-red-500">*</span></label>
                        <input class="{{ $input }}" id="{{ $isian }}" name="{{ $isian }}" type="file" accept="{{ $terima }}" data-maks-kb="{{ LhpInspektoratRekomendasi::batasDokumenKb() }}" @required(! $tersimpan)>
                        @if ($tersimpan)
                            <p class="mt-1 text-xs text-slate-500">Tersimpan: <a href="{{ route('penomoran.berkas', $tersimpan->id) }}" target="_blank" rel="noopener" class="text-sky-700 underline">{{ $tersimpan->file_name }}</a>. Kosongkan bila tidak diganti.</p>
                        @else
                            <p class="mt-1 text-xs text-slate-500">PDF, JPG, PNG, Word, atau Excel. Maksimal {{ LhpInspektoratRekomendasi::batasDokumenTeks() }}.</p>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-green-500 px-5 py-2 text-sm font-semibold text-white hover:bg-green-600">{{ $isEdit ? 'Kirim Ulang' : 'Ajukan Nomor' }}</button>
            </div>
        </form>
    </div>
@endsection
