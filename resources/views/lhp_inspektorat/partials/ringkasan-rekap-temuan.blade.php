{{--
    Ringkasan rekap satu temuan (hanya tampil): jumlah rekomendasi per status dan nominal tindak lanjut.
    $temuan: LhpInspektoratTemuan
--}}
<dl class="grid gap-x-6 gap-y-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs sm:grid-cols-2 lg:grid-cols-3">
    @foreach (\App\Models\LhpInspektoratTemuan::LABEL_JUMLAH as $kolom => [$judulKolom])
        <div class="flex justify-between gap-3 border-b border-slate-200 py-1">
            <dt class="text-slate-600">{{ $judulKolom }}</dt>
            <dd class="font-semibold text-slate-800">{{ $temuan->{$kolom} }}</dd>
        </div>
    @endforeach
    @foreach (\App\Models\LhpInspektorat::LABEL_NILAI_TINDAK_LANJUT as $kolom => $judulKolom)
        <div class="flex justify-between gap-3 border-b border-slate-200 py-1">
            <dt class="text-slate-600">{{ $judulKolom }}</dt>
            <dd class="font-semibold text-slate-800">Rp {{ number_format((float) $temuan->{$kolom}, 0, ',', '.') }}</dd>
        </div>
    @endforeach
</dl>
