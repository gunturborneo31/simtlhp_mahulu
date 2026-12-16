{{--
    Daftar berkas upload (Upload LHP milik LHP, atau Upload TLHP milik temuan).
    $lhp: LhpInspektorat (untuk rute hapus)
    $daftarBerkas: koleksi Document; default berkas Upload LHP milik $lhp
    $labelBerkas: sebutan berkas di pesan kosong & konfirmasi hapus (default "file LHP")
    $bisaHapus: tampilkan tombol hapus (halaman Kelola)
    $pilihHapus: tampilkan kotak centang "Hapus" (hapus_berkas[]) yang diproses saat form Edit LHP disimpan
--}}
@php
    $bisaHapus ??= false;
    $pilihHapus ??= false;
    $daftarBerkas ??= $lhp->berkasTlhp;
    $labelBerkas ??= 'file LHP';
@endphp
@if ($daftarBerkas->isEmpty())
    <p class="text-sm text-slate-500">Belum ada {{ $labelBerkas }}.</p>
@else
    <div class="overflow-x-auto rounded-lg border border-slate-200">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-slate-50 text-left text-slate-600">
                    <th class="w-10 px-3 py-2 font-semibold">No</th>
                    <th class="px-3 py-2 font-semibold">Nama File</th>
                    <th class="px-3 py-2 font-semibold">Keterangan</th>
                    <th class="w-24 px-3 py-2 font-semibold">Ukuran</th>
                    <th class="w-40 px-3 py-2 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($daftarBerkas as $berkas)
                    <tr>
                        <td class="px-3 py-2">{{ $loop->iteration }}</td>
                        <td class="px-3 py-2 break-all">{{ $berkas->file_name }}</td>
                        <td class="px-3 py-2">{{ $berkas->keterangan ?: '-' }}</td>
                        <td class="px-3 py-2">{{ $berkas->file_size ? $berkas->ukuranTeks() : '-' }}</td>
                        <td class="px-3 py-2">
                            <div class="flex flex-wrap gap-1.5">
                                <a href="{{ route('lhp-inspektorat.tlhp.unduh', $berkas->id) }}"
                                    class="inline-flex items-center rounded border border-cyan-400 px-2 py-0.5 text-xs text-cyan-600 hover:bg-cyan-50">Download</a>
                                @if ($pilihHapus)
                                    <label class="inline-flex items-center gap-1 rounded border border-red-300 px-2 py-0.5 text-xs text-red-600">
                                        <input type="checkbox" name="hapus_berkas[]" value="{{ $berkas->id }}" @checked(in_array((string) $berkas->id, (array) old('hapus_berkas', []), true))>
                                        Hapus
                                    </label>
                                @endif
                                @if ($bisaHapus)
                                    <button type="button"
                                        data-delete data-delete-action="{{ route('lhp-inspektorat.tlhp.destroy', [$lhp->id, $berkas->id]) }}"
                                        data-delete-name="{{ $labelBerkas }} &quot;{{ \Illuminate\Support\Str::limit($berkas->file_name, 40) }}&quot;"
                                        class="rounded border border-red-500 px-2 py-0.5 text-xs text-red-500 hover:bg-red-50">Hapus</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
