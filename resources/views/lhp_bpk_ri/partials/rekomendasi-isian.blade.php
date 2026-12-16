{{-- Isian satu rekomendasi BPK. $nilai: array nilai isian (old() atau data tersimpan). --}}
@php($label = 'mb-1 block text-xs font-semibold text-slate-600')
<div class="grid gap-3 md:grid-cols-4">
    <div class="md:col-span-2">
        <label class="{{ $label }}">Uraian Rekomendasi <span class="text-red-500">*</span></label>
        <textarea name="uraian_rekomendasi" rows="2" required class="{{ $input }}" placeholder="Masukkan Uraian Rekomendasi" @disabled(! $bisaKelola)>{{ $nilai['uraian_rekomendasi'] ?? '' }}</textarea>
    </div>
    <div>
        <label class="{{ $label }}">Nilai Rekomendasi (Rp) <span class="text-red-500">*</span></label>
        <input name="nilai_rekomendasi" type="text" inputmode="numeric" autocomplete="off" data-rupiah required class="{{ $input }}"
            value="{{ $nilai['nilai_rekomendasi'] ?? '0' }}" @disabled(! $bisaKelola)>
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
        <textarea name="tindak_lanjut" rows="2" class="{{ $input }}" placeholder="Tindak lanjut yang sudah dilakukan entitas" @disabled(! $bisaKelola)>{{ $nilai['tindak_lanjut'] ?? '' }}</textarea>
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
