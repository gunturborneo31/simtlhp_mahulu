<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TahunAktifController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ]);

        $request->session()->put('tahun_aktif', (int) $validated['tahun']);

        return back();
    }
}
