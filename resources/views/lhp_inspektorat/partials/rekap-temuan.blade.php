{{--
    Rekap satu temuan: jumlah rekomendasi per status (otomatis) dan nominal tindak lanjut (diisi).
    $temuan: LhpInspektoratTemuan yang diubah, atau null untuk temuan baru
    $namaAwal: awalan nama input (mis. "temuan[0]"); kosong = nama biasa
    $kunci: akhiran id elemen agar unik
    $pakaiOld: isi ulang nominal dari old() setelah validasi gagal (default true)
    $dinamis: jumlah dihitung JS dari Kategori rekomendasi di dalam [data-rekap-scope] terdekat
--}}
@php
    $namaAwal ??= '';
    $kunci ??= 'baru';
    $pakaiOld ??= true;
    $dinamis ??= false;
    $akhiran = $kunci === '' ? '' : '_'.$kunci;
    $namaKolom = fn (string $kolom) => $namaAwal === '' ? $kolom : "{$namaAwal}[{$kolom}]";
    $kunciOld = fn (string $kolom) => $namaAwal === '' ? $kolom : str_replace(['[', ']'], ['.', ''], $namaAwal).'.'.$kolom;
    $nilaiRupiah = function (string $kolom) use ($pakaiOld, $kunciOld, $temuan) {
        if ($pakaiOld && old($kunciOld($kolom)) !== null) {
            return old($kunciOld($kolom));
        }

        return number_format((float) ($temuan?->{$kolom} ?? 0), 0, ',', '.');
    };
    $kelasInput = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
    $kelasLabel = 'mb-1 block text-xs font-medium text-slate-700';
    // Temuan ber-penanggung jawab: nominal tindak lanjut = total kolom penanggung jawab (di form dinamis diatur JS).
    $kolomDariPenanggungJawab = \App\Models\LhpInspektoratPenanggungJawab::KOLOM_REKAP_TEMUAN;
    $nominalDariPenanggungJawab = ! $dinamis && (bool) $temuan?->penanggungJawabs->isNotEmpty();
@endphp
<div class="space-y-3 rounded-lg border border-slate-200 bg-white p-3" @if ($dinamis) data-rekap-temuan @endif>
    <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach (\App\Models\LhpInspektoratTemuan::LABEL_JUMLAH as $kolom => [$judulKolom, $kode])
            <div class="flex flex-col justify-end">
                <label class="{{ $kelasLabel }}" for="{{ $kolom }}{{ $akhiran }}">{{ $judulKolom }}</label>
                <input class="{{ $kelasInput }} bg-slate-50" id="{{ $kolom }}{{ $akhiran }}" type="number" readonly tabindex="-1"
                    data-rekap-jumlah="{{ $kolom }}" value="{{ (int) ($temuan?->{$kolom} ?? 0) }}">
            </div>
        @endforeach
    </div>
    <p class="text-xs text-slate-500">
        Jumlah di atas dihitung otomatis dari Kategori rekomendasi temuan ini. Sisa = Dalam Proses + Belum Ditindaklanjuti.
    </p>
    <div class="grid gap-3 md:grid-cols-3">
        @foreach (\App\Models\LhpInspektorat::LABEL_NILAI_TINDAK_LANJUT as $kolom => $judulKolom)
            <div>
                <label class="{{ $kelasLabel }}" for="{{ $kolom }}{{ $akhiran }}">{{ $judulKolom }}</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-500">Rp</span>
                    <input class="{{ $kelasInput }} pl-10 @if ($nominalDariPenanggungJawab) bg-slate-50 @endif" id="{{ $kolom }}{{ $akhiran }}" name="{{ $namaKolom($kolom) }}" type="text"
                        inputmode="numeric" autocomplete="off" data-rupiah placeholder="0" value="{{ $nilaiRupiah($kolom) }}"
                        data-rekap-dari-pj="{{ $kolomDariPenanggungJawab[$kolom] }}" @if ($nominalDariPenanggungJawab) readonly tabindex="-1" @endif>
                </div>
            </div>
        @endforeach
    </div>
    @if ($nominalDariPenanggungJawab || $namaAwal !== '')
        <p class="text-xs text-slate-500">
            Bila daftar <span class="font-semibold">Penanggung Jawab</span> diisi, nominal di atas terisi otomatis dari total penanggung jawab:
            Selesai = total Nilai Temuan, Dalam Proses = total Nilai Selesai/Setoran, Belum Ditindaklanjuti = total Nilai Belum.
        </p>
    @endif
</div>
