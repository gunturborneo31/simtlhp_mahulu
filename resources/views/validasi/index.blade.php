@extends('layouts.app')

@section('title', 'Validasi LHP')
@section('page-title', 'Data Pengajuan LHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <span class="text-slate-700">Validasi</span>
@endsection

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-center text-base font-bold text-slate-800">
            DAFTAR PENGAJUAN LAPORAN HASIL PEMERIKSAAN<br>INSPEKTORAT KABUPATEN MAHAKAM ULU
        </h2>

        <form method="GET" action="{{ route('validasi.index') }}" class="mt-4 flex flex-wrap items-end gap-2">
            <div>
                <label for="filter-tahun-validasi" class="mb-1 block text-xs font-medium text-slate-600">Tahun Pemeriksaan</label>
                <select id="filter-tahun-validasi" name="tahun" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200">
                    <option value="semua" @selected($tahunTerpilih === 'semua')>Semua Tahun</option>
                    @foreach ($tahunOptions as $tahun)
                        <option value="{{ $tahun }}" @selected((string) $tahunTerpilih === (string) $tahun)>{{ $tahun }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-slate-700 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
            <p class="text-sm text-slate-600">Menampilkan pengajuan tahun {{ $tahunTerpilih === 'semua' ? 'semua tahun' : $tahunTerpilih }}.</p>
        </form>

        @if ($lhpSetoranMenunggu->isNotEmpty())
            <div class="mt-4 rounded-lg border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-900">
                <p class="font-semibold">&#9432; Setoran susulan menunggu verifikasi</p>
                <p class="text-xs">LHP berikut sudah disetujui; hanya setoran baru (Riwayat Nilai Selesai/Setoran dan dokumennya) yang perlu diverifikasi.</p>
                <ul class="mt-2 space-y-1">
                    @foreach ($lhpSetoranMenunggu as $lhpSetoran)
                        <li class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ $lhpSetoran->nomor_lhp }}</span>
                            <span class="text-slate-600">{{ \Illuminate\Support\Str::limit($lhpSetoran->judul_laporan, 80) }}</span>
                            <a href="{{ route('lhp-inspektorat.setoran.index', $lhpSetoran->id) }}"
                                class="rounded bg-yellow-500 px-2 py-0.5 text-xs font-semibold text-white hover:bg-yellow-600">Verifikasi {{ $setoranMenunggu[$lhpSetoran->id] }} setoran</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mt-4 overflow-x-auto">
            <table data-datatable class="w-full text-sm">
                <thead>
                    <tr class="border-y border-slate-200 bg-slate-50 text-left text-slate-600">
                        <th class="w-12 px-3 py-2.5 font-semibold">No</th>
                        <th class="w-56 px-3 py-2.5 font-semibold">Detail Nomor &amp; Tanggal</th>
                        <th class="px-3 py-2.5 font-semibold">Detail Data</th>
                        <th class="w-44 px-3 py-2.5 text-center font-semibold">Status</th>
                        <th class="w-28 px-3 py-2.5 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lhps as $lhp)
                        <tr class="border-b border-slate-100 align-top">
                            <td class="px-3 py-3">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3">
                                <p class="text-xs text-slate-500">Nomor ST</p>
                                <p class="font-medium">{{ $lhp->nomor_st }}</p>
                                <p class="mt-1 text-xs text-slate-500">Tanggal ST</p>
                                <p class="font-medium">{{ $lhp->tanggal_st->locale('id')->translatedFormat('d F Y') }}</p>
                                <p class="mt-1 text-xs text-slate-500">Nomor LHP</p>
                                <p class="font-medium">{{ $lhp->nomor_lhp }}</p>
                                <p class="mt-1 text-xs text-slate-500">Tanggal LHP</p>
                                <p class="font-medium">{{ $lhp->tanggal_lhp->locale('id')->translatedFormat('d F Y') }}</p>
                            </td>
                            <td class="px-3 py-3">
                                <p class="text-xs text-slate-500">Jenis Pengawasan/Objek Pemeriksaan</p>
                                <p class="font-medium">{{ $lhp->jenisPengawasan?->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">Judul Laporan</p>
                                <p class="font-medium">{{ $lhp->judul_laporan }}</p>
                                <p class="mt-1 text-xs text-slate-500">Tahun Pemeriksaan</p>
                                <p class="font-medium">{{ $lhp->tahun_pemeriksaan }}</p>
                                <p class="mt-1 text-xs text-slate-500">Isi LHP</p>
                                <p class="font-medium">{{ $lhp->temuans_count }} temuan, {{ $lhp->rekomendasis_count }} rekomendasi</p>
                            </td>
                            <td class="px-3 py-3 text-center">
                                @if ($lhp->status === 'menunggu_validasi')
                                    <span class="rounded-full bg-yellow-100 px-3 py-1 text-xs font-semibold text-yellow-700">Menunggu di Validasi</span>
                                @elseif ($lhp->status === 'setuju')
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Setuju</span>
                                    <p class="mt-1 text-xs text-slate-600">{{ $lhp->keterangan_validasi }}</p>
                                    @include('lhp_inspektorat.partials.status-setoran-susulan', ['jumlahMenunggu' => $setoranMenunggu[$lhp->id] ?? 0, 'jumlahDitolak' => 0])
                                @else
                                    <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Tolak</span>
                                    <p class="mt-1 text-xs text-slate-600">{{ $lhp->keterangan_validasi }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    @if ($lhp->status === 'menunggu_validasi')
                                        <button type="button" title="Validasi LHP"
                                            data-validasi data-validasi-action="{{ route('lhp-inspektorat.validasi', $lhp->id) }}"
                                            data-validasi-judul="{{ $lhp->judul_laporan }}"
                                            class="rounded bg-green-500 p-1.5 text-white hover:bg-green-600">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                        </button>
                                    @endif
                                    <a href="{{ route('lhp-inspektorat.show', $lhp->id) }}" title="Detail LHP"
                                        class="rounded border border-amber-400 p-1.5 text-amber-500 hover:bg-amber-50">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                    </a>
                                    @if ($lhp->status === 'setuju')
                                        <a href="{{ route('lhp-inspektorat.setoran.index', $lhp->id) }}" title="Verifikasi Setoran Susulan"
                                            class="rounded bg-emerald-500 p-1.5 text-white hover:bg-emerald-600">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                                        </a>
                                        <a href="{{ route('lhp-inspektorat.rencana-aksi.index', $lhp->id) }}" title="Rencana Aksi"
                                            class="rounded bg-cyan-500 p-1.5 text-white hover:bg-cyan-600">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                                        </a>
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

    <div data-validasi-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-md rounded-xl bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                <h3 class="font-semibold text-slate-800">Validasi Data LHP</h3>
                <button type="button" data-modal-close class="text-slate-400 hover:text-slate-600" aria-label="Tutup">&times;</button>
            </div>
            <form method="POST" data-validasi-form action="#">
                @csrf
                <div class="space-y-4 px-5 py-4 text-sm text-slate-600">
                    <div class="rounded-lg bg-yellow-50 px-4 py-3 text-yellow-800">
                        <p class="font-semibold">&#9432; Informasi LHP</p>
                        <p>Judul Laporan = <span data-validasi-modal-judul class="font-semibold"></span></p>
                    </div>
                    <div>
                        <label for="validasi_status" class="mb-1 block font-medium text-slate-700">Pilih Validasi <span class="text-red-500">*</span></label>
                        <select id="validasi_status" name="status" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200">
                            <option value="">-- Pilih Validasi --</option>
                            <option value="setuju">Setuju</option>
                            <option value="tolak">Tolak</option>
                        </select>
                    </div>
                    <div>
                        <label for="validasi_keterangan" class="mb-1 block font-medium text-slate-700">Keterangan</label>
                        <textarea id="validasi_keterangan" name="keterangan_validasi" rows="3" maxlength="1000"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200"
                            placeholder="Masukkan Keterangan"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3">
                    <button type="button" data-modal-close
                        class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-200">Tutup</button>
                    <button type="submit"
                        class="rounded-lg bg-green-500 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600">Validasi</button>
                </div>
            </form>
        </div>
    </div>
@endsection
