{{--
    Penanda setoran susulan LHP yang sudah disetujui: jumlah setoran yang menunggu verifikasi / ditolak.
    $jumlahMenunggu, $jumlahDitolak: int
--}}
@if ($jumlahMenunggu > 0)
    <p class="mt-1"><span class="rounded-full bg-yellow-100 px-2 py-0.5 text-[11px] font-semibold text-yellow-700">{{ $jumlahMenunggu }} setoran menunggu verifikasi</span></p>
@endif
@if ($jumlahDitolak > 0)
    <p class="mt-1"><span class="rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-700">{{ $jumlahDitolak }} setoran ditolak</span></p>
@endif
