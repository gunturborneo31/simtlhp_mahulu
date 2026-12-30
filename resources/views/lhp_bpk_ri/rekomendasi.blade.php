@extends('layouts.app')

@php
    $bisaKelola = auth()->user()->hasRole('Admin', 'Pengelola Data');
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200 disabled:bg-slate-50 disabled:text-slate-700';
    $lhp = $temuan->subObjek->lhp;
    // Sen ditampilkan hanya bila ada, agar nilai dari Matriks BPK (mis. 148.705.200,96) tidak terbulatkan saat disimpan ulang.
    $rupiah = \App\Services\Rupiah::format(...);
    $warnaStatus = [
        'sesuai' => 'bg-green-100 text-green-700',
        'belum_sesuai' => 'bg-yellow-100 text-yellow-700',
        'belum_ditindaklanjuti' => 'bg-red-100 text-red-700',
        'tddas' => 'bg-slate-200 text-slate-700',
    ];
@endphp

@section('title', 'Rekomendasi Temuan BPK RI')
@section('page-title', 'Rekomendasi Temuan')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <a href="{{ route('lhp-bpk-ri.index') }}" class="hover:text-sky-600">BPK RI</a>
    <span>&rsaquo;</span>
    <a href="{{ route('lhp-bpk-ri.sub-objek', $lhp->id) }}" class="hover:text-sky-600">Sub Objek</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">Rekomendasi</span>
