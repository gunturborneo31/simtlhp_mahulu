{{-- Satu baris Anggota tim pada form LHP BPK RI. $index: kunci array atau "__INDEX__". --}}
<div data-repeater-row class="flex items-start gap-2">
    <input class="{{ $input }}" name="anggota[{{ $index }}]" type="text" placeholder="Masukkan Nama Anggota" value="{{ $nama }}">
    @if ($isFirst)
        <button type="button" data-repeater-add title="Tambah anggota"
            class="rounded border border-green-500 p-2 text-green-500 hover:bg-green-50">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
        </button>
    @else
        <button type="button" data-repeater-remove title="Hapus anggota"
            class="rounded border border-red-500 p-2 text-red-500 hover:bg-red-50">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>
    @endif
</div>
