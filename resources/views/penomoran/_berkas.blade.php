{{-- Tautan berkas pengajuan. $baris: Penomoran dengan relasi documents. --}}
@foreach (\App\Models\Penomoran::BERKAS as $isian => $jenis)
    @if ($berkas = $baris->documents->firstWhere('document_type', $jenis))
        <a href="{{ route('penomoran.berkas', $berkas->id) }}" target="_blank" rel="noopener" title="{{ $berkas->file_name }}" class="block text-xs text-sky-700 underline hover:text-sky-900">{{ \App\Models\Penomoran::LABEL_BERKAS[$isian] }}</a>
    @endif
@endforeach
