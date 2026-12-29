@extends('layouts.app')

@section('title', 'Setoran Susulan LHP Inspektorat')
@section('page-title', 'Data LHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <a href="{{ route('lhp-inspektorat.index') }}" class="hover:text-sky-600">Inspektorat</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">Setoran Susulan</span>
@endsection

{{--
    Setoran susulan LHP yang sudah disetujui. Pengelola menambah riwayat Nilai Selesai/Setoran dan dokumen bukti
    per penanggung jawab; verifikator hanya memverifikasi setoran baru tersebut (Setuju/Tolak per setoran).
--}}
@use('App\Models\LhpInspektoratPenanggungJawabSetoran', 'Setoran')
@use('App\Models\LhpInspektoratRekomendasi')
@php
    $bisaKelola = auth()->user()->hasRole('Admin', 'Pengelola Data');
    $bisaVerifikasi = auth()->user()->hasRole('Admin', 'Verifikator');
    $angka = fn ($nilai) => \App\Services\Rupiah::format($nilai);
    $semuaSetoran = $lhp->temuans->flatMap->rekomendasis->flatMap->penanggungJawabs->flatMap->setorans;
    $jumlahMenunggu = $semuaSetoran->where('status_validasi', Setoran::STATUS_MENUNGGU_VALIDASI)->count();
    $jumlahDitolak = $semuaSetoran->where('status_validasi', Setoran::STATUS_TOLAK)->count();
    $kelasInput = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
@endphp

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <a href="{{ $bisaKelola ? route('lhp-inspektorat.index') : route('validasi.index') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            &larr; Kembali
        </a>

        <h2 class="mt-4 text-lg font-bold text-slate-800">Setoran Susulan</h2>

        <div class="mt-3 rounded-lg bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
            <p class="font-semibold">&#9432; Informasi LHP :</p>
            <ul class="mt-1 list-inside list-disc">
                <li>Nomor LHP = {{ $lhp->nomor_lhp }}</li>
                <li>Judul Laporan = {{ $lhp->judul_laporan }}</li>
                <li>Status LHP = <span class="font-semibold text-green-700">Setuju</span></li>
            </ul>
            <p class="mt-2">
                LHP ini sudah disetujui. Setoran baru beserta dokumen buktinya berstatus <b>Menunggu Verifikasi</b> dan
                baru dihitung ke Nilai Selesai/Setoran setelah disetujui verifikator. Data LHP lain tidak divalidasi ulang.
            </p>
            <p class="mt-2 flex flex-wrap gap-2">
                <span class="rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-semibold text-yellow-700">{{ $jumlahMenunggu }} setoran menunggu verifikasi</span>
                @if ($jumlahDitolak > 0)
                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">{{ $jumlahDitolak }} setoran ditolak</span>
                @endif
            </p>
        </div>

        @php
    $adaPenanggungJawab = false;
@endphp
        @foreach ($lhp->temuans as $temuan)
            <section class="mt-5 rounded-lg border border-slate-200">
                <div class="rounded-t-lg bg-slate-50 px-4 py-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-sky-600">Temuan {{ $loop->iteration }}</p>
                    <p class="font-semibold text-slate-800">{{ $temuan->judul_temuan }}</p>
                </div>

                <div class="space-y-4 p-4">
                    @foreach ($temuan->rekomendasis as $rekomendasi)
                        @php
                            $administrasi = $rekomendasi->jenis_rekomendasi === LhpInspektoratRekomendasi::JENIS_ADMINISTRASI;
                            $satuan = $administrasi ? '' : 'Rp ';
                            $sebutan = $administrasi ? 'Jumlah' : 'Nilai';
                        @endphp
                        <div class="rounded-lg border border-slate-200">
                            <div class="border-b border-slate-100 px-4 py-2">
                                <p class="text-sm font-semibold text-slate-700">Rekomendasi {{ $loop->iteration }}
                                    <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">{{ $administrasi ? 'Administrasi' : 'Uang' }}</span>
                                </p>
                                <p class="text-xs text-slate-600">{{ $rekomendasi->uraian_rekomendasi }}</p>
                                @include('lhp_inspektorat.partials.peringatan-kategori', ['pesan' => $rekomendasi->peringatanKategori()])
                                @if ($bisaVerifikasi && ($kategoriSeharusnya = $rekomendasi->kategoriSeharusnya()))
                                    <form method="POST" action="{{ route('lhp-inspektorat.setoran.kategori', [$lhp->id, $rekomendasi->id]) }}" class="mt-1.5">
                                        @csrf
                                        <button type="submit" class="rounded bg-amber-500 px-3 py-1 text-xs font-semibold text-white hover:bg-amber-600">Ubah Kategori menjadi {{ $kategoriSeharusnya }}</button>
                                    </form>
                                @endif
                            </div>

                            @forelse ($rekomendasi->penanggungJawabs as $penanggungJawab)
                                @php
                                    $adaPenanggungJawab = true;
                                    $menungguPj = $penanggungJawab->setorans->where('status_validasi', Setoran::STATUS_MENUNGGU_VALIDASI)->sum('nilai_selesai');
                                    $sisaBisaDiajukan = max(0, (float) $penanggungJawab->nilai_belum - (float) $menungguPj);
                                    $bag = $errors->getBag('setoran_'.$penanggungJawab->id);
                                    $daftarSetoran = $penanggungJawab->setorans->reject(fn ($setoran) => $setoran->status_validasi === null
                                        && (float) $setoran->nilai_selesai == 0 && $setoran->berkasDokumen->isEmpty())->values();
                                @endphp
                                <div id="pj-{{ $penanggungJawab->id }}" class="scroll-mt-24 border-b border-slate-100 px-4 py-3 last:border-b-0">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <p class="font-semibold text-slate-800">{{ $penanggungJawab->nama }}</p>
                                        <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-xs sm:grid-cols-4">
                                            <div><dt class="text-slate-500">{{ $sebutan }} Temuan</dt><dd class="font-semibold text-slate-800">{{ $satuan.$angka($penanggungJawab->nilai_temuan) }}</dd></div>
                                            <div><dt class="text-slate-500">Selesai/Setoran (terverifikasi)</dt><dd class="font-semibold text-green-700">{{ $satuan.$angka($penanggungJawab->nilai_selesai) }}</dd></div>
                                            <div><dt class="text-slate-500">Menunggu Verifikasi</dt><dd class="font-semibold text-yellow-700">{{ $satuan.$angka($menungguPj) }}</dd></div>
                                            <div><dt class="text-slate-500">{{ $sebutan }} Belum</dt><dd class="font-semibold text-red-600">{{ $satuan.$angka($penanggungJawab->nilai_belum) }}</dd></div>
                                        </dl>
                                    </div>

                                    <div class="mt-3 overflow-x-auto rounded-lg border border-slate-200">
                                        <table class="w-full min-w-[820px] text-sm">
                                            <thead>
                                                <tr class="bg-slate-50 text-left text-slate-600">
                                                    <th class="w-10 px-3 py-2 font-semibold">No</th>
                                                    <th class="w-40 px-3 py-2 font-semibold">{{ $sebutan }} Setoran</th>
                                                    <th class="px-3 py-2 font-semibold">Dokumen Bukti</th>
                                                    <th class="w-52 px-3 py-2 font-semibold">Status</th>
                                                    <th class="w-72 px-3 py-2 font-semibold">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                @forelse ($daftarSetoran as $setoran)
                                                    <tr class="align-top {{ $setoran->status_validasi === Setoran::STATUS_MENUNGGU_VALIDASI ? 'bg-yellow-50/60' : '' }}" data-setoran-susulan="{{ $setoran->id }}">
                                                        <td class="px-3 py-2 text-slate-500">{{ $loop->iteration }}</td>
                                                        <td class="px-3 py-2 font-medium text-slate-800">{{ $satuan.$angka($setoran->nilai_selesai) }}</td>
                                                        <td class="px-3 py-2">
                                                            @if ($setoran->berkasDokumen->isEmpty())
                                                                <span class="text-xs text-slate-400">-</span>
                                                            @else
                                                                @include('lhp_inspektorat.partials.daftar-dokumen-ringkas', ['daftarBerkas' => $setoran->berkasDokumen])
                                                            @endif
                                                        </td>
                                                        <td class="px-3 py-2 text-xs">
                                                            @switch($setoran->status_validasi)
                                                                @case(Setoran::STATUS_MENUNGGU_VALIDASI)
                                                                    <span class="rounded-full bg-yellow-100 px-2 py-0.5 font-semibold text-yellow-700">Menunggu Verifikasi</span>
                                                                    <p class="mt-1 text-slate-500">Diajukan {{ $setoran->diajukan_at?->locale('id')->translatedFormat('d M Y H:i') }}{{ $setoran->pengaju ? ' oleh '.$setoran->pengaju->name : '' }}</p>
                                                                    @break
                                                                @case(Setoran::STATUS_SETUJU)
                                                                    <span class="rounded-full bg-green-100 px-2 py-0.5 font-semibold text-green-700">Disetujui</span>
                                                                    <p class="mt-1 text-slate-500">{{ $setoran->divalidasi_at?->locale('id')->translatedFormat('d M Y H:i') }}</p>
                                                                    @if ($setoran->keterangan_validasi)
                                                                        <p class="mt-0.5 text-slate-600">{{ $setoran->keterangan_validasi }}</p>
                                                                    @endif
                                                                    @break
                                                                @case(Setoran::STATUS_TOLAK)
                                                                    <span class="rounded-full bg-red-100 px-2 py-0.5 font-semibold text-red-700">Ditolak</span>
                                                                    <p class="mt-1 text-slate-600">{{ $setoran->keterangan_validasi }}</p>
                                                                    @break
                                                                @default
                                                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 font-semibold text-slate-600">Disetujui bersama LHP</span>
                                                            @endswitch
                                                        </td>
                                                        <td class="px-3 py-2">
                                                            @if ($bisaVerifikasi && $setoran->status_validasi === Setoran::STATUS_MENUNGGU_VALIDASI)
                                                                @php
    $bagValidasi = $errors->getBag('validasi_'.$setoran->id);
@endphp
                                                                <form method="POST" action="{{ route('lhp-inspektorat.setoran.validasi', [$lhp->id, $setoran->id]) }}" class="space-y-1.5">
                                                                    @csrf
                                                                    <input type="text" name="keterangan_validasi" maxlength="1000" placeholder="Keterangan (wajib bila ditolak)"
                                                                        aria-label="Keterangan verifikasi setoran" value="{{ $bagValidasi->any() ? old('keterangan_validasi') : '' }}"
                                                                        class="w-full rounded border border-slate-300 px-2 py-1 text-xs focus:border-sky-500 focus:outline-none">
                                                                    @foreach ($bagValidasi->all() as $pesan)
                                                                        <p class="text-[11px] font-semibold text-red-600">{{ $pesan }}</p>
                                                                    @endforeach
                                                                    @if ($kategoriSetelah = $rekomendasi->kategoriSeharusnya((float) $setoran->nilai_selesai))
                                                                        <label class="flex items-start gap-1.5 text-xs text-slate-700">
                                                                            <input type="checkbox" name="ubah_kategori" value="1" checked class="mt-0.5">
                                                                            <span>Bila disetujui, ubah Kategori {{ $rekomendasi->jenisStatus->kode_status }} menjadi <b>{{ $kategoriSetelah }}</b>{{ $kategoriSetelah === 'S' ? ' (setoran lunas)' : '' }}</span>
                                                                        </label>
                                                                    @endif
                                                                    <div class="flex gap-1.5">
                                                                        <button type="submit" name="status" value="setuju"
                                                                            class="rounded bg-green-500 px-3 py-1 text-xs font-semibold text-white hover:bg-green-600">Setujui</button>
                                                                        <button type="submit" name="status" value="tolak"
                                                                            class="rounded bg-red-500 px-3 py-1 text-xs font-semibold text-white hover:bg-red-600">Tolak</button>
                                                                    </div>
                                                                </form>
                                                            @endif
                                                            @if ($bisaKelola && $setoran->bisaDibatalkan())
                                                                <button type="button" title="Batalkan setoran"
                                                                    data-delete data-delete-action="{{ route('lhp-inspektorat.setoran.destroy', [$lhp->id, $setoran->id]) }}"
                                                                    data-delete-name="setoran {{ $satuan.$angka($setoran->nilai_selesai) }} milik {{ $penanggungJawab->nama }}"
                                                                    class="{{ $bisaVerifikasi && $setoran->status_validasi === Setoran::STATUS_MENUNGGU_VALIDASI ? 'mt-1.5' : '' }} rounded border border-red-500 px-2 py-1 text-xs font-semibold text-red-500 hover:bg-red-50">Batalkan</button>
                                                            @endif
                                                            @if (! $setoran->bisaDibatalkan() && $setoran->status_validasi !== Setoran::STATUS_MENUNGGU_VALIDASI)
                                                                <span class="text-xs text-slate-400">-</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="5" class="px-3 py-3 text-center text-xs text-slate-500">Belum ada setoran.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>

                                    @if ($bisaKelola)
                                        @if ($sisaBisaDiajukan > 0)
                                            <details class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50/50" @if ($bag->any()) open @endif>
                                                <summary class="cursor-pointer px-3 py-2 text-sm font-semibold text-emerald-700">+ Tambah Setoran untuk {{ $penanggungJawab->nama }}</summary>
                                                <form method="POST" action="{{ route('lhp-inspektorat.setoran.store', [$lhp->id, $penanggungJawab->id]) }}" enctype="multipart/form-data"
                                                    class="grid grid-cols-1 items-start gap-3 border-t border-emerald-200 p-3 md:grid-cols-[12rem_minmax(0,1fr)_auto]">
                                                    @csrf
                                                    <div>
                                                        <label for="setoran-nilai-{{ $penanggungJawab->id }}" class="mb-1 block text-xs font-medium text-slate-600">{{ $sebutan }} Setoran {{ $administrasi ? '' : '(Rp)' }} <span class="text-red-500">*</span></label>
                                                        <input id="setoran-nilai-{{ $penanggungJawab->id }}" class="{{ $kelasInput }}" name="nilai_selesai" type="text" inputmode="decimal" autocomplete="off"
                                                            data-rupiah required placeholder="0" value="{{ $bag->any() ? old('nilai_selesai') : '' }}">
                                                        <p class="mt-1 text-[11px] text-slate-500">Maksimal {{ $satuan.$angka($sisaBisaDiajukan) }}</p>
                                                    </div>
                                                    <div class="min-w-0">
                                                        <span class="mb-1 block text-xs font-medium text-slate-600">Dokumen Bukti <span class="text-red-500">*</span></span>
                                                        @include('lhp_inspektorat.partials.input-dokumen', ['name' => 'dokumen', 'pakaiKeterangan' => true])
                                                    </div>
                                                    <button type="submit" class="self-end rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Ajukan Setoran</button>
                                                    @if ($bag->any())
                                                        <ul class="list-inside list-disc text-xs font-semibold text-red-600 md:col-span-3">
                                                            @foreach ($bag->all() as $pesan)
                                                                <li>{{ $pesan }}</li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                </form>
                                            </details>
                                        @elseif ((float) $penanggungJawab->nilai_belum <= 0)
                                            <p class="mt-2 text-xs font-semibold text-green-700">Sudah lunas: seluruh {{ strtolower($sebutan) }} temuan sudah disetor.</p>
                                        @else
                                            <p class="mt-2 text-xs font-semibold text-yellow-700">Sisa {{ strtolower($sebutan) }} belum sudah tercakup setoran yang menunggu verifikasi.</p>
                                        @endif
                                    @endif
                                </div>
                            @empty
                                <p class="px-4 py-3 text-xs text-slate-500">Rekomendasi ini tidak memiliki penanggung jawab.</p>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        @unless ($adaPenanggungJawab)
            <p class="mt-5 text-center text-sm font-semibold text-slate-500">LHP ini belum memiliki penanggung jawab, sehingga tidak ada setoran yang bisa ditambahkan.</p>
        @endunless
    </div>
@endsection
