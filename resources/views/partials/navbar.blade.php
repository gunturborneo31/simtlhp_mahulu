@php
    $user = auth()->user();
    $tahunAktif = session('tahun_aktif', $user?->tahun_aktif ?? now()->year);
    $roleName = $user?->role?->name;

    $menuLhpInspektorat = [
        'Data LHP (1.1)' => route('lhp-inspektorat.index'),
        'Matrik Temuan (1.2)' => route('laporan-inspektorat.show', 'matrik-temuan'),
        'Rincian Kerugian (1.3)' => route('laporan-inspektorat.show', 'rincian-kerugian'),
        'Data Rekapitulasi 1 (1.4)' => route('laporan-inspektorat.show', 'rekapitulasi-1'),
        'Data Rekapitulasi 2 (1.5)' => route('laporan-inspektorat.show', 'rekapitulasi-2'),
        'Temuan Kerugian Negara & Daerah (1.6)' => route('laporan-inspektorat.show', 'kerugian-negara-daerah'),
        'Rekapitulasi TLHP SKPD (1.7)' => route('laporan-inspektorat.show', 'rekapitulasi-skpd'),
    ];
    $menuLhpBpkRi = [
        'Data LHP (2.1)' => route('lhp-bpk-ri.index'),
        'Matrik Temuan (2.2)' => route('laporan-bpk-ri.show', 'matrik-temuan'),
        'Daftar Kerugian Negara dan Daerah Per Laporan' => route('laporan-bpk-ri.show', 'daftar-kerugian'),
        'DRTLHP' => route('laporan-bpk-ri.show', 'drtlhp'),
        'Rekapitulasi Hasil Pemantauan TLHP BPK' => route('laporan-bpk-ri.show', 'rekapitulasi'),
    ];
    $menuPemantauan = [
        'Rincian Kerugian (Inspektorat)' => route('laporan-inspektorat.show', 'rincian-kerugian'),
        'Daftar Kerugian Per Laporan (BPK RI)' => route('laporan-bpk-ri.show', 'daftar-kerugian'),
    ];
    $menuMaster = [
        'User' => route('master.users.index'),
        'Bidang / Wilayah Kerja' => route('master.bidang-wilayah-kerja.index'),
        'Jenis Pengawasan / Objek Pemeriksaan' => route('master.jenis-pengawasan.index'),
        'Jenis Kerugian' => route('master.jenis-kerugian.index'),
        'Temuan' => route('master.temuan.index'),
        'Jenis Status' => route('master.jenis-status.index'),
        'Rekomendasi' => route('master.rekomendasi.index'),
        'Panduan' => route('master.panduan.index'),
        'OPD' => route('master.opd.index'),
        'Penandatangan Laporan' => route('master.penandatangan.index'),
    ];
@endphp

