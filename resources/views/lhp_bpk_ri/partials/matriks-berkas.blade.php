{{--
    Kolom 19 Matriks Pemantauan: unggah beberapa berkas tindak lanjut untuk satu rekomendasi.
    Setiap baris memuat satu/lebih file dan satu keterangan; tombol + menambah baris dengan keterangan lain.
    Nama input "berkas_matriks[T][R][B][berkas][]" sengaja di luar "temuan[...]" agar tidak ikut dikemas ke JSON.
    $t, $r: kunci temuan & rekomendasi (atau "__T__"/"__R__" untuk template JS)
    $row['id'] & $berkasTersimpan (form Edit): berkas lama rekomendasi ini, bisa diunduh atau dicentang Hapus.
--}}
@use('App\Models\LhpInspektoratRekomendasi')
@php
    $namaBerkas = fn (string $b): string => "berkas_matriks[{$t}][{$r}][{$b}]";
    $terima = collect(LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN)->map(fn ($e) => '.'.$e)->implode(',');
    $tombol = 'rounded border p-0.5';
@endphp
<div data-repeater data-repeater-placeholder="__B__" data-matriks-berkas>
    @php($tersimpan = ! empty($row['id']) ? ($berkasTersimpan[$row['id']] ?? collect()) : collect())
    @if ($tersimpan->isNotEmpty())
        {{-- Berkas yang sudah tersimpan (form Edit): unduh, atau centang Hapus lalu Simpan. --}}
        <ul class="divide-y divide-slate-200 border-b border-slate-200 bg-slate-50">
            @foreach ($tersimpan as $dokumen)
                <li class="px-1.5 py-1 text-[11px] leading-snug">
                    <div class="flex items-start justify-between gap-1">
                        <a href="{{ route('lhp-bpk-ri.berkas.unduh', $dokumen->id) }}" class="break-all font-semibold text-sky-700 hover:underline">{{ $dokumen->file_name }}</a>
                        <label class="flex shrink-0 items-center gap-0.5 text-red-600" title="Hapus berkas ini saat Simpan">
                            <input type="checkbox" name="hapus_berkas_matriks[]" value="{{ $dokumen->id }}" class="size-3 rounded border-slate-300"> Hapus
                        </label>
                    </div>
                    <p class="text-slate-500">{{ $dokumen->keterangan ?: 'Tanpa keterangan' }}</p>
                    @php($paketTersimpan = collect($row['paket'] ?? [])->filter(fn ($paket) => ! empty($paket['id'])))
                    @if ($paketTersimpan->isNotEmpty())
                        <label class="mt-0.5 flex items-center gap-1 text-slate-500">Bukti untuk
                            <select name="paket_berkas[{{ $dokumen->id }}]" class="min-w-0 flex-1 rounded border border-slate-200 bg-white px-1 py-0.5 text-[11px]">
                                <option value="">Semua paket</option>
                                @foreach ($paketTersimpan as $paket)
                                    <option value="{{ $paket['id'] }}" @selected((int) $dokumen->lhp_bpk_ri_rekomendasi_paket_id === (int) $paket['id'])>{{ $paket['nama_paket'] ?? '' }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    <div data-repeater-rows data-next-index="1" class="space-y-1">
        @foreach ([0] as $b)
            @include('lhp_bpk_ri.partials.matriks-berkas-baris', ['b' => $b, 'pertama' => true])
        @endforeach
    </div>
    <template data-repeater-template>
        @include('lhp_bpk_ri.partials.matriks-berkas-baris', ['b' => '__B__', 'pertama' => false])
    </template>
    <p class="px-1.5 pb-1 text-[10px] leading-tight text-slate-400">PDF, JPG, PNG, Word, Excel · maks {{ \App\Models\LhpBpkRiTemuanRekomendasi::batasBerkasTeks() }}/file</p>
</div>
