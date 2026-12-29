@extends('layouts.app')

@section('title', 'Data LHP BPK RI')
@section('page-title', 'Data LHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <span class="text-slate-700">BPK RI</span>
@endsection

@php($bisaKelola = auth()->user()->hasRole('Admin', 'Pengelola Data'))

@section('content')
    <div class="mb-4 flex justify-end">
        @if ($bisaKelola)
            <a href="{{ route('lhp-bpk-ri.create') }}"
                class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">+ Tambah</a>
        @endif
    </div>

    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-center text-base font-bold text-slate-800">
            DAFTAR LAPORAN HASIL PEMERIKSAAN<br>BPK RI PERWAKILAN PROVINSI KALIMANTAN TIMUR
        </h2>

        <form method="GET" action="{{ route('laporan-bpk-ri.download', 'matrik-temuan') }}" class="mt-4 flex flex-wrap items-end gap-2">
            <input type="hidden" name="tahun" value="{{ $tahunAktif }}">
            <div class="w-full sm:w-96">
                <label for="unduh_opd" class="mb-1 block text-xs font-medium text-slate-600">OPD Penanggung Jawab</label>
                <select id="unduh_opd" name="opd_id" data-searchable
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200">
                    <option value="">-- Semua OPD --</option>
                    @foreach ($opdUnduh as $id => $nama)
                        <option value="{{ $id }}">{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full sm:w-56">
                <label for="unduh_status" class="mb-1 block text-xs font-medium text-slate-600">Status Tindak Lanjut</label>
                <select id="unduh_status" name="status_tl"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200">
                    <option value="">-- Semua Status --</option>
                    @foreach (\App\Services\LaporanBpkRi::PILIHAN_STATUS as $kode => $teks)
                        <option value="{{ $kode }}">{{ $teks }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" title="Unduh Matriks Pemantauan Tindak Lanjut (format Lampiran 1 BPK), satu lembar per LHP"
                class="inline-flex items-center gap-2 rounded-lg bg-green-500 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                Download (2.3)
            </button>
        </form>

        <div class="mt-4 overflow-x-auto">
            <table data-datatable class="w-full text-sm">
                <thead>
                    <tr class="border-y border-slate-200 bg-slate-50 text-left text-slate-600">
                        <th class="w-12 px-3 py-2.5 font-semibold">No</th>
                        <th class="w-56 px-3 py-2.5 font-semibold">Detail ST</th>
                        <th class="px-3 py-2.5 text-center font-semibold">Detail Data</th>
                        @if ($bisaKelola)
                            <th class="w-24 px-3 py-2.5 font-semibold">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suratTugas as $st)
                        <tr class="border-b border-slate-100 align-top">
                            <td class="px-3 py-3">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3">
                                <p class="text-xs font-semibold text-slate-500">Nomor ST</p>
                                <p class="font-medium">{{ $st->nomor_st }}</p>
                                <p class="mt-1 text-xs font-semibold text-slate-500">Tanggal ST</p>
                                <p class="font-medium">{{ $st->tanggal_st->locale('id')->translatedFormat('d F Y') }}</p>
                                <p class="mt-1 text-xs font-semibold text-slate-500">Masa ST</p>
                                <p class="font-medium">
                                    {{ $st->tanggal_mulai_st->locale('id')->translatedFormat('d M Y') }} &ndash;
                                    {{ $st->tanggal_berakhir_st->locale('id')->translatedFormat('d M Y') }}
                                </p>
                            </td>
                            <td class="px-3 py-3">
                                <p class="text-xs font-semibold text-slate-500">Perihal Surat Tugas</p>
                                <p class="font-medium">{{ $st->perihal_surat_tugas }}</p>
                                @if ($st->objek_pemeriksaan)
                                    <p class="mt-1 text-xs font-semibold text-slate-500">Obyek Pemeriksaan</p>
                                    <p class="font-medium">{{ $st->objek_pemeriksaan }}</p>
                                @endif

                                <table class="mt-3 w-full rounded-lg border border-slate-200 text-xs">
                                    <thead>
                                        <tr class="bg-slate-50 text-left text-slate-600">
                                            <th class="w-52 px-2 py-1.5 font-semibold">Detail Nomor &amp; Tanggal LHP</th>
                                            <th class="px-2 py-1.5 font-semibold">Judul Laporan</th>
                                            <th class="w-24 px-2 py-1.5 text-center font-semibold">Sub Objek</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($st->lhps as $lhp)
                                            <tr class="border-t border-slate-100 align-top">
                                                <td class="px-2 py-2">
                                                    <p class="font-semibold text-slate-500">Nomor LHP</p>
                                                    <p>{{ $lhp->nomor_lhp }}</p>
                                                    <p class="mt-1 font-semibold text-slate-500">Tanggal LHP</p>
                                                    <p>{{ $lhp->tanggal_lhp->locale('id')->translatedFormat('d F Y') }}</p>
                                                    <p class="mt-1 font-semibold text-slate-500">Tahun Pemeriksaan</p>
                                                    <p>{{ $lhp->tahun_pemeriksaan }}</p>
                                                </td>
                                                <td class="px-2 py-2">
                                                    <p>{{ $lhp->judul_laporan ?: '-' }}</p>
                                                    <p class="mt-1 font-semibold text-slate-500">OPD Penanggung Jawab</p>
                                                    <p>{{ $lhp->opd?->kode_nama }}</p>
                                                </td>
                                                <td class="px-2 py-2 text-center">
                                                    <a href="{{ route('lhp-bpk-ri.sub-objek', $lhp->id) }}"
                                                        title="{{ $bisaKelola ? 'Kelola' : 'Lihat' }} Sub Objek Pemeriksaan ({{ $lhp->sub_objeks_count }})"
                                                        class="inline-flex items-center gap-1 rounded border border-green-500 px-1.5 py-1 text-green-600 hover:bg-green-50">
                                                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                                        {{ $lhp->sub_objeks_count }}
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </td>
                            @if ($bisaKelola)
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        <a href="{{ route('lhp-bpk-ri.edit', $st->id) }}" title="Edit LHP"
                                            class="rounded border border-sky-500 p-1.5 text-sky-500 hover:bg-sky-50">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/></svg>
                                        </a>
                                        <button type="button" title="Hapus"
                                            data-delete data-delete-action="{{ route('lhp-bpk-ri.destroy', $st->id) }}"
                                            data-delete-name="{{ $st->nomor_st }}"
                                            class="rounded border border-red-500 p-1.5 text-red-500 hover:bg-red-50">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $bisaKelola ? 4 : 3 }}" class="px-3 py-6 text-center font-semibold text-slate-500">--- Belum Ada Data ----</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
