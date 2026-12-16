<?php

namespace App\Http\Controllers;

use App\Models\Panduan;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman panduan untuk pengguna (badge "PANDUAN" di navbar), manual p68:
 * data Master Panduan ditampilkan sesuai Hak Akses role pengguna.
 */
class PanduanPenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $panduans = Panduan::orderBy('judul')
            ->get()
            ->filter(fn (Panduan $panduan): bool => $panduan->bisaDilihatOleh($request->user()))
            ->values();

        return view('panduan.index', ['panduans' => $panduans]);
    }
}
