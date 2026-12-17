{{--
    Satu berkas di kolom "Tindak Lanjut Entitas yang Diperiksa" (Matrik Temuan 1.2): pratinjau langsung tampil
    (thumbnail gambar / ikon PDF), ikon Pratinjau dan Unduh muncul saat thumbnail di-hover atau difokus.
    $butir: array{teks: string, dokumen_id: int, mime_type: string|null}
--}}
@use('App\Models\Document')
@php
    $bisaPratinjau = in_array($butir['mime_type'], Document::MIME_PRATINJAU, true);
    $gambar = in_array($butir['mime_type'], ['image/jpeg', 'image/png'], true);
    $urlPratinjau = route('lhp-inspektorat.tlhp.pratinjau', $butir['dokumen_id']);
    $urlUnduh = route('lhp-inspektorat.tlhp.unduh', $butir['dokumen_id']);
    $ikon = 'inline-flex size-8 items-center justify-center rounded-full bg-white text-slate-800 shadow hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600';
@endphp
<span class="my-1 flex flex-col items-start gap-1">
    <span class="group relative block h-20 w-28 max-w-full">
        @if ($gambar)
            <img src="{{ $urlPratinjau }}" alt="Pratinjau {{ $butir['teks'] }}" loading="lazy"
                class="h-20 w-full rounded border border-slate-200 bg-slate-50 object-contain">
        @else
            <span class="flex h-20 w-full flex-col items-center justify-center gap-1 rounded border border-slate-200 bg-slate-50 text-slate-500">
                <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                <span class="text-[10px] font-semibold uppercase">{{ $butir['mime_type'] === 'application/pdf' ? 'PDF' : 'Berkas' }}</span>
            </span>
        @endif
        <span class="absolute inset-0 flex items-center justify-center gap-2 rounded bg-slate-950/50 opacity-0 transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
            @if ($bisaPratinjau)
                <a href="{{ $urlPratinjau }}" target="_blank" rel="noopener" class="{{ $ikon }}"
                    aria-label="Pratinjau {{ $butir['teks'] }}" title="Pratinjau di tab baru">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607ZM10.5 7.5v6m3-3h-6"/></svg>
                </a>
            @endif
            <a href="{{ $urlUnduh }}" class="{{ $ikon }}" aria-label="Unduh {{ $butir['teks'] }}" title="Unduh berkas">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
            </a>
        </span>
    </span>
    <span class="max-w-full break-all text-xs text-slate-700">{{ $butir['teks'] }}</span>
</span>
