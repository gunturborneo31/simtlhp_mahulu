{{-- 12 sel angka DRTLHP dari hasil ringkasStatus(); $gaya: gaya tambahan (mis. baris TOTAL). --}}
<td class="{{ $sel }}" style="{{ $gaya }};{{ $kanan }}">{{ $angka($ringkas['temuan_jumlah']) }}</td>
<td class="{{ $sel }}" style="{{ $gaya }};{{ $kanan }}">{{ $angka($ringkas['temuan_nilai']) }}</td>
<td class="{{ $sel }}" style="{{ $gaya }};{{ $kanan }}">{{ $angka($ringkas['rekomendasi_jumlah']) }}</td>
<td class="{{ $sel }}" style="{{ $gaya }};{{ $kanan }}">{{ $angka($ringkas['rekomendasi_nilai']) }}</td>
@foreach ($ringkas['status'] as $status)
    <td class="{{ $sel }}" style="{{ $gaya }};{{ $kanan }}">{{ $angka($status['jumlah']) }}</td>
    <td class="{{ $sel }}" style="{{ $gaya }};{{ $kanan }}">{{ $angka($status['nilai']) }}</td>
@endforeach
