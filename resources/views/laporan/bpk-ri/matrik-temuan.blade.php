{{-- 2.2 Matrik Temuan BPK (manual p35): grup per Sub Objek, satu baris per rekomendasi. --}}
<table class="w-full border-collapse text-xs">
    <thead>
        @include('laporan.tabel._judul', ['kolom' => 9])
        <tr>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">No</th>
            <th class="{{ $sel }}" colspan="3" style="{{ $gayaKepala }}">Temuan Pemeriksaan</th>
            <th class="{{ $sel }}" colspan="3" style="{{ $gayaKepala }}">Rekomendasi</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">Tindak Lanjut Entitas yang Diperiksa</th>
            <th class="{{ $sel }}" rowspan="2" style="{{ $gayaKepala }}">Status Tindak Lanjut</th>
        </tr>
        <tr>
            @foreach (['Judul', 'Jml', 'Nilai', 'Uraian', 'Jml', 'Nilai'] as $kepala)
                <th class="{{ $sel }}" style="{{ $gayaKepala }}">{{ $kepala }}</th>
            @endforeach
        </tr>
        <tr>
            @for ($nomor = 1; $nomor <= 9; $nomor++)
                <th class="{{ $sel }}" style="{{ $gayaKepala }}">{{ $nomor }}</th>
            @endfor
        </tr>
    </thead>
    <tbody>
        @forelse ($data['grup'] as $namaSubObjek => $temuans)
            <tr><td class="{{ $sel }}" colspan="9" style="{{ $gayaGrup }}">{{ $namaSubObjek }}</td></tr>
            @foreach ($temuans as $temuan)
                @php($rentang = max(1, $temuan->rekomendasis->count()))
                @foreach ($temuan->rekomendasis->isEmpty() ? [null] : $temuan->rekomendasis as $rekomendasi)
                    <tr>
                        @if ($loop->first)
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $tengah }}">{{ $loop->parent->iteration }}</td>
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}">{{ $temuan->judul_temuan }}</td>
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $tengah }}">{{ $angka(1) }}</td>
                            <td class="{{ $sel }}" rowspan="{{ $rentang }}" style="{{ $kanan }}">{{ $angka($temuan->nilai_temuan) }}</td>
                        @endif
                        @if ($rekomendasi)
                            <td class="{{ $sel }}">{{ $rekomendasi->uraian_rekomendasi }}</td>
                            <td class="{{ $sel }}" style="{{ $tengah }}">{{ $angka(1) }}</td>
                            <td class="{{ $sel }}" style="{{ $kanan }}">{{ $angka($rekomendasi->nilai_rekomendasi) }}</td>
                            <td class="{{ $sel }}">{{ $rekomendasi->tindak_lanjut }}</td>
                            <td class="{{ $sel }}">{{ $rekomendasi->statusLabel() }}</td>
                        @else
                            <td class="{{ $sel }}" colspan="5" style="{{ $tengah }}">-</td>
                        @endif
                    </tr>
                @endforeach
            @endforeach
        @empty
            <tr><td class="{{ $sel }}" colspan="9" style="{{ $tengah }}">--- Belum Ada Data ----</td></tr>
        @endforelse
    </tbody>
</table>
