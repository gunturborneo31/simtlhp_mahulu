{{-- 1.5 Data Rekapitulasi 2 (manual p31): seluruh tahun, per Jenis Pengawasan lalu per Tahun. --}}
<table class="w-full border-collapse text-xs">
    <thead>
        @include('laporan.tabel._judul', ['kolom' => 15])
        @include('laporan.tabel._kepala-status', ['kolomAwal' => ['No.', 'Jenis Pengawasan / Objek Pemeriksaan', 'Tahun']])
    </thead>
    <tbody>
        @forelse ($data['grup'] as $grup)
            @foreach ($grup['tahun'] as $tahun => $ringkas)
                <tr>
                    @if ($loop->first)
                        <td class="{{ $sel }}" rowspan="{{ $grup['tahun']->count() }}" style="{{ $tengah }}">{{ $loop->parent->iteration }}</td>
                        <td class="{{ $sel }}" rowspan="{{ $grup['tahun']->count() }}">{{ $grup['jenis']->name }}</td>
                    @endif
                    <td class="{{ $sel }}" style="{{ $tengah }}">{{ $tahun }}</td>
                    @include('laporan.tabel._sel-status', ['ringkas' => $ringkas, 'gaya' => ''])
                </tr>
            @endforeach
        @empty
            <tr><td class="{{ $sel }}" colspan="15" style="{{ $tengah }}">--- Belum Ada Data ----</td></tr>
        @endforelse
        <tr>
            <td class="{{ $sel }}" colspan="3" style="{{ $gayaJumlah }};text-align:center">TOTAL</td>
            @include('laporan.tabel._sel-status', ['ringkas' => $data['total'], 'gaya' => $gayaJumlah])
        </tr>
        @include('laporan.tabel._persentase', ['persentase' => $data['persentase'], 'kolomLabel' => 7])
    </tbody>
</table>
