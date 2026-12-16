{{--
    Satu baris Rekapitulasi TLHP SKPD (1.7).
    $baris: hasil hitung per SKPD, atau baris jumlah jika memiliki kunci 'total' (berisi label baris).
    $nomor: nomor urut SKPD (tidak dipakai pada baris jumlah).
--}}
@php
    $gaya = isset($baris['total']) ? $gayaTotal : '';
@endphp
<tr>
    @if (isset($baris['total']))
        <td class="{{ $sel }}" colspan="2" style="{{ $gaya }};text-align:center">{{ $baris['total'] }}</td>
    @else
        <td class="{{ $sel }}" style="{{ $tengah }}">{{ $nomor }}</td>
        <td class="{{ $sel }}">{{ $baris['opd']?->nama ?? '-' }}</td>
    @endif
    <td class="{{ $sel }}" style="{{ $gaya }};{{ $tengah }}">{{ $angka($baris['lhp']) }}</td>
    @forelse ($baris['temuan'] as $jumlah)
        <td class="{{ $sel }}" style="{{ $gaya }};{{ $tengah }}">{{ $angka($jumlah) }}</td>
    @empty
        <td class="{{ $sel }}" style="{{ $gaya }};{{ $tengah }}">{{ $angka(0) }}</td>
    @endforelse
    <td class="{{ $sel }}" style="{{ $gaya }};{{ $tengah }}">{{ $angka($baris['jumlah_temuan']) }}</td>
    @forelse ($baris['rekomendasi'] as $jumlah)
        <td class="{{ $sel }}" style="{{ $gaya }};{{ $tengah }}">{{ $angka($jumlah) }}</td>
    @empty
        <td class="{{ $sel }}" style="{{ $gaya }};{{ $tengah }}">{{ $angka(0) }}</td>
    @endforelse
    <td class="{{ $sel }}" style="{{ $gaya }};{{ $tengah }}">{{ $angka($baris['jumlah_rekomendasi']) }}</td>
    @foreach ($baris['tindak_lanjut'] as $jumlah)
        <td class="{{ $sel }}" style="{{ $gaya }};{{ $tengah }}">{{ $angka($jumlah) }}</td>
    @endforeach
</tr>
