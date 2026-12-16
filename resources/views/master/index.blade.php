@extends('layouts.app')

@section('title', 'Master ' . $title)
@section('page-title', 'Master')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <span>Master</span>
    <span>&rsaquo;</span>
    <span class="text-slate-700">{{ $title }}</span>
@endsection

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-slate-700">Data {{ $title }}</h2>
            <a href="{{ route($routeBase . '.create') }}"
                class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">
                + Tambah
            </a>
        </div>

        <div class="overflow-x-auto">
            <table data-datatable class="w-full text-sm">
                <thead>
                    <tr class="border-y border-slate-200 bg-slate-50 text-left text-slate-600">
                        <th class="w-14 px-3 py-2.5 font-semibold">No</th>
                        @foreach ($columns as $label)
                            <th class="px-3 py-2.5 font-semibold">{{ $label }}</th>
                        @endforeach
                        <th class="w-28 px-3 py-2.5 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2.5">{{ $loop->iteration }}</td>
                            @foreach ($columns as $attribute => $label)
                                @php($nilai = data_get($item, $attribute))
                                <td class="px-3 py-2.5">
                                    @if (is_bool($nilai))
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $nilai ? 'bg-green-100 text-green-700' : 'bg-slate-200 text-slate-600' }}">{{ $nilai ? 'Aktif' : 'Nonaktif' }}</span>
                                    @else
                                        {{ $nilai }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-1.5">
                                    <a href="{{ route($routeBase . '.edit', $item->id) }}" title="Edit Data"
                                        class="rounded border border-sky-500 p-1.5 text-sky-500 hover:bg-sky-50">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/></svg>
                                    </a>
                                    <button type="button" title="Hapus Data"
                                        data-delete data-delete-action="{{ route($routeBase . '.destroy', $item->id) }}"
                                        data-delete-name="{{ data_get($item, array_key_first($columns)) }}"
                                        class="rounded border border-red-500 p-1.5 text-red-500 hover:bg-red-50">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) + 2 }}" class="px-3 py-6 text-center font-semibold text-slate-500">
                                --- Belum Ada Data ----
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
