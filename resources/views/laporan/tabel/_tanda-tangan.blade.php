{{--
    Blok tanda tangan di bawah laporan (halaman web). Versi Excel ditulis oleh LaporanExport.
    $tandaTangan: ['tempat_tanggal' => string, 'kiri' => ?Penandatangan, 'kanan' => ?Penandatangan]
--}}
@if ($tandaTangan['kiri'] || $tandaTangan['kanan'])
    <div class="mt-8 grid grid-cols-2 gap-8 text-sm text-slate-800">
        @foreach (['kiri', 'kanan'] as $posisi)
            @php
                $pejabat = $tandaTangan[$posisi];
            @endphp
            <div class="text-center">
                <p class="min-h-5">{{ $posisi === 'kanan' ? $tandaTangan['tempat_tanggal'] : '' }}</p>
                @if ($pejabat)
                    <p class="min-h-5">{{ $pejabat->keterangan_atas }}</p>
                    <p>{{ $pejabat->jabatan }}</p>
                    <p class="mt-16 font-bold underline">{{ $pejabat->nama }}</p>
                    @if ($pejabat->nip)
                        <p>NIP {{ $pejabat->nip }}</p>
                    @endif
                @endif
            </div>
        @endforeach
    </div>
@endif
