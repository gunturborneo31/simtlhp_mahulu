{{-- $pesan: hasil LhpInspektoratRekomendasi::peringatanKategori() (null = tidak ditampilkan). --}}
@if ($pesan)
    <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">&#9888; {{ $pesan }}</p>
@endif
