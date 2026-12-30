{{--
    Satu baris Matriks Pemantauan Tindak Lanjut (satu rekomendasi), ditambah kolom aplikasi rincian paket
    pekerjaan (nama paket, penyedia, nilai).
    Pada baris pertama sebuah temuan ($pertama), sel temuan (kolom 1-4) ikut dirender dengan rowspan.
    $t: kunci temuan, $r: kunci rekomendasi, $row: isian rekomendasi, $temuan: isian temuan,
    $pertama: baris pertama temuan, $jumlahBaris: rowspan sel temuan.
--}}
@php
    $nama = fn (string $kolom): string => "temuan[{$t}][rekomendasi][{$r}][{$kolom}]";
    $td = 'border border-slate-300 p-0 align-top';
    $sel = 'block w-full border-0 bg-transparent px-1.5 py-1 text-xs leading-snug focus:bg-sky-50 focus:outline-none focus:ring-1 focus:ring-inset focus:ring-sky-400';
    $angka = $sel.' text-right';
    $jml = 'border border-slate-300 px-1 py-1 text-center align-top text-xs text-slate-600';
    $inputJml = 'block w-full border-0 bg-transparent px-0.5 py-1 text-center text-xs focus:bg-sky-50 focus:outline-none focus:ring-1 focus:ring-inset focus:ring-sky-400';
    // Nama paket lama (satu per temuan) menjadi paket pertama pada rekomendasi pertama.
    $daftarPaket = array_values($row['paket'] ?? []) ?: [['nama_paket' => $pertama ? ($temuan['paket_pekerjaan'] ?? '') : '']];
