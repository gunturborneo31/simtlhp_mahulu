@extends('layouts.app')

@section('title', 'Rencana Aksi LHP Inspektorat')
@section('page-title', 'Data LHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <a href="{{ route('lhp-inspektorat.index') }}" class="hover:text-sky-600">Inspektorat</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">Rencana Aksi</span>
@endsection

@php
    $bisaKelola = auth()->user()->hasRole('Admin', 'Pengelola Data');
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
@endphp

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <a href="{{ route('lhp-inspektorat.index') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            &larr; Kembali
        </a>

        <h2 class="mt-4 text-lg font-bold text-slate-800">Rencana Aksi</h2>

        <div class="mt-3 rounded-lg bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
            <p class="font-semibold">&#9432; Informasi LHP :</p>
            <ul class="mt-1 list-inside list-disc">
                <li>Nomor LHP = {{ $lhp->nomor_lhp }}</li>
                <li>Tanggal LHP = {{ $lhp->tanggal_lhp->locale('id')->translatedFormat('d F Y') }}</li>
                <li>Judul Laporan = {{ $lhp->judul_laporan }}</li>
                <li>Jumlah Temuan = {{ $lhp->temuans->count() }}</li>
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

        @forelse ($lhp->temuans as $temuan)
            <section class="mt-5 rounded-lg border border-slate-200">
                <div class="flex flex-wrap items-start justify-between gap-2 rounded-t-lg bg-slate-50 px-4 py-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-sky-600">Temuan {{ $loop->iteration }}</p>
                        <p class="font-semibold text-slate-800">{{ $temuan->judul_temuan }}</p>
                    </div>
                    @if ($bisaKelola)
                        <button type="button" data-show-target="[data-rencana-aksi-baru='{{ $temuan->id }}']"
                            class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">+ Tambah</button>
                    @endif
                </div>

                @if ($bisaKelola)
                    @php
                        $formIni = (string) old('lhp_inspektorat_temuan_id') === (string) $temuan->id;
                    @endphp
                    <form data-rencana-aksi-baru="{{ $temuan->id }}" method="POST" action="{{ route('lhp-inspektorat.rencana-aksi.store', $lhp->id) }}"
                        class="{{ $errors->any() && $formIni ? '' : 'hidden' }} m-3 flex items-start gap-2 rounded-lg border border-sky-200 bg-sky-50/50 p-3">
                        @csrf
                        <input type="hidden" name="lhp_inspektorat_temuan_id" value="{{ $temuan->id }}">
                        <textarea name="keterangan" rows="2" required placeholder="Masukkan Keterangan Rencana Aksi" class="{{ $input }}">{{ $formIni ? old('keterangan') : '' }}</textarea>
                        <button type="submit" class="rounded-lg bg-green-500 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600">Simpan</button>
                    </form>
                @endif

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-y border-slate-200 text-left text-slate-600">
                                <th class="w-12 px-3 py-2.5 font-semibold">No</th>
                                <th class="px-3 py-2.5 font-semibold">Keterangan</th>
                                @if ($bisaKelola)
                                    <th class="w-32 px-3 py-2.5 font-semibold">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($temuan->rencanaAksi as $rencanaAksi)
                                <tr class="border-b border-slate-100 align-top">
                                    <td class="px-3 py-2.5">{{ $loop->iteration }}</td>
                                    @if ($bisaKelola)
                                        <td class="px-3 py-2">
                                            <textarea form="rencana-aksi-form-{{ $rencanaAksi->id }}" name="keterangan" rows="2" required class="{{ $input }}">{{ $rencanaAksi->keterangan }}</textarea>
                                        </td>
                                        <td class="px-3 py-2">
                                            <form id="rencana-aksi-form-{{ $rencanaAksi->id }}" method="POST" class="flex gap-1.5"
                                                action="{{ route('lhp-inspektorat.rencana-aksi.update', [$lhp->id, $rencanaAksi->id]) }}">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" title="Simpan perubahan"
                                                    class="rounded border border-sky-500 p-1.5 text-sky-500 hover:bg-sky-50">
                                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/></svg>
                                                </button>
                                                <button type="button" title="Hapus"
                                                    data-delete data-delete-action="{{ route('lhp-inspektorat.rencana-aksi.destroy', [$lhp->id, $rencanaAksi->id]) }}"
                                                    data-delete-name="{{ \Illuminate\Support\Str::limit($rencanaAksi->keterangan, 30) }}"
                                                    class="rounded border border-red-500 p-1.5 text-red-500 hover:bg-red-50">
                                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                                </button>
                                            </form>
                                        </td>
                                    @else
                                        <td class="px-3 py-2.5 whitespace-pre-line">{{ $rencanaAksi->keterangan }}</td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $bisaKelola ? 3 : 2 }}" class="px-3 py-4 text-center font-semibold text-slate-500">--- Belum Ada Data ----</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <p class="mt-4 rounded-lg border border-slate-200 px-4 py-6 text-center font-semibold text-slate-500">--- Belum Ada Temuan ----</p>
        @endforelse
    </div>
@endsection
