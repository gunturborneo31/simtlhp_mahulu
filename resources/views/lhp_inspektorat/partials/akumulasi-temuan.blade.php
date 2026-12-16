{{--
    Akumulasi seluruh temuan yang sedang diisi di form Tambah LHP.
    Angka dihitung JS (hitungAkumulasiTemuan) dari setiap [data-blok-temuan] di form yang sama.
--}}
@php
    $kartu = [
        'jumlah_temuan' => ['Jumlah Temuan', false],
        'nilai_temuan' => ['Total Nilai Temuan', true],
        ...collect(\App\Models\LhpInspektoratTemuan::LABEL_JUMLAH)->map(fn (array $label) => [$label[0], false])->all(),
        ...collect(\App\Models\LhpInspektorat::LABEL_NILAI_TINDAK_LANJUT)->map(fn (string $label) => [$label, true])->all(),
    ];
@endphp
<div data-akumulasi-temuan class="rounded-xl border border-sky-200 bg-sky-50/60 p-4">
    <h3 class="text-sm font-semibold text-slate-800">Akumulasi Temuan</h3>
    <p class="mt-0.5 text-xs text-slate-500">Jumlah dari semua temuan di atas. Terhitung otomatis dan menjadi Total Rekap LHP setelah disimpan.</p>
    <dl class="mt-3 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($kartu as $kolom => [$judul, $rupiah])
            <div class="flex justify-between gap-3 border-b border-sky-100 py-1">
                <dt class="text-slate-600">{{ $judul }}</dt>
                <dd class="font-semibold text-slate-800">{{ $rupiah ? 'Rp ' : '' }}<span data-akumulasi="{{ $kolom }}" @if ($rupiah) data-akumulasi-rupiah @endif>0</span></dd>
            </div>
        @endforeach
    </dl>
</div>