@endphp
<tr data-matriks-rekomendasi @if ($pertama) data-matriks-baris-pertama @endif>
    @if ($pertama)
        <td data-sel-temuan rowspan="{{ $jumlahBaris }}" class="{{ $jml }} font-semibold text-slate-700">
            <span data-matriks-nomor></span>
            @if (! empty($temuan['id']))
                <input type="hidden" name="temuan[{{ $t }}][id]" value="{{ $temuan['id'] }}">
            @endif
        </td>
        <td data-sel-temuan rowspan="{{ $jumlahBaris }}" class="{{ $td }}">
            <textarea name="temuan[{{ $t }}][judul_temuan]" rows="4" required maxlength="255" class="{{ $sel }} font-semibold" placeholder="Judul temuan">{{ $temuan['judul_temuan'] ?? '' }}</textarea>
            <div data-pilih-lhp-wadah class="border-t border-slate-200 px-1.5 py-1">
                <select name="temuan[{{ $t }}][lhp]" required data-pilih-lhp data-terpilih="{{ $temuan['lhp'] ?? '' }}"
                    class="w-full rounded border border-slate-300 bg-white px-1 py-0.5 text-[11px]" title="LHP untuk temuan ini">
                    @foreach ($pilihanLhp as $kunci => $labelLhp)
                        <option value="{{ $kunci }}" @selected((string) ($temuan['lhp'] ?? '') === (string) $kunci)>{{ $labelLhp }}</option>
                    @endforeach
                </select>
            </div>
        </td>
        <td data-sel-temuan rowspan="{{ $jumlahBaris }}" class="{{ $td }}">
            <input name="temuan[{{ $t }}][jumlah_temuan]" type="number" min="0" step="1" data-matriks-jml="temuan"
                class="{{ $inputJml }}" value="{{ $temuan['jumlah_temuan'] ?? 1 }}">
        </td>
        <td data-sel-temuan rowspan="{{ $jumlahBaris }}" class="{{ $td }}">
            <input name="temuan[{{ $t }}][nilai_temuan]" type="text" inputmode="decimal" autocomplete="off" required data-matriks-nilai="temuan"
                class="{{ $angka }}" value="{{ $temuan['nilai_temuan'] ?? '0' }}">
        </td>
    @endif
    <td class="{{ $td }}">
        @if (! empty($row['id']))
            <input type="hidden" name="{{ $nama('id') }}" value="{{ $row['id'] }}" data-matriks-tersimpan>
        @endif
        <textarea name="{{ $nama('uraian_rekomendasi') }}" rows="4" required class="{{ $sel }}" placeholder="Uraian rekomendasi">{{ $row['uraian_rekomendasi'] ?? '' }}</textarea>
    </td>
    <td class="{{ $td }}">
        <div data-matriks-daftar-paket data-nama="{{ $nama('paket') }}" data-next-p="{{ count($daftarPaket) }}" class="min-w-[38rem] space-y-1 p-1">
            <input type="hidden" name="{{ $nama('paket_dikirim') }}" value="1">
            @foreach ($daftarPaket as $paket)
                @include('lhp_bpk_ri.partials.matriks-paket-baris', ['nama' => $nama('paket'), 'p' => $loop->index, 'paket' => $paket])
            @endforeach
            <p data-matriks-info-paket role="status" class="hidden rounded border border-amber-300 bg-amber-50 px-1.5 py-1 text-[11px] leading-snug text-amber-800"></p>
            <button type="button" data-matriks-tambah-paket title="Tambah paket pekerjaan pada rekomendasi ini"
                class="rounded border border-green-500 px-1.5 py-0.5 text-[11px] font-semibold text-green-600 hover:bg-green-50">+&nbsp;Paket</button>
        </div>
    </td>
    <td class="{{ $td }}">
        <input name="{{ $nama('jumlah_rekomendasi') }}" type="number" min="0" step="1" data-matriks-jml="rekomendasi"
            class="{{ $inputJml }}" value="{{ $row['jumlah_rekomendasi'] ?? 1 }}">
    </td>
    <td class="{{ $td }}">
        <input name="{{ $nama('nilai_rekomendasi') }}" type="text" inputmode="decimal" autocomplete="off" required data-matriks-nilai="rekomendasi"
            class="{{ $angka }} read-only:bg-slate-100 read-only:text-slate-600" value="{{ $row['nilai_rekomendasi'] ?? '0' }}">
    </td>
    <td class="{{ $td }}">
        <select name="{{ $nama('opd_id') }}" data-matriks-opd title="OPD yang bertanggung jawab menindaklanjuti rekomendasi ini"
            class="block w-full border-0 bg-transparent px-1 py-1 text-xs focus:bg-sky-50 focus:outline-none focus:ring-1 focus:ring-inset focus:ring-sky-400">
            <option value="">-- Pilih OPD --</option>
            @foreach ($opdOptions as $idOpd => $namaOpd)
                <option value="{{ $idOpd }}" @selected((string) ($row['opd_id'] ?? '') === (string) $idOpd)>{{ $namaOpd }}</option>
            @endforeach
        </select>
    </td>
    <td class="{{ $td }}">
        @include('lhp_bpk_ri.partials.tindak-lanjut', ['nama' => $nama('riwayat_tl'), 'penanda' => $nama('riwayat_tl_dikirim'), 'daftar' => $row['riwayat_tl'] ?? [], 'bisaKelola' => true])
    </td>
    @foreach (\App\Models\LhpBpkRiTemuanRekomendasi::KOLOM_NILAI_STATUS as $status => $kolom)
        <td class="{{ $td }}">
            <input name="{{ $nama(\App\Models\LhpBpkRiTemuanRekomendasi::KOLOM_JML_STATUS[$status]) }}" type="number" min="0" step="1"
                data-matriks-jml="{{ $status }}" title="Jml {{ \App\Models\LhpBpkRiTemuanRekomendasi::STATUS[$status] }}"
                class="{{ $inputJml }}" value="{{ $row[\App\Models\LhpBpkRiTemuanRekomendasi::KOLOM_JML_STATUS[$status]] ?? 0 }}">
        </td>
        <td class="{{ $td }}">
            <input name="{{ $nama($kolom) }}" type="text" inputmode="decimal" autocomplete="off" data-matriks-nilai="{{ $status }}"
                class="{{ $angka }} read-only:bg-slate-100 read-only:text-slate-600" value="{{ $row[$kolom] ?? '0' }}">
        </td>
    @endforeach
    <td class="{{ $td }}">
        <textarea name="{{ $nama('kesimpulan') }}" rows="4" class="{{ $sel }}" placeholder="Kesimpulan">{{ $row['kesimpulan'] ?? '' }}</textarea>
        {{-- Diisi matriks-bpk.js bila Jml/Nilai per status tidak cocok dengan rekomendasinya. --}}
        <p data-matriks-peringatan role="status" class="hidden whitespace-pre-line border-t border-amber-300 bg-amber-50 px-1.5 py-1 text-[11px] leading-snug text-amber-800"></p>
    </td>
    <td class="{{ $td }}">
        <input name="{{ $nama('nilai_penyetoran') }}" type="text" inputmode="decimal" autocomplete="off" data-matriks-nilai="penyetoran"
            class="{{ $angka }} read-only:bg-slate-100 read-only:text-slate-600" value="{{ $row['nilai_penyetoran'] ?? '0' }}">
        <label class="mt-1 block px-1 text-[10px] text-slate-500">Tgl Setor
            <input name="{{ $nama('tanggal_setor') }}" type="date" min="2000-01-01" max="2099-12-31" value="{{ $row['tanggal_setor'] ?? '' }}"
                class="read-only:bg-slate-100 mt-0.5 w-full rounded border border-slate-200 px-1 py-0.5 text-[11px] text-slate-700 focus:border-sky-400 focus:outline-none">
        </label>
    </td>
    <td class="{{ $td }}">
        @include('lhp_bpk_ri.partials.matriks-berkas', ['t' => $t, 'r' => $r])
    </td>
    <td class="border border-slate-300 bg-slate-50 px-1 py-1 align-top">
        <div class="flex flex-col items-center gap-1">
            @if ($pertama)
                <button type="button" data-matriks-tambah-rekomendasi title="Tambah rekomendasi pada temuan ini"
                    class="rounded border border-green-500 px-1.5 py-0.5 text-[11px] font-semibold text-green-600 hover:bg-green-50">+&nbsp;Rek</button>
                <button type="button" data-matriks-hapus-temuan title="Hapus temuan beserta semua rekomendasinya"
                    class="rounded border border-red-500 px-1.5 py-0.5 text-[11px] font-semibold text-red-500 hover:bg-red-50">Hapus</button>
            @else
                <button type="button" data-matriks-hapus-rekomendasi title="Hapus rekomendasi ini"
                    class="rounded border border-red-500 p-1 text-red-500 hover:bg-red-50">
                    <svg class="size-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            @endif
        </div>
    </td>
</tr>
