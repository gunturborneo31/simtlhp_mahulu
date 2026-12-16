@extends('layouts.app')

@php
    $bisaKelola = auth()->user()->hasRole('Admin', 'Pengelola Data');
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200 disabled:bg-slate-50 disabled:text-slate-700';

    $barisSubObjek = old('sub_objek', $lhp->subObjeks->map(fn ($sub) => [
        'id' => $sub->id,
        'nama_sub_objek' => $sub->nama_sub_objek,
        'temuan' => $sub->temuans->map(fn ($temuan) => [
            'id' => $temuan->id,
            'judul_temuan' => $temuan->judul_temuan,
            'nilai_temuan' => number_format((float) $temuan->nilai_temuan, 0, ',', '.'),
            'paket_pekerjaan' => $temuan->paket_pekerjaan,
            'jumlah_rekomendasi' => $temuan->rekomendasis_count,
        ])->all(),
    ])->all());
@endphp

@section('title', 'Sub Objek Pemeriksaan')
@section('page-title', 'Sub Objek Pemeriksaan')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <a href="{{ route('lhp-bpk-ri.index') }}" class="hover:text-sky-600">BPK RI</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">Sub Objek</span>
@endsection

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold text-slate-800">Data Sub Objek Pemeriksaan</h2>

        <div class="mt-3 rounded-lg border border-amber-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
            <p class="font-semibold">&#9432; Informasi LHP :</p>
            <ul class="mt-1 list-inside list-disc">
                <li>Nomor LHP = {{ $lhp->nomor_lhp }}</li>
                <li>Tanggal LHP = {{ $lhp->tanggal_lhp->locale('id')->translatedFormat('d F Y') }}</li>
                <li>OPD Penanggung Jawab = {{ $lhp->opd?->kode_nama }}</li>
                <li>Judul Laporan = {{ $lhp->judul_laporan ?: '-' }}</li>
                <li>Tahun Pemeriksaan = {{ $lhp->tahun_pemeriksaan }}</li>
            </ul>
        </div>

        @if ($errors->any())
            <div class="mt-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                <p class="font-semibold">Periksa kembali isian berikut:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach (array_unique($errors->all()) as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('lhp-bpk-ri.sub-objek.simpan', $lhp->id) }}" class="mt-4">
            @csrf
            @method('PUT')

            <div data-repeater data-repeater-placeholder="__S__">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-slate-600">Yang bertanda <span class="text-red-500">*</span> wajib diisi/dipilih.</p>
                    @if ($bisaKelola)
                        <button type="button" data-repeater-add
                            class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">+ Tambah</button>
                    @endif
                </div>

                <div data-repeater-rows class="mt-3 space-y-3"
                    data-next-index="{{ $barisSubObjek ? max(array_map('intval', array_keys($barisSubObjek))) + 1 : 0 }}">
                    <p class="hidden rounded-lg border border-dashed border-slate-300 py-6 text-center text-sm font-semibold text-slate-400 only:block">
                        --- Belum Ada Sub Objek Pemeriksaan ----
                    </p>
                    @foreach ($barisSubObjek as $s => $sub)
                        @include('lhp_bpk_ri.partials.sub-objek-block', ['s' => $s, 'sub' => $sub])
                    @endforeach
                </div>

                @if ($bisaKelola)
                    <template data-repeater-template>
                        @include('lhp_bpk_ri.partials.sub-objek-block', ['s' => '__S__', 'sub' => []])
                    </template>
                @endif
            </div>

            <div class="mt-5 flex gap-2">
                <a href="{{ route('lhp-bpk-ri.index') }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                    &larr; Kembali
                </a>
                @if ($bisaKelola)
                    <button type="submit"
                        class="rounded-lg bg-green-500 px-5 py-2 text-sm font-semibold text-white hover:bg-green-600">Simpan</button>
                @endif
            </div>
            @if ($bisaKelola)
                <p class="mt-2 text-xs text-slate-500">Perubahan, termasuk baris yang dihapus, baru tersimpan setelah menekan Simpan. Menghapus temuan juga menghapus rekomendasinya. Tombol Rekomendasi muncul setelah temuan disimpan.</p>
            @endif
        </form>
    </div>
@endsection
