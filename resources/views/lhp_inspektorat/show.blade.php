@extends('layouts.app')

@section('title', 'Detail LHP Inspektorat')
@section('page-title', 'Data LHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <a href="{{ route('lhp-inspektorat.index') }}" class="hover:text-sky-600">Inspektorat</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">Detail</span>
@endsection

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <a href="{{ route('lhp-inspektorat.index') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            &larr; Kembali
        </a>

        <h2 class="mt-4 text-lg font-bold text-slate-800">Detail LHP Inspektorat</h2>

        @php
            $rows = [
                'Nomor LHP' => $lhp->nomor_lhp,
                'Tanggal LHP' => $lhp->tanggal_lhp->locale('id')->translatedFormat('d F Y'),
                'Judul Laporan' => $lhp->judul_laporan,
                'Tahun Pemeriksaan' => $lhp->tahun_pemeriksaan,
                'Pagu Anggaran yang diawasi' => 'Rp ' . number_format((float) $lhp->pagu_anggaran, 0, ',', '.'),
                'Tahun Anggaran yang diawasi' => $lhp->tahun_anggaran_diawasi,
                'Bidang/Wilayah Kerja' => $lhp->bidangWilayahKerja?->name,
                'Jenis Pengawasan/Objek Pemeriksaan' => $lhp->jenisPengawasan?->name,
                'Jumlah Laporan' => $lhp->jumlah_laporan,
                'Nama Objek Pemeriksaan' => $lhp->opd?->kode_nama,
                'Kecamatan' => $lhp->opd?->kecamatan ?: '-',
                'Jumlah Temuan' => $lhp->temuans->count(),
                'Total Nilai Temuan' => 'Rp ' . number_format($lhp->totalNilaiTemuan(), 0, ',', '.'),
                'Total Jumlah Rekomendasi' => $lhp->jumlah_rekomendasi,
                'Total Jumlah Selesai' => $lhp->jumlah_selesai,
                'Total Jumlah Dalam Proses' => $lhp->jumlah_dalam_proses,
                'Total Jumlah Belum Ditindaklanjuti' => $lhp->jumlah_belum_ditindaklanjuti,
                'Total Jumlah Tidak Dapat Ditindak Lanjuti dengan alasan yang Sah' => $lhp->jumlah_tidak_dapat_ditindaklanjuti,
                'Total Jumlah Sisa yang belum ditindaklanjuti' => $lhp->jumlah_sisa,
                ...collect(\App\Models\LhpInspektorat::LABEL_NILAI_TINDAK_LANJUT)
                    ->mapWithKeys(fn (string $teks, string $kolom) => ['Total '.$teks => 'Rp ' . number_format((float) $lhp->{$kolom}, 0, ',', '.')])
                    ->all(),
                'Nomor ST' => $lhp->nomor_st,
                'Tanggal ST' => $lhp->tanggal_st->locale('id')->translatedFormat('d F Y'),
            ];
        @endphp

        <dl class="mt-4 divide-y divide-slate-100 text-sm">
            @foreach ($rows as $rowLabel => $value)
                <div class="grid gap-1 py-2.5 md:grid-cols-[320px_1fr]">
                    <dt class="font-medium text-slate-600">{{ $rowLabel }}</dt>
                    <dd class="text-slate-800">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        @if (auth()->user()->hasRole('Verifikator', 'Admin') && $lhp->status === 'menunggu_validasi')
            <div class="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4">
                <h3 class="text-base font-semibold text-slate-800">Validasi LHP</h3>
                <form method="POST" action="{{ route('lhp-inspektorat.validasi', $lhp->id) }}" class="mt-3 space-y-3">
                    @csrf

                    <div>
                        <label for="keterangan_validasi" class="mb-1 block text-sm font-medium text-slate-700">Catatan validasi</label>
                        <textarea id="keterangan_validasi" name="keterangan_validasi" rows="3"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200"
                            placeholder="Tuliskan catatan untuk persetujuan atau penolakan..."></textarea>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button type="submit" name="status" value="setuju" onclick="return confirm('Setujui LHP ini? LHP yang disetujui tidak dapat diubah lagi.')"
                            class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                            Setujui
                        </button>
                        <button type="submit" name="status" value="tolak" onclick="return confirm('Tolak LHP ini untuk diperbaiki?')"
                            class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
                            Tolak
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <h3 class="mt-6 font-semibold text-slate-800">Upload LHP</h3>
        <div class="mt-3">
            @include('lhp_inspektorat.partials.daftar-tlhp', ['lhp' => $lhp])
        </div>

        <h3 class="mt-6 font-semibold text-slate-800">Temuan &amp; Rekomendasi</h3>
        @forelse ($lhp->temuans as $temuan)
            <section class="mt-3 rounded-lg border border-slate-200">
                <div class="rounded-t-lg bg-slate-50 px-4 py-3 text-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-sky-600">Temuan {{ $loop->iteration }}</p>
                    <p class="font-semibold text-slate-800">{{ $temuan->judul_temuan }}</p>
                    <dl class="mt-2 grid gap-1 md:grid-cols-[200px_1fr]">
                        <dt class="text-slate-600">Kode Temuan</dt>
                        <dd class="text-slate-800">{{ $temuan->temuan ? $temuan->temuan->kode_lengkap.' - '.$temuan->temuan->deskripsi_jenis : '-' }}</dd>
                        <dt class="text-slate-600">Nilai Temuan</dt>
                        <dd class="text-slate-800">Rp {{ number_format((float) $temuan->nilai_temuan, 0, ',', '.') }}</dd>
                        <dt class="text-slate-600">Uraian Ringkas Penyebab</dt>
                        <dd class="text-slate-800">{{ $temuan->uraian_ringkas_penyebab ?: '-' }}</dd>
                    </dl>
                    <div class="mt-3">
                        @include('lhp_inspektorat.partials.daftar-penanggung-jawab', ['temuan' => $temuan])
                    </div>
                    <div class="mt-2">
                        @include('lhp_inspektorat.partials.ringkasan-rekap-temuan', ['temuan' => $temuan])
                    </div>
                    <div class="mt-3">
                        <p class="mb-1 text-sm font-semibold text-slate-700">Upload TLHP Temuan ({{ $temuan->berkasTlhp->count() }})</p>
                        @include('lhp_inspektorat.partials.daftar-tlhp', ['lhp' => $lhp, 'daftarBerkas' => $temuan->berkasTlhp, 'labelBerkas' => 'file TLHP temuan'])
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-t border-slate-200 text-left text-slate-600">
                                <th class="px-3 py-2 font-semibold">Uraian Rekomendasi</th>
                                <th class="w-36 px-3 py-2 font-semibold">Kode Rekomendasi</th>
                                <th class="w-24 px-3 py-2 font-semibold">Kategori</th>
                                <th class="w-36 px-3 py-2 font-semibold">Jenis Kerugian</th>
                                <th class="px-3 py-2 font-semibold">Dokumen Bahan Tindak Lanjut</th>
                                <th class="w-28 px-3 py-2 font-semibold">Dokumen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($temuan->rekomendasis as $rekomendasi)
                                <tr>
                                    <td class="px-3 py-2">{{ $rekomendasi->uraian_rekomendasi }}</td>
                                    <td class="px-3 py-2">{{ $rekomendasi->rekomendasi?->kode_rekomendasi }}</td>
                                    <td class="px-3 py-2">{{ $rekomendasi->jenisStatus?->kode_status }}</td>
                                    <td class="px-3 py-2">{{ $rekomendasi->jenisKerugian?->name }}</td>
                                    <td class="px-3 py-2 whitespace-pre-line">{{ $rekomendasi->dokumen_bahan_tl ?: '-' }}</td>
                                    <td class="px-3 py-2">
                                        @if ($rekomendasi->dokumen_path)
                                            <a href="{{ route('lhp-inspektorat.dokumen', $rekomendasi->id) }}"
                                                class="text-cyan-600 hover:underline">Download</a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-3 py-4 text-center font-semibold text-slate-500">--- Belum Ada Rekomendasi ----</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <p class="mt-2 rounded-lg border border-slate-200 px-4 py-6 text-center font-semibold text-slate-500">--- Belum Ada Temuan ----</p>
        @endforelse
    </div>
@endsection
