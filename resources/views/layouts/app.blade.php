<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SIMTLHP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
    @include('partials.navbar')

    @if (session('success'))
        <div data-flash class="flex items-start justify-between gap-4 bg-green-600 px-6 py-3 text-white">
            <div class="flex items-center gap-3">
                <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                <div>
                    <p class="font-semibold">Berhasil</p>
                    <p class="text-sm">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" data-flash-close class="text-white/80 hover:text-white" aria-label="Tutup">&times;</button>
        </div>
    @endif

    @php
        $pesanError = session('error')
            ?? (request('kiriman') === 'terlalu-besar' ? \App\Models\LhpInspektoratRekomendasi::pesanKirimanTerlaluBesar() : null);
    @endphp
    @if ($pesanError)
        <div data-flash class="flex items-start justify-between gap-4 bg-red-600 px-6 py-3 text-white">
            <div class="flex items-center gap-3">
                <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                <div>
                    <p class="font-semibold">Gagal</p>
                    <p class="text-sm">{{ $pesanError }}</p>
                </div>
            </div>
            <button type="button" data-flash-close class="text-white/80 hover:text-white" aria-label="Tutup">&times;</button>
        </div>
    @endif

    <div class="mx-auto max-w-screen-2xl px-4 py-5 lg:px-6">
        @hasSection('breadcrumb')
            <div class="mb-4 flex items-center gap-3">
                <h1 class="text-lg font-semibold text-slate-700">@yield('page-title')</h1>
                <span class="text-slate-300">|</span>
                <nav class="flex items-center gap-2 text-sm text-slate-500">@yield('breadcrumb')</nav>
            </div>
        @endif

        @yield('content')
    </div>

    <footer class="py-6 text-center text-sm text-slate-500">
        Copyright &copy; {{ now()->year }}
    </footer>

    <div data-delete-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-md rounded-xl bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                <h3 class="font-semibold text-slate-800">Konfirmasi Hapus</h3>
                <button type="button" data-modal-close class="text-slate-400 hover:text-slate-600" aria-label="Tutup">&times;</button>
            </div>
            <div class="px-5 py-4 text-sm text-slate-600">
                <p>Yakin menghapus data <span data-delete-modal-name class="font-bold text-slate-800"></span> ?</p>
                <p>Kamu tidak dapat mengembalikan aksi ini</p>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3">
                <button type="button" data-modal-close
                    class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-200">Tutup</button>
                <form method="POST" data-delete-form action="#">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="rounded-lg bg-red-500 px-4 py-2 text-sm font-semibold text-white hover:bg-red-600">Ya, hapus data</button>
                </form>
            </div>
        </div>
    </div>
</body>

</html>
