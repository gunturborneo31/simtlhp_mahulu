@extends('layouts.app')

@section('title', 'Detail Data TPGR')
@section('page-title', 'Data LHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <a href="{{ route('lhp-inspektorat.index') }}" class="hover:text-sky-600">Inspektorat</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">Data TPGR</span>
@endsection

@php
    $bisaKelola = auth()->user()->hasRole('Admin', 'Pengelola Data');
    $input = 'w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
    $rupiah = fn ($nilai): string => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
@endphp

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <a href="{{ route('lhp-inspektorat.index') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            &larr; Kembali
        </a>

        <h2 class="mt-4 text-lg font-bold text-slate-800">Detail Data TPGR</h2>

        <div class="mt-3 rounded-lg bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
            <p class="font-semibold">&#9432; Informasi Rekomendasi :</p>
            <ul class="mt-1 list-inside list-disc">
                <li>Nomor LHP = {{ $rekomendasi->lhpInspektorat->nomor_lhp }}</li>
                <li>Judul Temuan = {{ $rekomendasi->lhpInspektoratTemuan?->judul_temuan ?? '-' }}</li>
                <li>Uraian Rekomendasi = {{ $rekomendasi->uraian_rekomendasi }}</li>
                <li>Kode Rekomendasi = {{ $rekomendasi->rekomendasi?->kode_rekomendasi }} {{ $rekomendasi->rekomendasi ? '(' . $rekomendasi->rekomendasi->uraian . ')' : '' }}</li>
                <li>Kategori = {{ $rekomendasi->jenisStatus?->kode_status }} {{ $rekomendasi->jenisStatus ? '(' . $rekomendasi->jenisStatus->jenis_status . ')' : '' }}</li>
                <li>Jenis Kerugian = {{ $rekomendasi->jenisKerugian?->name }}</li>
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

        @if ($bisaKelola)
            <div class="mt-4 flex justify-end">
                <button type="button" data-show-target="[data-tpgr-baru]"
                    class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">+ Tambah</button>
            </div>
        @endif

        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-y border-slate-200 bg-slate-50 text-left text-slate-600">
                        <th class="px-3 py-2.5 font-semibold">Nama TPGR <span class="text-red-500">*</span></th>
                        <th class="w-44 px-3 py-2.5 font-semibold">Nilai (Rp) <span class="text-red-500">*</span></th>
                        <th class="w-44 px-3 py-2.5 font-semibold">Ditarik (Rp) <span class="text-red-500">*</span></th>
                        <th class="w-40 px-3 py-2.5 font-semibold">Tgl STS <span class="text-red-500">*</span></th>
                        <th class="w-44 px-3 py-2.5 font-semibold">Sisa (Rp)</th>
                        @if ($bisaKelola)
                            <th class="w-32 px-3 py-2.5 font-semibold">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @if ($bisaKelola)
                        <tr data-tpgr-row data-tpgr-baru class="{{ $errors->any() && old('_baru') ? '' : 'hidden' }} border-b border-slate-100 bg-sky-50/50 align-top">
                            <td class="px-3 py-2">
                                <input form="tpgr-form-baru" name="nama" type="text" required placeholder="Masukkan Nama TPGR" value="{{ old('_baru') ? old('nama') : '' }}" class="{{ $input }}">
                            </td>
                            <td class="px-3 py-2">
                                <input form="tpgr-form-baru" name="nilai" type="text" inputmode="numeric" autocomplete="off" data-rupiah required value="{{ old('_baru') ? old('nilai') : '' }}" data-tpgr-nilai class="{{ $input }}">
                            </td>
                            <td class="px-3 py-2">
                                <input form="tpgr-form-baru" name="ditarik" type="text" inputmode="numeric" autocomplete="off" data-rupiah required value="{{ old('_baru') ? old('ditarik', 0) : 0 }}" data-tpgr-ditarik class="{{ $input }}">
                            </td>
                            <td class="px-3 py-2">
                                <input form="tpgr-form-baru" name="tgl_sts" type="date" required value="{{ old('_baru') ? old('tgl_sts') : '' }}" class="{{ $input }}">
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" readonly tabindex="-1" data-tpgr-sisa value="0" class="{{ $input }} bg-slate-100">
                            </td>
                            <td class="px-3 py-2">
                                <form id="tpgr-form-baru" method="POST" action="{{ route('lhp-inspektorat.tpgr.store', $rekomendasi->id) }}">
                                    @csrf
                                    <input type="hidden" name="_baru" value="1">
                                    <button type="submit" class="rounded-lg bg-green-500 px-3 py-1.5 text-sm font-semibold text-white hover:bg-green-600">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endif

                    @forelse ($rekomendasi->tpgrs as $tpgr)
                        @if ($bisaKelola)
                            <tr data-tpgr-row class="border-b border-slate-100 align-top">
                                <td class="px-3 py-2">
                                    <input form="tpgr-form-{{ $tpgr->id }}" name="nama" type="text" required value="{{ $tpgr->nama }}" class="{{ $input }}">
                                </td>
                                <td class="px-3 py-2">
                                    <input form="tpgr-form-{{ $tpgr->id }}" name="nilai" type="text" inputmode="numeric" autocomplete="off" data-rupiah required value="{{ number_format((float) $tpgr->nilai, 0, ',', '.') }}" data-tpgr-nilai class="{{ $input }}">
                                </td>
                                <td class="px-3 py-2">
                                    <input form="tpgr-form-{{ $tpgr->id }}" name="ditarik" type="text" inputmode="numeric" autocomplete="off" data-rupiah required value="{{ number_format((float) $tpgr->ditarik, 0, ',', '.') }}" data-tpgr-ditarik class="{{ $input }}">
                                </td>
                                <td class="px-3 py-2">
                                    <input form="tpgr-form-{{ $tpgr->id }}" name="tgl_sts" type="date" required value="{{ $tpgr->tgl_sts?->format('Y-m-d') }}" class="{{ $input }}">
                                </td>
                                <td class="px-3 py-2">
                                    <input type="text" readonly tabindex="-1" data-tpgr-sisa value="{{ number_format((float) $tpgr->sisa, 0, ',', '.') }}" class="{{ $input }} bg-slate-100">
                                </td>
                                <td class="px-3 py-2">
                                    <form id="tpgr-form-{{ $tpgr->id }}" method="POST" action="{{ route('lhp-inspektorat.tpgr.update', [$rekomendasi->id, $tpgr->id]) }}" class="flex gap-1.5">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" title="Simpan perubahan"
                                            class="rounded border border-sky-500 p-1.5 text-sky-500 hover:bg-sky-50">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/></svg>
                                        </button>
                                        <button type="button" title="Hapus"
                                            data-delete data-delete-action="{{ route('lhp-inspektorat.tpgr.destroy', [$rekomendasi->id, $tpgr->id]) }}"
                                            data-delete-name="{{ $tpgr->nama }}"
                                            class="rounded border border-red-500 p-1.5 text-red-500 hover:bg-red-50">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @else
                            <tr class="border-b border-slate-100">
                                <td class="px-3 py-2.5">{{ $tpgr->nama }}</td>
                                <td class="px-3 py-2.5">{{ $rupiah($tpgr->nilai) }}</td>
                                <td class="px-3 py-2.5">{{ $rupiah($tpgr->ditarik) }}</td>
                                <td class="px-3 py-2.5">{{ $tpgr->tgl_sts?->locale('id')->translatedFormat('d F Y') }}</td>
                                <td class="px-3 py-2.5">{{ $rupiah($tpgr->sisa) }}</td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="{{ $bisaKelola ? 6 : 5 }}" class="px-3 py-6 text-center font-semibold text-slate-500">--- Belum Ada Data ----</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($rekomendasi->tpgrs->isNotEmpty())
                    <tfoot>
                        <tr class="border-t border-slate-200 bg-slate-50 font-semibold">
                            <td class="px-3 py-2.5">Jumlah</td>
                            <td class="px-3 py-2.5">{{ $rupiah($rekomendasi->tpgrs->sum('nilai')) }}</td>
                            <td class="px-3 py-2.5">{{ $rupiah($rekomendasi->tpgrs->sum('ditarik')) }}</td>
                            <td class="px-3 py-2.5"></td>
                            <td class="px-3 py-2.5">{{ $rupiah($rekomendasi->tpgrs->sum('sisa')) }}</td>
                            @if ($bisaKelola)
                                <td></td>
                            @endif
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection
