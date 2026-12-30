@extends('layouts.app')

@php
    $isEdit = $lhp !== null;
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
    $label = 'mb-1 block text-sm font-medium text-slate-700';
    // Tahun tersimpan di luar rentang tetap ditampilkan agar tidak berganti sendiri saat disimpan ulang.
    $tahunOptions = collect(range(now()->year, 2014))->merge([$lhp?->tahun_pemeriksaan, $lhp?->tahun_anggaran_diawasi])->filter()->unique()->sortDesc();
    $old = fn (string $key, $default = null) => old($key, $lhp?->{$key} ?? $default);
    $oldRupiah = fn (string $key, $default = null) => old($key) ?? (($nilai = $lhp?->{$key} ?? $default) === null ? '' : \App\Services\Rupiah::format($nilai));
@endphp

@section('title', ($isEdit ? 'Edit' : 'Tambah') . ' LHP Inspektorat')
@section('page-title', 'Data LHP')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <a href="{{ route('lhp-inspektorat.index') }}" class="hover:text-sky-600">Inspektorat</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">{{ $isEdit ? 'Edit' : 'Tambah' }}</span>
@endsection

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <a href="{{ route('lhp-inspektorat.index') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            &larr; Kembali
        </a>

        <h2 class="mt-4 text-lg font-bold text-slate-800">{{ $isEdit ? 'Edit' : 'Tambah' }} LHP Inspektorat</h2>
        @unless ($isEdit)
            <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                Form ini untuk <span class="font-semibold">LHP baru</span>. Bila hanya ingin menambah temuan pada LHP yang sudah ada,
                kembali ke <a href="{{ route('lhp-inspektorat.index') }}" class="font-semibold underline">Data LHP</a>
                lalu klik <span class="font-semibold">+ Tambah Temuan pada LHP ini</span> di baris LHP-nya.
            </p>
        @endunless
        <p class="mt-1 text-sm font-semibold text-slate-600">Yang bertanda <span class="text-red-500">*</span> wajib diisi/dipilih.</p>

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

        <form method="POST" enctype="multipart/form-data" class="mt-5 space-y-4"
            action="{{ $isEdit ? route('lhp-inspektorat.update', $lhp->id) : route('lhp-inspektorat.store') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div>
                <label class="{{ $label }}" for="penomoran_id">Nomor dari Register Penomoran</label>
                <select class="{{ $input }}" id="penomoran_id" name="penomoran_id" data-register-nomor>
                    <option value="">-- LHP sebelum {{ config('penomoran.tahun_mulai') }}: ketik nomornya di bawah --</option>
                    @foreach ($registerOptions as $register)
                        <option value="{{ $register->id }}" @selected((string) $old('penomoran_id') === (string) $register->id)
                            data-register="{{ json_encode(['nomor_lhp' => $register->nomor, 'tanggal_lhp' => $register->tanggal_terbit->toDateString(), 'judul_laporan' => $register->judul, 'nomor_st' => $register->nomor_st, 'tanggal_st' => $register->tanggal_st->toDateString(), 'opd_id' => $register->opd_id]) }}">{{ $register->nomor }} - {{ $register->judul }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Wajib untuk LHP yang terbit mulai {{ config('penomoran.tahun_mulai') }}. Belum ada nomornya? Ajukan lewat <a href="{{ route('penomoran.index') }}" class="text-sky-700 underline">menu Penomoran</a>.</p>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="{{ $label }}" for="nomor_lhp">Nomor LHP <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="nomor_lhp" name="nomor_lhp" type="text" required placeholder="Masukkan Nomor LHP" value="{{ $old('nomor_lhp') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="tanggal_lhp">Tanggal LHP <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="tanggal_lhp" name="tanggal_lhp" type="date" required value="{{ old('tanggal_lhp', $lhp?->tanggal_lhp?->format('Y-m-d')) }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="judul_laporan">Judul Laporan <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="judul_laporan" name="judul_laporan" type="text" required placeholder="Masukkan Judul Laporan" value="{{ $old('judul_laporan') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="tahun_pemeriksaan">Tahun Pemeriksaan <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="tahun_pemeriksaan" name="tahun_pemeriksaan" required>
                        @foreach ($tahunOptions as $tahun)
                            <option value="{{ $tahun }}" @selected((string) $old('tahun_pemeriksaan', session('tahun_aktif')) === (string) $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}" for="pagu_anggaran">Pagu Anggaran yang diawasi <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="pagu_anggaran" name="pagu_anggaran" type="text" inputmode="decimal" autocomplete="off" data-rupiah required placeholder="Masukkan Pagu Anggaran yang diawasi" value="{{ $oldRupiah('pagu_anggaran') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="tahun_anggaran_diawasi">Tahun Anggaran yang diawasi <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="tahun_anggaran_diawasi" name="tahun_anggaran_diawasi" required>
                        @foreach ($tahunOptions as $tahun)
                            <option value="{{ $tahun }}" @selected((string) $old('tahun_anggaran_diawasi', session('tahun_aktif')) === (string) $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-4">
                <div>
                    <label class="{{ $label }}" for="bidang_wilayah_kerja_id">Bidang/Wilayah Kerja <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="bidang_wilayah_kerja_id" name="bidang_wilayah_kerja_id" required>
                        <option value="">-- Pilih --</option>
                        @foreach ($bidangOptions as $id => $nama)
                            <option value="{{ $id }}" @selected((string) $old('bidang_wilayah_kerja_id') === (string) $id)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}" for="jenis_pengawasan_id">Jenis Pengawasan/Objek Pemeriksaan <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="jenis_pengawasan_id" name="jenis_pengawasan_id" required>
                        <option value="">-- Pilih --</option>
                        @foreach ($jenisPengawasanOptions as $id => $nama)
                            <option value="{{ $id }}" @selected((string) $old('jenis_pengawasan_id') === (string) $id)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}" for="jumlah_laporan">Jumlah Laporan <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="jumlah_laporan" name="jumlah_laporan" type="number" min="0" required value="{{ $old('jumlah_laporan', 1) }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="opd_id">Nama Objek Pemeriksaan <span class="text-red-500">*</span></label>
                    <select class="{{ $input }}" id="opd_id" name="opd_id" required data-searchable>
                        <option value="">-- Pilih --</option>
                        @foreach ($opdOptions as $id => $nama)
                            <option value="{{ $id }}" @selected((string) $old('opd_id') === (string) $id)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @php
                if ($isEdit) {
                    $temuanTersimpan = $lhp->temuans->keyBy('id');
                    $semuaRekomendasi = $lhp->temuans->flatMap->rekomendasis;
                    $dokumenRekomendasi = $semuaRekomendasi->mapWithKeys(fn ($baris) => [(int) $baris->id => $baris->berkasDokumen]);
                    $tlhpRekomendasi = $semuaRekomendasi->mapWithKeys(fn ($baris) => [(int) $baris->id => $baris->berkasTlhp]);
                    $semuaPenanggungJawab = $semuaRekomendasi->flatMap->penanggungJawabs;
                    $dokumenPenanggungJawab = $semuaPenanggungJawab->mapWithKeys(fn ($baris) => [(int) $baris->id => $baris->berkasDokumenTanpaSetoran]);
                    $dokumenSetoran = $semuaPenanggungJawab->flatMap->setorans->mapWithKeys(fn ($baris) => [(int) $baris->id => $baris->berkasDokumen]);
                    $isianTersimpan = $lhp->temuans->map(fn ($temuan) => [
                        'id' => $temuan->id,
                        'rekomendasi' => $temuan->rekomendasis
                            ->map(fn ($baris) => [
                                ...$baris->only(['id', 'uraian_rekomendasi', 'jenis_rekomendasi', 'dokumen_bahan_tl', 'rekomendasi_id', 'jenis_status_id', 'jenis_kerugian_id']),
                                'penanggung_jawab' => $baris->penanggungJawabs
                                    ->map(fn ($pj) => [
                                        'id' => $pj->id,
                                        'nama' => $pj->nama,
                                        ...collect(\App\Models\LhpInspektoratPenanggungJawab::LABEL_NILAI)->map(fn ($label, $kolom) => \App\Services\Rupiah::format($pj->{$kolom}))->all(),
                                        'setoran' => $pj->setorans
                                            ->map(fn ($setoran) => ['id' => $setoran->id, 'nilai_selesai' => \App\Services\Rupiah::format($setoran->nilai_selesai)])
                                            ->values()->all()
                                            ?: [['nilai_selesai' => \App\Services\Rupiah::format($pj->nilai_selesai)]],
                                    ])
                                    ->values()->all(),
                            ])
                            ->values()->all() ?: [[]],
                    ])->values()->all();
                    $daftarTemuan = old('temuan', $isianTersimpan);
                } else {
                    $temuanTersimpan = collect();
                    $dokumenRekomendasi = collect();
                    $tlhpRekomendasi = collect();
                    $dokumenPenanggungJawab = collect();
                    $dokumenSetoran = collect();
                    $daftarTemuan = old('temuan', []);
                }
                $daftarTemuan = $daftarTemuan === [] ? [['rekomendasi' => [[]]]] : $daftarTemuan;
            @endphp

            @if ($isEdit)
                <input type="hidden" name="_kelola_temuan" value="1">
                <input type="hidden" name="_versi" value="{{ old('_versi', $versi) }}">
                @if ($lhp->berkasTlhp->isNotEmpty())
                    <div class="space-y-2 rounded-lg border border-emerald-200 p-4">
                        <h3 class="font-semibold text-slate-800">File Upload LHP tersimpan ({{ $lhp->berkasTlhp->count() }})</h3>
                        @include('lhp_inspektorat.partials.daftar-tlhp', ['daftarBerkas' => $lhp->berkasTlhp, 'pilihHapus' => true])
                        <p class="text-xs text-slate-500">Centang <span class="font-semibold">Hapus</span> pada file yang ingin dibuang; file terhapus saat Simpan. Tambah file baru di bawah.</p>
                    </div>
                @endif
            @endif
            @include('lhp_inspektorat.partials.upload-tlhp')

            <div data-repeater data-repeater-placeholder="__TEMUAN__" class="space-y-3">
                <div data-repeater-rows data-next-index="{{ max(array_map('intval', array_keys($daftarTemuan))) + 1 }}" class="space-y-4">
                    @foreach ($daftarTemuan as $t => $isian)
                        @include('lhp_inspektorat.partials.blok-temuan-baru', [
                            't' => $t,
                            'isian' => $isian,
                            'nomor' => $loop->iteration,
                            'bisaDihapus' => $isEdit ? $loop->count > 1 : ! $loop->first,
                            'temuanModel' => $temuanTersimpan->get((int) ($isian['id'] ?? 0)),
                        ])
                    @endforeach
                </div>
                <template data-repeater-template>
                    @include('lhp_inspektorat.partials.blok-temuan-baru', ['t' => '__TEMUAN__', 'isian' => [], 'nomor' => null, 'bisaDihapus' => true, 'temuanModel' => null])
                </template>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" data-repeater-add data-tambah-temuan-baru
                        class="rounded-lg border border-sky-500 bg-sky-50 px-4 py-2 text-sm font-semibold text-sky-700 hover:bg-sky-100">+ Temuan</button>
                    <span class="text-xs text-slate-500">Klik untuk menambah temuan lain pada LHP ini. Data LHP di atas tidak perlu diisi ulang.</span>
                </div>
                @include('lhp_inspektorat.partials.akumulasi-temuan')
                @if (old('temuan'))
                    <p class="text-xs text-amber-600">File dokumen yang sudah dipilih perlu dipilih ulang setelah ada isian yang salah.</p>
                @endif
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="{{ $label }}" for="nomor_st">Nomor ST <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="nomor_st" name="nomor_st" type="text" required placeholder="Masukkan Nomor ST" value="{{ $old('nomor_st') }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="tanggal_st">Tanggal ST <span class="text-red-500">*</span></label>
                    <input class="{{ $input }}" id="tanggal_st" name="tanggal_st" type="date" required value="{{ old('tanggal_st', $lhp?->tanggal_st?->format('Y-m-d')) }}">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit"
                    class="rounded-lg bg-sky-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-sky-700">Simpan</button>
            </div>
        </form>
    </div>
@endsection
