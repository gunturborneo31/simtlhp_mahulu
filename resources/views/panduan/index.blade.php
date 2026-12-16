@extends('layouts.app')

@section('title', 'Panduan')
@section('page-title', 'Panduan')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <span class="text-slate-700">Panduan Penggunaan Aplikasi</span>
@endsection

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-base font-bold text-slate-800">Panduan Penggunaan SIMTLHP</h2>

        <div class="mt-4 divide-y divide-slate-100">
            @forelse ($panduans as $panduan)
                <div class="flex flex-col gap-2 py-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <p class="font-semibold text-slate-800">{{ $panduan->judul }}</p>
                        @if ($panduan->isi_panduan)
                            <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $panduan->isi_panduan }}</p>
                        @endif
                    </div>
                    @if ($panduan->url)
                        <a href="{{ $panduan->url }}" target="_blank" rel="noopener noreferrer"
                            class="shrink-0 rounded-lg bg-cyan-500 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-600">
                            Buka Panduan &nearr;
                        </a>
                    @endif
                </div>
            @empty
                <p class="py-6 text-center font-semibold text-slate-500">--- Belum Ada Panduan ----</p>
            @endforelse
        </div>
    </div>
@endsection
