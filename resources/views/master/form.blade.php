@extends('layouts.app')

@php
    $isEdit = $item !== null;
@endphp

@section('title', ($isEdit ? 'Edit ' : 'Tambah ') . $title)
@section('page-title', 'Master')
@section('breadcrumb')
    <span>&#8962;</span>
    <span>&rsaquo;</span>
    <span>Master</span>
    <span>&rsaquo;</span>
    <a href="{{ route($routeBase . '.index') }}" class="hover:text-sky-600">{{ $title }}</a>
    <span>&rsaquo;</span>
    <span class="text-slate-700">{{ $isEdit ? 'Edit' : 'Tambah' }}</span>
@endsection

@section('content')
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-700">{{ $isEdit ? 'Edit' : 'Tambah' }} {{ $title }}</h2>
        <p class="mt-1 text-sm font-semibold text-slate-600">Yang bertanda <span class="text-red-500">*</span> wajib diisi/dipilih.</p>

        <form method="POST" action="{{ $isEdit ? route($routeBase . '.update', $item->id) : route($routeBase . '.store') }}" class="mt-5 space-y-4">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            @foreach ($fields as $field)
                @php
                    $value = old($field['name'], $field['type'] === 'password' ? '' : $item?->{$field['name']} ?? ($field['default'] ?? null));
                    $value = is_bool($value) ? (int) $value : $value;
                @endphp
                <div>
                    <label for="{{ $field['name'] }}" class="mb-1 block text-sm font-medium text-slate-700">
                        {{ $field['label'] }} @if ($field['required'] ?? false) <span class="text-red-500">*</span> @endif
                    </label>

                    @if ($field['type'] === 'select')
                        <select id="{{ $field['name'] }}" name="{{ $field['name'] }}" @required($field['required'] ?? false)
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200">
                            <option value="">-- Pilih {{ $field['label'] }} --</option>
                            @foreach ($field['options'] ?? [] as $optionValue => $optionLabel)
                                <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                            @endforeach
                        </select>
                    @elseif ($field['type'] === 'checkboxes')
                        <div class="flex flex-wrap gap-x-6 gap-y-2 rounded-lg border border-slate-300 px-3 py-2">
                            @foreach ($field['options'] ?? [] as $optionValue => $optionLabel)
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="{{ $field['name'] }}[]" value="{{ $optionValue }}"
                                        @checked(in_array((string) $optionValue, array_map('strval', (array) $value), true))
                                        class="size-4 rounded border-slate-300 text-sky-600 focus:ring-sky-200">
                                    {{ $optionLabel }}
                                </label>
                            @endforeach
                        </div>
                    @elseif ($field['type'] === 'textarea')
                        <textarea id="{{ $field['name'] }}" name="{{ $field['name'] }}" rows="4" @required($field['required'] ?? false)
                            placeholder="Masukkan {{ $field['label'] }}"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200">{{ $value }}</textarea>
                    @else
                        <input id="{{ $field['name'] }}" name="{{ $field['name'] }}" type="{{ $field['type'] }}"
                            value="{{ $field['type'] === 'password' ? '' : $value }}" @required($field['required'] ?? false)
                            placeholder="Masukkan {{ $field['label'] }}"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200">
                    @endif

                    @if ($field['hint'] ?? false)
                        <p class="mt-1 text-xs text-red-500">{{ $field['hint'] }}</p>
                    @endif

                    @error($field['name'])
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    @error($field['name'] . '.*')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach

            <div class="flex items-center gap-2 pt-2">
                <a href="{{ route($routeBase . '.index') }}"
                    class="rounded-lg bg-red-500 px-5 py-2 text-sm font-semibold text-white hover:bg-red-600">Kembali</a>
                <button type="submit"
                    class="rounded-lg bg-sky-600 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan</button>
            </div>
        </form>
    </div>
@endsection
