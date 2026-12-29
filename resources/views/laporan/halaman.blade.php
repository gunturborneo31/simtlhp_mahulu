@extends('layouts.app')

@php
    $labelFilter = [
        'nomor_st' => 'Nomor ST',
        'nomor_lhp' => 'Nomor LHP',
        'opd_id' => 'Nama Objek Pemeriksaan',
        'jenis_pengawasan_id' => 'Jenis Pengawasan/Objek Pemeriksaan',
        'tahun' => 'Tahun',
        'semester' => 'Semester',
        'objek_pemeriksaan' => 'Objek Pemeriksaan',
        'nama_sub_objek' => 'Nama Sub Objek Pemeriksaan',
        'status_tl' => 'Status Tindak Lanjut',
    ];
    $labelFilter = [...$labelFilter, ...($konfigurasi['label_filter'] ?? [])];
    $tanpaPilihanSemua = ['tahun', 'semester'];
    $input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
@endphp

@section('title', $konfigurasi['menu'])
@section('page-title', $konfigurasi['menu'])
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <span class="text-slate-700">{{ $bagian }}</span>
@endsection

@section('content')
    @if ($konfigurasi['filter'])
        <form id="filter-laporan" method="GET" class="mb-4 rounded-xl bg-white p-4 shadow-sm">
            <p class="mb-2 text-sm font-semibold text-slate-700">Filter</p>
            @php
                $kelasGrid = [2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4', 5 => 'lg:grid-cols-5'][min(count($konfigurasi['filter']) + 1, 5)];
            @endphp
            <div class="grid gap-3 sm:grid-cols-2 {{ $kelasGrid }}">
                @foreach ($konfigurasi['filter'] as $kunci)
                    <div>
                        <label for="filter_{{ $kunci }}" class="mb-1 block text-xs font-medium text-slate-600">{{ $labelFilter[$kunci] }}</label>
                        <select id="filter_{{ $kunci }}" name="{{ $kunci }}" class="{{ $input }}" @if ($kunci === 'opd_id') data-searchable @endif>
                            @unless (in_array($kunci, $tanpaPilihanSemua, true))
                                <option value="">-- Semua {{ $labelFilter[$kunci] }} --</option>
                            @endunless
                            @if ($kunci === 'tahun')
                                <option value="{{ \App\Http\Controllers\LaporanController::SEMUA_TAHUN }}" @selected(($filter['tahun'] ?? '') === \App\Http\Controllers\LaporanController::SEMUA_TAHUN)>Semua Tahun</option>
                            @endif
                            @foreach ($pilihan[$kunci] as $nilai => $teks)
                                <option value="{{ $nilai }}" @selected((string) ($filter[$kunci] ?? '') === (string) $nilai)>{{ $teks }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Tampilkan</button>
                    <a href="{{ route($rute . '.show', $laporan) }}" class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-200">Reset</a>
                </div>
            </div>
        </form>
    @endif

    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-center text-base font-bold uppercase text-slate-800">
            @foreach ($judul as $baris)
                {{ $baris }}@unless ($loop->last)<br>@endunless
            @endforeach
        </h2>

        @if ($ringkasan)
            <div class="mt-4 space-y-0.5 text-xs font-semibold text-slate-700">
                @foreach ($ringkasan as $baris)
                    <p>{{ $baris }}</p>
                @endforeach
            </div>
        @endif

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
            {{-- Dengan filter: unduhan memakai pilihan filter yang sedang terlihat, tanpa harus klik Tampilkan dulu. --}}
            @if ($konfigurasi['filter'])
                <button type="submit" form="filter-laporan" formaction="{{ route($rute . '.download', $laporan) }}"
                class="inline-flex items-center gap-2 rounded-lg bg-green-500 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                Download
                </button>
            @else
                <a href="{{ route($rute . '.download', $laporan) }}"
                class="inline-flex items-center gap-2 rounded-lg bg-green-500 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                Download
                </a>
            @endif
            @if ($catatan)
                <p class="text-xs text-slate-500">{{ $catatan }}</p>
            @endif
        </div>

        <div class="mt-3 overflow-x-auto">
            @include('laporan.tabel', ['untukExcel' => false])
        </div>

        @include('laporan.tabel._tanda-tangan')
    </div>
@endsection
