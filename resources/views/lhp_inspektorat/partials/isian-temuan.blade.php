{{--
    Isian satu temuan (Judul, Kode, Nilai, Uraian Ringkas Penyebab).
    $temuan: LhpInspektoratTemuan yang diubah, atau null untuk temuan baru
    $kunci: akhiran id elemen agar unik bila ada beberapa form di satu halaman (default "baru", kosong = tanpa akhiran)
    $pakaiOld: isi ulang dari old() setelah validasi gagal (default true)
    $namaAwal: awalan nama input untuk banyak temuan sekaligus (mis. "temuan[0]"); kosong = nama biasa
--}}
@php
    $kunci ??= 'baru';
    $pakaiOld ??= true;
    $akhiran = $kunci === '' ? '' : '_'.$kunci;
    $namaAwal ??= '';
    $nama = fn (string $kolom) => $namaAwal === '' ? $kolom : "{$namaAwal}[{$kolom}]";
    $kunciOld = fn (string $kolom) => $namaAwal === '' ? $kolom : str_replace(['[', ']'], ['.', ''], $namaAwal).'.'.$kolom;
    $kelasInput = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';
    $kelasLabel = 'mb-1 block text-sm font-medium text-slate-700';
    $nilaiAwal = fn (string $kolom, $bawaan = null) => $pakaiOld ? old($kunciOld($kolom), $temuan?->{$kolom} ?? $bawaan) : ($temuan?->{$kolom} ?? $bawaan);
    $nilaiTemuan = $pakaiOld && old($kunciOld('nilai_temuan')) !== null
        ? old($kunciOld('nilai_temuan'))
        : number_format((float) ($temuan?->nilai_temuan ?? 0), 0, ',', '.');
@endphp
<div class="grid gap-4 md:grid-cols-[1fr_150px_180px_1fr]">
    <div>
        <label class="{{ $kelasLabel }}" for="judul_temuan{{ $akhiran }}">Judul Temuan <span class="text-red-500">*</span></label>
        <input class="{{ $kelasInput }}" id="judul_temuan{{ $akhiran }}" name="{{ $nama('judul_temuan') }}" type="text" required maxlength="255" placeholder="Masukkan Judul Temuan" value="{{ $nilaiAwal('judul_temuan') }}">
    </div>
    <div>
        <label class="{{ $kelasLabel }}" for="temuan_id{{ $akhiran }}">Kode Temuan <span class="text-red-500">*</span></label>
        <select class="{{ $kelasInput }}" id="temuan_id{{ $akhiran }}" name="{{ $nama('temuan_id') }}" required data-searchable>
            <option value="">-- Pilih --</option>
            @foreach ($temuanOptions as $id => $kode)
                <option value="{{ $id }}" @selected((string) $nilaiAwal('temuan_id') === (string) $id)>{{ $kode }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="{{ $kelasLabel }}" for="nilai_temuan{{ $akhiran }}">Nilai Temuan <span class="text-red-500">*</span></label>
        <input class="{{ $kelasInput }}" id="nilai_temuan{{ $akhiran }}" name="{{ $nama('nilai_temuan') }}" type="text" inputmode="numeric" autocomplete="off" data-rupiah required value="{{ $nilaiTemuan }}">
    </div>
    <div>
        <label class="{{ $kelasLabel }}" for="uraian_ringkas_penyebab{{ $akhiran }}">Uraian Ringkas Penyebab <span class="text-red-500">*</span></label>
        <textarea class="{{ $kelasInput }}" id="uraian_ringkas_penyebab{{ $akhiran }}" name="{{ $nama('uraian_ringkas_penyebab') }}" rows="2" required placeholder="Masukkan Uraian Ringkas Penyebab">{{ $nilaiAwal('uraian_ringkas_penyebab') }}</textarea>
    </div>
</div>
