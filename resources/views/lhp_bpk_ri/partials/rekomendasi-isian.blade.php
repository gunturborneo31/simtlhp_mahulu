{{-- Isian satu rekomendasi BPK. $nilai: array nilai isian (old() atau data tersimpan). --}}
@php($label = 'mb-1 block text-xs font-semibold text-slate-600')
{{-- Kolom yang dirinci per paket ($turunanPaket) hanya bisa diubah lewat paketnya di Edit LHP. --}}
@php($dariPaket = fn (string $kolom): bool => in_array($kolom, $turunanPaket ?? [], true))
<div class="grid gap-3 md:grid-cols-4">
    <div class="md:col-span-2">
        <label class="{{ $label }}">Uraian Rekomendasi <span class="text-red-500">*</span></label>
        <textarea name="uraian_rekomendasi" rows="2" required class="{{ $input }}" placeholder="Masukkan Uraian Rekomendasi" @disabled(! $bisaKelola)>{{ $nilai['uraian_rekomendasi'] ?? '' }}</textarea>
    </div>
    <div>
        <label class="{{ $label }}">Nilai Rekomendasi (Rp) <span class="text-red-500">*</span></label>
        <input name="nilai_rekomendasi" type="text" inputmode="decimal" autocomplete="off" required class="{{ $input }}"
            value="{{ $nilai['nilai_rekomendasi'] ?? '0' }}" @readonly($dariPaket('nilai_rekomendasi')) @disabled(! $bisaKelola)>
        @if ($dariPaket('nilai_rekomendasi'))
            <p class="mt-1 text-xs text-slate-500">Dihitung dari jumlah nilai paket. Ubah lewat Edit LHP.</p>
        @endif
    </div>
    <div>
        <label class="{{ $label }}">Status Tindak Lanjut <span class="text-red-500">*</span></label>
        <select name="status" required class="{{ $input }}" @disabled(! $bisaKelola)>
            @foreach (\App\Models\LhpBpkRiTemuanRekomendasi::STATUS as $kode => $teks)
                <option value="{{ $kode }}" @selected(($nilai['status'] ?? 'belum_ditindaklanjuti') === $kode)>{{ $teks }}</option>
            @endforeach
        </select>
    </div>
    <div class="md:col-span-2">
        <label class="{{ $label }}">Tindak Lanjut Entitas</label>
        @include('lhp_bpk_ri.partials.tindak-lanjut', ['nama' => 'riwayat_tl', 'penanda' => 'riwayat_tl_dikirim', 'daftar' => $nilai['riwayat_tl'] ?? []])
    </div>
    @foreach (['nilai_sesuai' => 'Nilai Sesuai', 'nilai_belum_sesuai' => 'Nilai Belum Sesuai', 'nilai_belum_ditindaklanjuti' => 'Nilai Belum Ditindaklanjuti', 'nilai_tddas' => 'Nilai Tidak Dapat Ditindaklanjuti'] as $kolom => $teks)
        <div>
            <label class="{{ $label }}">{{ $teks }} (Rp)</label>
            <input name="{{ $kolom }}" type="text" inputmode="decimal" autocomplete="off" class="{{ $input }}" value="{{ $nilai[$kolom] ?? '0' }}" @readonly($dariPaket($kolom)) @disabled(! $bisaKelola)>
            @if ($dariPaket($kolom))
                <p class="mt-1 text-xs text-slate-500">Dihitung dari rincian paket.</p>
            @endif
        </div>
    @endforeach
    <div class="md:col-span-3">
        <label class="{{ $label }}">Kesimpulan</label>
        <textarea name="kesimpulan" rows="2" class="{{ $input }}" placeholder="Kesimpulan hasil pemantauan" @disabled(! $bisaKelola)>{{ $nilai['kesimpulan'] ?? '' }}</textarea>
    </div>
    <div>
        <label class="{{ $label }}">Nilai Penyerahan Aset / Setor Kas (Rp)</label>
        <input name="nilai_penyetoran" type="text" inputmode="decimal" autocomplete="off" class="{{ $input }}" value="{{ $nilai['nilai_penyetoran'] ?? '0' }}" @readonly($dariPaket('nilai_penyetoran')) @disabled(! $bisaKelola)>
    </div>
    <div>
        <label class="{{ $label }}">Tanggal Setor</label>
        <input name="tanggal_setor" type="date" min="2000-01-01" max="2099-12-31" class="{{ $input }}" value="{{ $nilai['tanggal_setor'] ?? '' }}" @readonly($dariPaket('tanggal_setor')) @disabled(! $bisaKelola)>
    </div>
    <div class="md:col-span-2">
        <label class="{{ $label }}">Rencana Aksi</label>
        <textarea name="rencana_aksi" rows="2" class="{{ $input }}" placeholder="Rencana aksi (action plan)" @disabled(! $bisaKelola)>{{ $nilai['rencana_aksi'] ?? '' }}</textarea>
    </div>
    <div>
        <label class="{{ $label }}">Waktu Pelaksanaan</label>
        <input name="waktu_pelaksanaan" type="text" class="{{ $input }}" placeholder="Contoh: Triwulan I 2024" value="{{ $nilai['waktu_pelaksanaan'] ?? '' }}" @disabled(! $bisaKelola)>
    </div>
    <div class="md:col-span-3">
        <label class="{{ $label }}">Keterangan</label>
        <textarea name="keterangan" rows="1" class="{{ $input }}" placeholder="Keterangan" @disabled(! $bisaKelola)>{{ $nilai['keterangan'] ?? '' }}</textarea>
    </div>
</div>
