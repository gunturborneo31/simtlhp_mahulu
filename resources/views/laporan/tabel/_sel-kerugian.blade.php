{{-- 23 sel angka laporan 1.6 dari hasil ringkasKerugian(); $gaya: gaya tambahan (mis. baris TOTAL). --}}
@foreach (['obyek', 'temuan_jumlah', 'temuan_nilai', 'rekomendasi_jumlah'] as $kunci)
    <td class="{{ $sel }}" style="{{ $gaya }};{{ $kanan }}">{{ $angka($ringkas[$kunci]) }}</td>
@endforeach
@foreach (['rekomendasi_nilai', 'selesai_jumlah', 'selesai_nilai', 'proses_jumlah', 'proses_nilai', 'belum_jumlah', 'belum_nilai', 'tddas_jumlah', 'tddas_nilai'] as $kunci)
    @foreach (is_array($ringkas[$kunci]) ? array_values($ringkas[$kunci]) : [$ringkas[$kunci]] as $nilai)
        <td class="{{ $sel }}" style="{{ $gaya }};{{ $kanan }}">{{ $angka($nilai) }}</td>
    @endforeach
@endforeach
