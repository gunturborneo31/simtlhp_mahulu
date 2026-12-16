{{--
    Daftar ringkas berkas "Upload dokumen" satu rekomendasi atau satu penanggung jawab (boleh lebih dari satu).
    $daftarBerkas: koleksi Document (relasi berkasDokumen)
    $labelBerkas: sebutan berkas di konfirmasi hapus (default "dokumen")
    Keterangan berkas tampil di bawah namanya; pada mode "centang" keterangan bisa diubah (keterangan_berkas[id]).
    $mode: "lihat" (hanya unduh), "centang" (kotak Hapus hapus_berkas[] di form Edit LHP),
           atau "hapus" (tombol hapus langsung di halaman Kelola; butuh $lhp)
--}}
@php
    $mode ??= 'lihat';
    $labelBerkas ??= 'dokumen';
@endphp
@if ($daftarBerkas->isNotEmpty())
    <ul class="mt-1 space-y-1 text-xs">
        @foreach ($daftarBerkas as $berkas)
            <li>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('lhp-inspektorat.tlhp.unduh', $berkas->id) }}" title="{{ $berkas->file_name }}"
                        class="inline-flex min-w-0 items-center gap-1 rounded border border-cyan-400 px-2 py-0.5 text-cyan-600 hover:bg-cyan-50">
                        <svg class="size-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                        <span class="truncate">{{ \Illuminate\Support\Str::limit($berkas->file_name, 28) }}</span>
                    </a>
                    @if ($mode === 'centang')
                        <label class="inline-flex shrink-0 items-center gap-1 rounded border border-red-300 px-1.5 py-0.5 text-red-600">
                            <input type="checkbox" name="hapus_berkas[]" value="{{ $berkas->id }}" @checked(in_array((string) $berkas->id, (array) old('hapus_berkas', []), true))>
                            Hapus
                        </label>
                    @elseif ($mode === 'hapus')
                        <button type="button"
                            data-delete data-delete-action="{{ route('lhp-inspektorat.tlhp.destroy', [$lhp->id, $berkas->id]) }}"
                            data-delete-name="{{ $labelBerkas }} &quot;{{ \Illuminate\Support\Str::limit($berkas->file_name, 40) }}&quot;"
                            class="shrink-0 rounded border border-red-500 px-1.5 py-0.5 text-red-500 hover:bg-red-50">Hapus</button>
                    @endif
                </div>
                @if ($mode === 'centang')
                    <input type="text" name="keterangan_berkas[{{ $berkas->id }}]" maxlength="1000" aria-label="Keterangan {{ $berkas->file_name }}"
                        value="{{ old('keterangan_berkas.'.$berkas->id, $berkas->keterangan) }}" placeholder="Keterangan file"
                        class="mt-0.5 w-full rounded border border-slate-300 px-2 py-0.5 text-[11px] focus:border-sky-500 focus:outline-none">
                @elseif ($berkas->keterangan)
                    <p class="mt-0.5 text-[11px] text-slate-600">{{ $berkas->keterangan }}</p>
                @endif
            </li>
        @endforeach
    </ul>
@endif
