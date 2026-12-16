{{--
    Berkas tindak lanjut satu rekomendasi BPK (kolom 19 Matriks Pemantauan): daftar berkas tersimpan
    dengan keterangan & tautan unduh, centang "Hapus", dan baris unggahan berkas baru.
    $berkas: koleksi Document (boleh kosong), $idAwal: awalan id unik, $pakaiOld: isi ulang keterangan dari old()
--}}
<div class="mt-3">
    <p class="mb-1 text-xs font-semibold text-slate-600">Berkas Tindak Lanjut</p>
    @if ($berkas->isNotEmpty())
        <ul class="mb-3 divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white text-sm">
            @foreach ($berkas as $dokumen)
                <li class="flex flex-wrap items-start justify-between gap-2 px-3 py-2">
                    <div class="min-w-0">
                        <a href="{{ route('lhp-bpk-ri.berkas.unduh', $dokumen->id) }}" class="break-all font-semibold text-sky-700 hover:underline">{{ $dokumen->file_name }}</a>
                        <span class="text-xs text-slate-400">({{ $dokumen->ukuranTeks() }})</span>
                        <p class="text-xs text-slate-600">{{ $dokumen->keterangan ?: 'Tanpa keterangan' }}</p>
                    </div>
                    @if ($bisaKelola)
                        <label class="flex items-center gap-1 text-xs text-red-600">
                            <input type="checkbox" name="hapus_berkas[]" value="{{ $dokumen->id }}" class="rounded border-slate-300"> Hapus
                        </label>
                    @endif
                </li>
            @endforeach
        </ul>
    @elseif (! $bisaKelola)
        <p class="text-sm text-slate-400">Belum ada berkas.</p>
    @endif
    @if ($bisaKelola)
        @include('lhp_inspektorat.partials.upload-tlhp', [
            'namaAwal' => 'berkas', 'idAwal' => $idAwal, 'pakaiOld' => $pakaiOld,
            'judul' => 'Tambah Berkas Tindak Lanjut', 'labelFile' => 'File',
            'batasKb' => \App\Models\LhpBpkRiTemuanRekomendasi::batasBerkasKb(), 'batasTeks' => \App\Models\LhpBpkRiTemuanRekomendasi::batasBerkasTeks(),
        ])
    @endif
</div>
