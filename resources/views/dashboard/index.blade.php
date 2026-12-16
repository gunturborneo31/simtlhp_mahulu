@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="grid gap-4 md:grid-cols-2">
        <div class="flex items-center justify-between rounded-xl border-l-4 border-green-500 bg-white p-5 shadow-sm">
            <div>
                <p class="text-sm text-slate-500">LHP Inspektorat</p>
                <p class="text-2xl font-bold text-green-600">{{ $totalLhpInspektorat }} Data</p>
                <p class="text-xs text-slate-500">{{ $totalNomorLhpInspektorat }} LHP ({{ $totalLhpInspektorat }} isian temuan)</p>
            </div>
            <span class="flex size-12 items-center justify-center rounded-full bg-green-100">
                <svg class="size-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z"/></svg>
            </span>
        </div>
        <div class="flex items-center justify-between rounded-xl border-l-4 border-orange-400 bg-white p-5 shadow-sm">
            <div>
                <p class="text-sm text-slate-500">LHP BPK RI</p>
                <p class="text-2xl font-bold text-orange-500">{{ $totalLhpBpkRi }} Data</p>
            </div>
            <span class="flex size-12 items-center justify-center rounded-full bg-orange-100">
                <svg class="size-6 text-orange-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18"/></svg>
            </span>
        </div>
    </div>

    <div class="mt-4 rounded-xl bg-white p-6 shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
            <h2 class="text-lg font-semibold">Selamat Datang</h2>
            <span class="rounded-full bg-cyan-100 px-3 py-1 text-xs font-bold uppercase text-cyan-700">{{ auth()->user()->role?->name }}</span>
        </div>

        <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_360px]">
            <div>
                <h3 class="text-center text-2xl font-bold leading-snug text-slate-800">
                    Sistem Informasi Monitoring Tindak Lanjut Hasil Pemeriksaan (SIMTLHP)
                </h3>
                <p class="mt-4 text-center text-lg font-extrabold uppercase tracking-wide text-emerald-800">
                    Inspektorat<br>Mahakam Ulu
                </p>

                <dl class="mt-8 divide-y divide-slate-100 text-sm">
                    <div class="flex items-center justify-between py-3">
                        <dt class="font-medium text-slate-600">Website</dt>
                        <dd><a href="https://inspektorat.mahakamulukab.go.id" target="_blank" rel="noopener" class="text-sky-600 hover:underline">inspektorat.mahakamulukab.go.id</a></dd>
                    </div>
                    <div class="flex items-center justify-between py-3">
                        <dt class="font-medium text-slate-600">Instagram</dt>
                        <dd class="text-sky-600">Pemerintah Kab. Mahakam Ulu</dd>
                    </div>
                    <div class="flex items-center justify-between py-3">
                        <dt class="font-medium text-slate-600">Facebook</dt>
                        <dd class="text-sky-600">Pemerintah Kab. Mahakam Ulu</dd>
                    </div>
                </dl>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200">
                <div class="flex items-center justify-between bg-green-600 px-4 py-3 text-white">
                    <span class="font-semibold">{{ $calendar['label'] }}</span>
                </div>
                <table class="w-full text-center text-sm">
                    <thead>
                        <tr class="text-slate-500">
                            @foreach (['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $hari)
                                <th class="py-2 font-medium">{{ $hari }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($calendar['weeks'] as $week)
                            <tr>
                                @foreach ($week as $day)
                                    <td class="py-1.5">
                                        <span class="inline-flex size-8 items-center justify-center rounded-full
                                            {{ $day->isToday() ? 'bg-yellow-400 font-bold text-white' : ($day->isCurrentMonth() ? 'text-slate-700' : 'text-slate-300') }}">
                                            {{ $day->day }}
                                        </span>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