<header class="border-b border-slate-200 bg-white shadow-sm">
    <div class="mx-auto flex max-w-screen-2xl items-center justify-between gap-2 px-3 py-3 sm:gap-3 sm:px-4 lg:px-6">
        <div class="flex items-center gap-2 sm:gap-4">
            <button type="button" data-nav-toggle aria-expanded="false" aria-label="Buka menu"
                class="rounded-lg p-1.5 text-slate-600 hover:bg-slate-100 lg:hidden">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
            </button>
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                <svg class="size-9 text-sky-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25"/><circle cx="11" cy="9" r="2.5" stroke-width="1.5"/><path stroke-linecap="round" d="m13 11 2 2"/></svg>
                <span class="text-lg font-bold text-sky-700">SIMTLHP</span>
            </a>
            <span class="hidden rounded-full bg-green-100 px-3 py-1 text-xs font-semibold uppercase text-green-700 md:inline">
                {{ now(config('app.timezone_tampilan'))->locale('id')->translatedFormat('l, d F Y') }}
            </span>
            <a href="{{ route('panduan.index') }}" class="rounded-full bg-cyan-100 px-3 py-1 text-xs font-semibold uppercase text-cyan-700 hover:bg-cyan-200">Panduan</a>
        </div>

        <div class="flex items-center gap-2 sm:gap-4">
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-toggle class="whitespace-nowrap rounded-full bg-sky-600 px-3 py-1 text-xs font-semibold text-white hover:bg-sky-700" title="Tahun Aktif">
                    <span class="hidden sm:inline">Tahun Aktif</span> {{ $tahunAktif }} ▾
                </button>
                <div data-dropdown-menu class="absolute right-0 z-20 mt-1 hidden max-h-64 w-36 overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                    @foreach (range(now()->year, 2014) as $tahun)
                        <form method="POST" action="{{ route('tahun-aktif.update') }}">
                            @csrf
                            <input type="hidden" name="tahun" value="{{ $tahun }}">
                            <button type="submit" class="block w-full px-4 py-1.5 text-left text-sm hover:bg-slate-100 {{ (int) $tahunAktif === $tahun ? 'font-semibold text-sky-600' : '' }}">
                                {{ $tahun }}
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>

            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-toggle class="flex items-center gap-2 text-left">
                    <svg class="size-8 rounded-full bg-slate-100 p-1.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                    <span class="hidden sm:block">
                        <span class="block text-sm font-semibold leading-tight">{{ $user?->name }}</span>
                        <span class="block text-xs leading-tight text-slate-500">{{ $roleName }}</span>
                    </span>
                </button>
                <div data-dropdown-menu class="absolute right-0 z-20 mt-1 hidden w-40 rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="block w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-slate-100">Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <nav data-nav class="mx-auto hidden max-w-screen-2xl flex-col gap-1 px-4 pb-3 lg:flex lg:flex-row lg:items-center lg:px-6">
        <a href="{{ route('dashboard') }}"
            class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-sky-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/></svg>
            Dashboard
        </a>

        <a href="{{ route('penomoran.index') }}"
            class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium {{ request()->routeIs('penomoran.*') ? 'bg-sky-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 8.25h15m-16.5 7.5h15m-1.8-13.5-3.9 19.5m-2.1-19.5-3.9 19.5"/></svg>
            Penomoran
        </a>

        @if ($user?->hasRole('Admin', 'Verifikator'))
            <a href="{{ route('validasi.index') }}"
                class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium {{ request()->routeIs('validasi.*') ? 'bg-sky-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                Validasi
            </a>
        @endif

        @foreach ([
            ['label' => 'LHP Inspektorat', 'items' => $menuLhpInspektorat, 'active' => request()->routeIs('lhp-inspektorat.*', 'laporan-inspektorat.*')],
            ['label' => 'LHP BPK RI', 'items' => $menuLhpBpkRi, 'active' => request()->routeIs('lhp-bpk-ri.*', 'laporan-bpk-ri.*')],
            ['label' => 'Pemantauan Kerugian Negara', 'items' => $menuPemantauan, 'active' => request()->routeIs('pemantauan.*')],
        ] as $group)
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-toggle
                    class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium {{ $group['active'] ? 'bg-sky-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155"/></svg>
                    {{ $group['label'] }} ▾
                </button>
                <div data-dropdown-menu class="left-0 z-20 mt-1 hidden w-full rounded-lg lg:absolute lg:w-80 border border-slate-200 bg-white py-1 shadow-lg">
                    @foreach ($group['items'] as $label => $url)
                        <a href="{{ $url }}" class="block px-4 py-2 text-sm text-slate-600 hover:bg-slate-100">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        @endforeach

        @if ($user?->hasRole('Admin'))
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-toggle
                    class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium {{ request()->routeIs('master.*') ? 'bg-sky-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
                    Master ▾
                </button>
                <div data-dropdown-menu class="right-0 z-20 mt-1 hidden w-full rounded-lg lg:absolute lg:w-72 border border-slate-200 bg-white py-1 shadow-lg">
                    @foreach ($menuMaster as $label => $url)
                        <a href="{{ $url }}" class="block px-4 py-2 text-sm text-slate-600 hover:bg-slate-100">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    </nav>
</header>
