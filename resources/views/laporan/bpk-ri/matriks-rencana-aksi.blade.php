{{-- Matriks Rencana Aksi BPK (manual p47): grup per Sub Objek, rekomendasi per temuan (rowspan). --}}
<table class="w-full border-collapse text-xs">
    <thead>
        @include('laporan.tabel._judul', ['kolom' => 6])
        <tr>
            @foreach (['No', 'Temuan Pemeriksaan', 'Rekomendasi', 'Rencana Aksi', 'Waktu Pelaksanaan', 'Keterangan'] as $kepala)
                <th class="{{ $sel }}" style="{{ $untukExcel ? $gayaKepala : 'background-color:#1e3a5f;color:#ffffff;font-weight:bold;text-align:center' }}">{{ $kepala }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($data['grup'] as $namaSubObjek => $temuans)
            <tr><td class="{{ $sel }}" colspan="6" style="{{ $untukExcel ? $gayaGrup : 'background-color:#dbe3ef;font-weight:bold' }}">{{ $namaSubObjek }}</td></tr>
            @foreach ($temuans as $temuan)
                @php($rentang = max(1, $temuan->rekomendasis->count()))
                @foreach ($temuan->rekomendasis->isEmpty() ? [null] : $temuan->rekomendasis as $rekomendasi)
                    <tr>
                        @if ($loop->first)
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $tengah }}">{{ $loop->parent->iteration }}.</td>
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}">{{ $temuan->judul_temuan }}</td>
                        @endif
                        <td class="{{ $sel }}">{{ $rekomendasi?->uraian_rekomendasi ?? '-' }}</td>
                        <td class="{{ $sel }}">{{ $rekomendasi?->rencana_aksi ?? '-' }}</td>
                        <td class="{{ $sel }}">{{ $rekomendasi?->waktu_pelaksanaan ?? '-' }}</td>
                        <td class="{{ $sel }}">{{ $rekomendasi?->keterangan ?? '-' }}</td>
                    </tr>
                @endforeach
            @endforeach
        @empty
            <tr><td class="{{ $sel }}" colspan="6" style="{{ $tengah }}">--- Belum Ada Data ----</td></tr>
        @endforelse
    </tbody>
</table>
