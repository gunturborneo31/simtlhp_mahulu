@extends('layouts.app')

@use('App\Models\Penomoran')
@php
    $bisaAjukan = auth()->user()->hasRole('Admin', 'Pengelola Data');
    $bisaTetapkan = auth()->user()->hasRole('Admin', 'Petugas Penomoran');
    $input = 'rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
    $tanggal = fn ($nilai) => $nilai?->locale('id')->translatedFormat('d F Y');
    $tahunMulai = config('penomoran.tahun_mulai');
@endphp

@section('title', 'Penomoran LHP & NHP')
@section('page-title', 'Penomoran LHP & NHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <span class="text-slate-700">Penomoran</span>
@endsection

@section('content')
    <div class="space-y-5">
        <div class="rounded-xl bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-bold text-slate-800">Pengajuan Nomor ({{ $pengajuan->count() }})</h2>
                @if ($bisaAjukan)
                    <a href="{{ route('penomoran.create') }}" class="rounded-lg bg-green-500 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600">+ Ajukan Nomor</a>
                @endif
            </div>
            @if ($sudahMulai)
                <p class="mt-1 text-sm text-slate-600">Nomor urut berikutnya tahun {{ $hariIni->year }}: LHP <strong>{{ sprintf('%03d', $urutBerikutnya['LHP']) }}</strong>, NHP <strong>{{ sprintf('%03d', $urutBerikutnya['NHP']) }}</strong>.</p>
            @else
                <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">Nomor baru bisa ditetapkan mulai 1 Januari {{ $tahunMulai }}. Pengajuan sudah bisa dikirim.</p>
            @endif
            @include('penomoran._galat')

            <div class="mt-4 space-y-3">
                @forelse ($pengajuan as $baris)
                    <div class="rounded-lg border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0 flex-1 text-sm">
                                <p class="font-semibold text-slate-800">{{ $baris->judul }}</p>
                                <p class="text-slate-600">{{ $baris->jenis_dokumen }} &middot; {{ $baris->kode_jenis }} - {{ Penomoran::KODE_JENIS[$baris->kode_jenis] }}@if ($baris->opd) &middot; {{ $baris->opd->nama }}@endif</p>
                                <p class="text-xs text-slate-500">ST {{ $baris->nomor_st }}, {{ $tanggal($baris->tanggal_st) }} &middot; diajukan {{ $baris->pengaju?->name ?? '-' }}</p>
                                @include('penomoran._berkas', ['baris' => $baris])
                            </div>
                            @if ($baris->status === Penomoran::STATUS_DIKEMBALIKAN)
                                <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Dikembalikan</span>
                            @else
                                <span class="rounded-full bg-yellow-100 px-3 py-1 text-xs font-semibold text-yellow-700">Menunggu Nomor</span>
                            @endif
                        </div>
                        @if ($baris->catatan)
                            <p class="mt-2 text-sm text-red-700">Alasan: {{ $baris->catatan }}</p>
                        @endif
                        <div class="mt-3 flex flex-wrap items-end gap-3">
                            @if ($bisaTetapkan && $baris->status === Penomoran::STATUS_MENUNGGU)
                                @if ($sudahMulai)
                                    <form method="POST" action="{{ route('penomoran.tetapkan', $baris->id) }}" class="flex flex-wrap items-end gap-2">
                                        @csrf
                                        <label class="text-xs font-medium text-slate-600">Tanggal Terbit
                                            <input type="date" name="tanggal_terbit" required min="{{ $tahunMulai }}-01-01" max="{{ $hariIni->toDateString() }}" value="{{ $hariIni->toDateString() }}" class="{{ $input }} mt-1 block">
                                        </label>
                                        <button type="submit" data-konfirmasi="Tetapkan nomor {{ $baris->jenis_dokumen }} untuk &quot;{{ $baris->judul }}&quot;? Nomor yang sudah ditetapkan tidak bisa diubah."
                                            class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Tetapkan Nomor</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('penomoran.kembalikan', $baris->id) }}" class="flex flex-wrap items-end gap-2">
                                    @csrf
                                    <input type="text" name="catatan" required maxlength="1000" aria-label="Alasan dikembalikan" placeholder="Alasan dikembalikan" class="{{ $input }} w-64">
                                    <button type="submit" class="rounded-lg border border-red-500 px-4 py-2 text-sm font-semibold text-red-500 hover:bg-red-50">Kembalikan</button>
                                </form>
                            @endif
                            @if ($baris->bisaDiubahOleh(auth()->user()))
                                <div class="ml-auto flex gap-2">
                                    <a href="{{ route('penomoran.edit', $baris->id) }}" class="rounded-lg border border-amber-400 px-4 py-2 text-sm font-semibold text-amber-600 hover:bg-amber-50">Perbaiki</a>
                                    <button type="button" data-delete data-delete-action="{{ route('penomoran.destroy', $baris->id) }}" data-delete-name="{{ \Illuminate\Support\Str::limit($baris->judul, 40) }}"
                                        class="rounded-lg border border-red-500 px-4 py-2 text-sm font-semibold text-red-500 hover:bg-red-50">Hapus</button>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed border-slate-300 py-6 text-center text-sm font-semibold text-slate-400">--- Tidak ada pengajuan yang menunggu ---</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-base font-bold text-slate-800">Register Penomoran</h2>
            <form method="GET" action="{{ route('penomoran.index') }}" class="mt-3 flex flex-wrap items-end gap-2">
                <select name="tahun" aria-label="Tahun terbit" class="{{ $input }}">
                    <option value="semua" @selected($filter['tahun'] === 'semua')>Semua Tahun</option>
                    @foreach ($tahunOptions as $tahun)
                        <option value="{{ $tahun }}" @selected((string) $filter['tahun'] === (string) $tahun)>{{ $tahun }}</option>
                    @endforeach
                </select>
                <select name="jenis_dokumen" aria-label="Dokumen" class="{{ $input }}">
                    <option value="">LHP & NHP</option>
                    @foreach (Penomoran::JENIS_DOKUMEN as $kode => $teks)
                        <option value="{{ $kode }}" @selected($filter['jenis_dokumen'] === $kode)>{{ $kode }}</option>
                    @endforeach
                </select>
                <select name="kode_jenis" aria-label="Jenis kegiatan" class="{{ $input }}">
                    <option value="">Semua Jenis Kegiatan</option>
                    @foreach (Penomoran::KODE_JENIS as $kode => $teks)
                        <option value="{{ $kode }}" @selected($filter['kode_jenis'] === $kode)>{{ $kode }} - {{ $teks }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-slate-700 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
                <a href="{{ route('penomoran.unduh', array_filter($filter)) }}" class="rounded-lg bg-green-500 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600">Download Excel</a>
            </form>
            <div class="mt-4 overflow-x-auto">
                <table data-datatable class="w-full text-sm">
                    <thead>
                        <tr class="border-y border-slate-200 bg-slate-50 text-left text-slate-600">
                            @foreach (['Nomor', 'Tanggal Terbit', 'Judul & Objek', 'Surat Tugas', 'Petugas', 'Berkas', 'Diserahkan ke Perencanaan'] as $kepala)
                                <th class="px-3 py-2.5 font-semibold">{{ $kepala }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($register as $baris)
                            <tr class="border-b border-slate-100 align-top">
                                <td class="px-3 py-3 font-semibold">{{ $baris->nomor }}
                                    @if ($baris->lhpInspektorat)
                                        <a href="{{ route('lhp-inspektorat.show', $baris->lhpInspektorat->id) }}" class="block text-xs font-normal text-sky-700 underline">Lihat data LHP</a>
                                    @endif
                                </td>
                                <td class="px-3 py-3">{{ $tanggal($baris->tanggal_terbit) }}</td>
                                <td class="px-3 py-3">{{ $baris->judul }}<span class="block text-xs text-slate-500">{{ Penomoran::KODE_JENIS[$baris->kode_jenis] }}@if ($baris->opd) &middot; {{ $baris->opd->nama }}@endif</span></td>
                                <td class="px-3 py-3">{{ $baris->nomor_st }}<span class="block text-xs text-slate-500">{{ $tanggal($baris->tanggal_st) }}</span></td>
                                <td class="px-3 py-3">{{ $baris->petugas?->name ?? '-' }}<span class="block text-xs text-slate-500">Diajukan {{ $baris->pengaju?->name ?? '-' }}</span></td>
                                <td class="px-3 py-3">@include('penomoran._berkas', ['baris' => $baris])</td>
                                <td class="px-3 py-3">
                                    @if ($baris->jenis_dokumen !== Penomoran::LHP)
                                        -
                                    @elseif ($bisaTetapkan)
                                        <form method="POST" action="{{ route('penomoran.serahkan', $baris->id) }}" class="flex items-center gap-1">
                                            @csrf
                                            <input type="date" name="tanggal_diserahkan" aria-label="Tanggal diserahkan" min="{{ $baris->tanggal_terbit->toDateString() }}" max="{{ $hariIni->toDateString() }}" value="{{ $baris->tanggal_diserahkan?->format('Y-m-d') }}" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                            <button type="submit" class="rounded bg-slate-600 px-2 py-1 text-xs font-semibold text-white hover:bg-slate-700">Simpan</button>
                                        </form>
                                    @else
                                        {{ $tanggal($baris->tanggal_diserahkan) ?? 'Belum' }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-3 py-6 text-center font-semibold text-slate-500">--- Belum Ada Data ----</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
