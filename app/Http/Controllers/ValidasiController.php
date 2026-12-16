<?php

namespace App\Http\Controllers;

use App\Models\LhpInspektorat;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ValidasiController extends Controller
{
    /**
     * Daftar pengajuan LHP Inspektorat (PRD §7, manual p9-11).
     * LHP berstatus Draft belum diajukan sehingga tidak ditampilkan.
     */
    public function index(Request $request): View
    {
        $tahunAktif = (int) $request->session()->get('tahun_aktif', $request->user()->tahun_aktif ?? now()->year);

        $lhps = LhpInspektorat::with('jenisPengawasan')
            ->withCount(['temuans', 'rekomendasis'])
            ->where('tahun_pemeriksaan', $tahunAktif)
            ->where('status', '!=', LhpInspektorat::STATUS_DRAFT)
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [LhpInspektorat::STATUS_MENUNGGU_VALIDASI])
            ->latest('submitted_at')
            ->latest('id')
            ->get();

        return view('validasi.index', ['lhps' => $lhps]);
    }
}