@endsection

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <a href="{{ route('lhp-bpk-ri.sub-objek', $lhp->id) }}"
            class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            &larr; Kembali
        </a>

        <h2 class="mt-4 text-lg font-bold text-slate-800">Rekomendasi &amp; Rencana Aksi Temuan</h2>

        <div class="mt-3 rounded-lg border border-amber-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
            <p class="font-semibold">&#9432; Informasi Temuan :</p>
            <ul class="mt-1 list-inside list-disc">
                <li>Nomor LHP = {{ $lhp->nomor_lhp }} ({{ $lhp->opd?->nama }})</li>
                <li>Sub Objek Pemeriksaan = {{ $temuan->subObjek->nama_sub_objek }}</li>
                <li>Judul Temuan = {{ $temuan->judul_temuan }}</li>
                <li>Nilai Temuan = Rp {{ $rupiah($temuan->nilai_temuan) }}</li>
                <li>Paket Pekerjaan = {{ $temuan->paket_pekerjaan }}</li>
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
                <button type="button" data-show-target="[data-rekomendasi-baru]"
                    class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">+ Tambah</button>
            </div>

            <form data-rekomendasi-baru method="POST" enctype="multipart/form-data" action="{{ route('lhp-bpk-ri.rekomendasi.store', $temuan->id) }}"
                class="{{ $errors->any() && old('_baru') ? '' : 'hidden' }} mt-3 rounded-lg border border-sky-200 bg-sky-50/50 p-4">
                @csrf
                <input type="hidden" name="_baru" value="1">
                <p class="mb-3 text-sm font-semibold text-slate-700">Tambah Rekomendasi</p>
                @include('lhp_bpk_ri.partials.rekomendasi-isian', ['nilai' => old('_baru') ? old() : []])
                @include('lhp_bpk_ri.partials.rekomendasi-berkas', ['berkas' => collect(), 'idAwal' => 'berkas_baru', 'pakaiOld' => (bool) old('_baru')])
                <div class="mt-3 flex justify-end">
                    <button type="submit" class="rounded-lg bg-green-500 px-5 py-2 text-sm font-semibold text-white hover:bg-green-600">Simpan</button>
                </div>
            </form>
        @endif

        <div class="mt-4 space-y-3">
            @forelse ($temuan->rekomendasis as $rekomendasi)
                <form method="POST" enctype="multipart/form-data" action="{{ route('lhp-bpk-ri.rekomendasi.update', [$temuan->id, $rekomendasi->id]) }}"
                    class="rounded-lg border border-slate-200 p-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_versi" value="{{ \App\Services\VersiData::baris($rekomendasi) }}">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-slate-700">Rekomendasi {{ $loop->iteration }}</p>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $warnaStatus[$rekomendasi->status] ?? '' }}">{{ $rekomendasi->statusLabel() }}</span>
                    </div>
                    @if ($peringatan = $rekomendasi->peringatanPemantauan())
                        <div class="mb-3 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            <p class="font-semibold">Periksa hasil pemantauan (kolom Jml diubah lewat <a href="{{ route('lhp-bpk-ri.edit', $lhp->lhp_bpk_ri_id) }}" class="underline">Edit LHP</a>):</p>
                            <ul class="mt-1 list-inside list-disc">
                                @foreach ($peringatan as $pesan)
                                    <li>{{ $pesan }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @include('lhp_bpk_ri.partials.rekomendasi-isian', ['nilai' => [
                        ...$rekomendasi->only(['uraian_rekomendasi', 'status', 'kesimpulan', 'rencana_aksi', 'waktu_pelaksanaan', 'keterangan']),
                        ...collect(['nilai_rekomendasi', 'nilai_sesuai', 'nilai_belum_sesuai', 'nilai_belum_ditindaklanjuti', 'nilai_tddas', 'nilai_penyetoran'])
                            ->mapWithKeys(fn ($kolom) => [$kolom => $rupiah($rekomendasi->{$kolom})])->all(),
                        'tanggal_setor' => $rekomendasi->tanggal_setor?->format('Y-m-d'),
                        'riwayat_tl' => $rekomendasi->isianTindakLanjut(),
                    ], 'turunanPaket' => array_keys(\App\Models\LhpBpkRiTemuanRekomendasi::turunanPaket($rekomendasi->pakets))])
                    @if ($rekomendasi->pakets->isNotEmpty())
                        <div class="mt-3 overflow-x-auto">
                            <p class="mb-1 text-xs font-semibold text-slate-600">Paket Pekerjaan (diubah lewat <a href="{{ route('lhp-bpk-ri.edit', $lhp->lhp_bpk_ri_id) }}" class="text-sky-700 underline">Edit LHP</a>)</p>
                            <table class="w-full border-collapse text-sm">
                                <thead class="bg-slate-100 text-left text-xs text-slate-600">
                                    <tr><th class="border border-slate-200 px-2 py-1">Nama Paket Pekerjaan</th><th class="border border-slate-200 px-2 py-1">Nama Penyedia</th>@foreach (['Nilai Rekomendasi', 'Sesuai', 'Setor', 'Sisa'] as $kepala)<th class="border border-slate-200 px-2 py-1 text-right">{{ $kepala }} (Rp)</th>@endforeach<th class="border border-slate-200 px-2 py-1">Tgl Setor</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($rekomendasi->pakets as $paket)
                                        <tr>
                                            <td class="border border-slate-200 px-2 py-1">{{ $paket->nama_paket }}</td>
                                            <td class="border border-slate-200 px-2 py-1">{{ $paket->nama_penyedia ?: '-' }}</td>
                                            @foreach ([$paket->nilai, $paket->nilai_sesuai, $paket->nilaiSetoran(), (float) $paket->nilai - $paket->nilaiSetoran()] as $nilaiPaket)
                                                <td class="border border-slate-200 px-2 py-1 text-right">{{ round((float) $nilaiPaket, 2) != 0 ? $rupiah($nilaiPaket) : '-' }}</td>
                                            @endforeach
                                            <td class="border border-slate-200 px-2 py-1">@if ($paket->setorans->count() > 1)
                                                    @foreach ($paket->setorans as $setoran)
                                                        <div class="whitespace-nowrap">{{ $setoran->tanggal?->format('d-m-Y') ?? 'Tanpa tanggal' }}: {{ $rupiah($setoran->nilai) }}</div>
                                                    @endforeach
                                                @else
                                                    {{ $paket->tanggal_setor?->format('d-m-Y') ?? '-' }}
                                                @endif</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    @include('lhp_bpk_ri.partials.rekomendasi-berkas', ['berkas' => $rekomendasi->berkasTindakLanjut, 'idAwal' => 'berkas_'.$rekomendasi->id, 'pakaiOld' => false])
                    @if ($bisaKelola)
                        <div class="mt-3 flex justify-end gap-2">
                            <button type="button" title="Hapus"
                                data-delete data-delete-action="{{ route('lhp-bpk-ri.rekomendasi.destroy', [$temuan->id, $rekomendasi->id]) }}"
                                data-delete-name="{{ \Illuminate\Support\Str::limit($rekomendasi->uraian_rekomendasi, 30) }}"
                                class="rounded-lg border border-red-500 px-4 py-2 text-sm font-semibold text-red-500 hover:bg-red-50">Hapus</button>
                            <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan Perubahan</button>
                        </div>
                    @endif
                </form>
            @empty
                <p class="rounded-lg border border-dashed border-slate-300 py-6 text-center text-sm font-semibold text-slate-400">--- Belum Ada Rekomendasi ----</p>
            @endforelse
        </div>
    </div>
@endsection
