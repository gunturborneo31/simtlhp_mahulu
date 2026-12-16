{{-- Baris PERSENTASE PENYELESAIAN: label menutupi kolom identitas + Temuan + Rekomendasi. --}}
<tr>
    <td class="{{ $sel }}" colspan="{{ $kolomLabel }}" style="{{ $gayaJumlah }};text-align:center">PERSENTASE PENYELESAIAN</td>
    @foreach ($persentase as $nilai)
        <td class="{{ $sel }}" colspan="2" style="{{ $gayaJumlah }};text-align:center">{{ $persen($nilai) }}</td>
    @endforeach
</tr>
