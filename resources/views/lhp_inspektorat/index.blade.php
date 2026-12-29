@extends('layouts.app')

@section('title', 'Data LHP Inspektorat')
@section('page-title', 'Data LHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <span class="text-slate-700">Inspektorat</span>
@endsection

@php
    $bisaKelola = auth()->user()->hasRole('Admin', 'Pengelola Data');
@endphp

@section('content')
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        @if ($bisaKelola)
            <a href="{{ route('lhp-inspektorat.create') }}"
                class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">+ Tambah LHP Baru</a>
        @endif
        <form method="GET" action="{{ route('lhp-inspektorat.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="filter-tahun-lhp" class="mb-1 block text-xs font-medium text-slate-600">Tahun Pemeriksaan</label>
                <select id="filter-tahun-lhp" name="tahun" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200">
                    <option value="semua" @selected($tahunTerpilih === 'semua')>Semua Tahun</option>
                    @foreach ($tahunOptions as $tahun)
                        <option value="{{ $tahun }}" @selected((string) $tahunTerpilih === (string) $tahun)>{{ $tahun }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-slate-700 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
        </form>
    </div>

    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-center text-base font-bold text-slate-800">
            DAFTAR LAPORAN HASIL PEMERIKSAAN<br>INSPEKTORAT KABUPATEN MAHAKAM ULU
        </h2>

        <p class="mt-2 text-center text-sm text-slate-600">
            Menampilkan LHP tahun pemeriksaan <span class="font-semibold text-sky-700">{{ $tahunTerpilih === 'semua' ? 'semua tahun' : $tahunTerpilih }}</span>.
            @if ($bisaKelola)
                <br>Temuan untuk LHP yang sudah ada? Klik <span class="font-semibold">+ Tambah Temuan pada LHP ini</span> di baris LHP-nya, tidak perlu Tambah LHP Baru.
            @endif
        </p>

        @if ($tahunTerpilih !== 'semua')
            <form method="GET" action="{{ route('laporan-inspektorat.download', 'rincian-kerugian') }}" class="mt-4 flex flex-wrap items-end gap-2">
                <input type="hidden" name="tahun" value="{{ $tahunTerpilih }}">
                <div class="w-full sm:w-56">
                    <label for="unduh_status" class="mb-1 block text-xs font-medium text-slate-600">Status Tindak Lanjut</label>
                    <select id="unduh_status" name="status_tl"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200">
                        <option value="">-- Semua Status --</option>
                        @foreach (\App\Services\LaporanInspektorat::PILIHAN_STATUS as $kode => $teks)
                            <option value="{{ $kode }}">{{ $teks }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" title="Unduh Rincian Kerugian (1.3) tahun {{ $tahunTerpilih }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-green-500 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    Download (1.3)
                </button>
            </form>
        @endif

        <div class="mt-4 overflow-x-auto">
            <table data-datatable class="w-full text-sm">
                <thead>
                    <tr class="border-y border-slate-200 bg-slate-50 text-left text-slate-600">
                        <th class="w-12 px-3 py-2.5 font-semibold">No</th>
                        <th class="w-56 px-3 py-2.5 font-semibold">Detail Nomor &amp; Tanggal</th>
                        <th class="px-3 py-2.5 text-center font-semibold">Temuan &amp; Rekomendasi</th>
                        <th class="w-36 px-3 py-2.5 text-center font-semibold">Status</th>
                        <th class="w-32 px-3 py-2.5 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 align-top">
                    @forelse ($lhps as $lhp)
                        <tr>
                            <td class="px-3 py-3">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3">
                                <p class="font-bold">Nomor ST</p>
                                <p>{{ $lhp->nomor_st }}</p>
                                <p class="font-bold">Tanggal ST</p>
                                <p>{{ $lhp->tanggal_st->locale('id')->translatedFormat('d F Y') }}</p>
                                <p class="mt-3 font-bold">Nomor LHP</p>
                                <p>{{ $lhp->nomor_lhp }}</p>
                                <p class="font-bold">Tanggal LHP</p>
                                <p>{{ $lhp->tanggal_lhp->locale('id')->translatedFormat('d F Y') }}</p>
                            </td>
                            <td class="px-3 py-3">
                                <p class="font-bold">Jenis Pengawasan/Objek Pemeriksaan</p>
                                <p class="border-b border-slate-200 pb-2">{{ $lhp->jenisPengawasan?->name }}</p>
                                <p class="mt-2 font-bold">Objek Pemeriksaan</p>
                                <p class="border-b border-slate-200 pb-2">{{ $lhp->opd?->nama ?? '-' }}</p>

                                @forelse ($lhp->temuans as $temuan)
                                    <p class="mt-3 font-bold">Temuan {{ $loop->iteration }}</p>
                                    <p class="pb-1">{{ $temuan->judul_temuan }}</p>

                                    <table class="mt-1 w-full border border-slate-200 text-xs">
                                        <thead>
                                            <tr class="bg-slate-50 text-left text-slate-600">
                                                <th class="border-b border-slate-200 px-2 py-1.5 font-semibold">Uraian Rekomendasi</th>
                                                <th class="w-28 border-b border-slate-200 px-2 py-1.5 font-semibold">Kode Rekomendasi</th>
                                                <th class="w-20 border-b border-slate-200 px-2 py-1.5 font-semibold">Kategori</th>
                                                <th class="w-28 border-b border-slate-200 px-2 py-1.5 font-semibold">Jenis Kerugian</th>
                                                <th class="w-24 border-b border-slate-200 px-2 py-1.5 font-semibold">Dokumen</th>
                                                <th class="w-20 border-b border-slate-200 px-2 py-1.5 font-semibold">Data TPGR</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @forelse ($temuan->rekomendasis as $rekomendasi)
                                                <tr>
                                                    <td class="px-2 py-1.5">{{ $rekomendasi->uraian_rekomendasi }}</td>
                                                    <td class="px-2 py-1.5">{{ $rekomendasi->rekomendasi?->kode_rekomendasi }}</td>
                                                    <td class="px-2 py-1.5">{{ $rekomendasi->jenisStatus?->kode_status }}</td>
                                                    <td class="px-2 py-1.5">{{ $rekomendasi->jenisKerugian?->name }}</td>
                                                    <td class="px-2 py-1.5">
                                                        @include('lhp_inspektorat.partials.daftar-dokumen-ringkas', ['daftarBerkas' => $rekomendasi->berkasDokumen])
                                                    </td>
                                                    <td class="px-2 py-1.5">
                                                        <a href="{{ route('lhp-inspektorat.tpgr.index', $rekomendasi->id) }}" title="{{ $rekomendasi->tpgrs->count() }} Data TPGR"
                                                            class="inline-flex items-center whitespace-nowrap rounded-full bg-orange-500 px-2.5 py-1 text-xs font-semibold text-white hover:bg-orange-600">
                                                            TPGR ({{ $rekomendasi->tpgrs->count() }})
                                                        </a>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="px-2 py-1.5 text-amber-600">Belum ada rekomendasi untuk temuan ini.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                @empty
                                    <p class="mt-3 text-amber-600">Belum ada temuan pada LHP ini.</p>
                                @endforelse

                                @if ($bisaKelola && in_array($lhp->status, ['draft', 'tolak'], true))
                                    <a href="{{ route('lhp-inspektorat.temuan', $lhp->id) }}#tambah-temuan"
                                        data-tambah-temuan
                                        class="mt-3 inline-flex items-center gap-1 rounded-lg border border-sky-500 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 hover:bg-sky-100">
                                        + Tambah Temuan pada LHP ini
                                    </a>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-center">
                                @if ($lhp->status === 'draft')
                                    <span class="rounded-full bg-cyan-100 px-3 py-1 text-xs font-semibold text-cyan-700">Draft</span>
                                @elseif ($lhp->status === 'menunggu_validasi')
                                    <span class="rounded-full bg-yellow-100 px-3 py-1 text-xs font-semibold text-yellow-700">Menunggu di Validasi</span>
                                @elseif ($lhp->status === 'setuju')
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Setuju</span>
                                    <p class="mt-1 text-xs text-slate-600">{{ $lhp->keterangan_validasi }}</p>
                                    @include('lhp_inspektorat.partials.status-setoran-susulan', ['jumlahMenunggu' => $setoranMenunggu[$lhp->id] ?? 0, 'jumlahDitolak' => $setoranDitolak[$lhp->id] ?? 0])
                                @else
                                    <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Tolak</span>
                                    <p class="mt-1 text-xs text-slate-600">{{ $lhp->keterangan_validasi }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    @if ($lhp->status === 'setuju')
                                        <a href="{{ route('lhp-inspektorat.show', $lhp->id) }}" title="Detail LHP"
                                            class="rounded border border-amber-400 p-1.5 text-amber-500 hover:bg-amber-50">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                        </a>
                                        @if ($bisaKelola)
                                            <a href="{{ route('lhp-inspektorat.setoran.index', $lhp->id) }}" title="Setoran Susulan (tambah riwayat Nilai Selesai/Setoran)"
                                                class="rounded bg-emerald-500 p-1.5 text-white hover:bg-emerald-600">
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/></svg>
                                            </a>
                                        @endif
                                        <a href="{{ route('lhp-inspektorat.rencana-aksi.index', $lhp->id) }}" title="Rencana Aksi"
                                            class="rounded bg-sky-500 p-1.5 text-white hover:bg-sky-600">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm3.75 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm3.75 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
                                        </a>
                                    @elseif ($lhp->status === 'menunggu_validasi')
                                        <a href="{{ route('lhp-inspektorat.show', $lhp->id) }}" title="Detail LHP"
                                            class="rounded border border-amber-400 p-1.5 text-amber-500 hover:bg-amber-50">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                        </a>
                                    @else
                                        @if ($bisaKelola)
                                            <button type="button" title="Ajukan LHP"
                                                data-ajukan data-ajukan-action="{{ route('lhp-inspektorat.ajukan', $lhp->id) }}"
                                                class="rounded border border-cyan-400 p-1.5 text-cyan-500 hover:bg-cyan-50">
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5"/></svg>
                                            </button>
                                        @endif
                                        <a href="{{ route('lhp-inspektorat.show', $lhp->id) }}" title="Detail LHP"
                                            class="rounded border border-amber-400 p-1.5 text-amber-500 hover:bg-amber-50">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                        </a>
                                        @if ($bisaKelola)
                                            <a href="{{ route('lhp-inspektorat.temuan', $lhp->id) }}" title="Kelola Temuan & Rekomendasi"
                                                class="rounded bg-green-500 p-1.5 text-white hover:bg-green-600">
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                            </a>
                                            <a href="{{ route('lhp-inspektorat.edit', $lhp->id) }}" title="Edit LHP"
                                                class="rounded border border-sky-500 p-1.5 text-sky-500 hover:bg-sky-50">
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/></svg>
                                            </a>
                                            <button type="button" title="Hapus"
                                                data-delete data-delete-action="{{ route('lhp-inspektorat.destroy', $lhp->id) }}"
                                                data-delete-name="{{ $lhp->judul_laporan }}"
                                                class="rounded border border-red-500 p-1.5 text-red-500 hover:bg-red-50">
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-6 text-center font-semibold text-slate-500">--- Belum Ada Data ----</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div data-ajukan-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-md rounded-xl bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                <h3 class="font-semibold text-slate-800">Ajukan LHP</h3>
                <button type="button" data-modal-close class="text-slate-400 hover:text-slate-600" aria-label="Tutup">&times;</button>
            </div>
            <div class="px-5 py-4 text-sm text-slate-600">
                <p>Apakah Anda Yakin Mengajukan Data LHP ini?</p>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3">
                <button type="button" data-modal-close
                    class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-200">Tutup</button>
                <form method="POST" data-ajukan-form action="#">
                    @csrf
                    <button type="submit"
                        class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Ajukan</button>
                </form>
            </div>
        </div>
    </div>
@endsection
