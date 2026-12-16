<?php

namespace App\Http\Controllers;

use App\Models\LhpInspektorat;
use App\Models\LhpInspektoratPenanggungJawabSetoran;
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
        $tahunTerpilih = $request->query('tahun', (string) $tahunAktif);

        if ($tahunTerpilih !== 'semua') {
            $validated = $request->validate([
                'tahun' => ['sometimes', 'integer', 'between:2000,2100'],
            ]);
            $tahunTerpilih = (int) ($validated['tahun'] ?? $tahunAktif);
        }

        $kueriLhp = LhpInspektorat::with('jenisPengawasan')
            ->withCount(['temuans', 'rekomendasis'])
            ->where('status', '!=', LhpInspektorat::STATUS_DRAFT);

        if ($tahunTerpilih !== 'semua') {
            $kueriLhp->where('tahun_pemeriksaan', $tahunTerpilih);
        }

        $lhps = $kueriLhp
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [LhpInspektorat::STATUS_MENUNGGU_VALIDASI])
            ->latest('submitted_at')
            ->latest('id')
            ->get();

        $tahunOptions = LhpInspektorat::query()
            ->distinct()
            ->orderByDesc('tahun_pemeriksaan')
            ->pluck('tahun_pemeriksaan')
            ->map(fn ($tahun): int => (int) $tahun);

        if ($tahunTerpilih !== 'semua') {
            $tahunOptions->push($tahunTerpilih);
        }

        $setoranMenunggu = LhpInspektoratPenanggungJawabSetoran::jumlahPerLhp();

        return view('validasi.index', [
            'lhps' => $lhps,
            'setoranMenunggu' => $setoranMenunggu,
            'lhpSetoranMenunggu' => LhpInspektorat::whereIn('id', $setoranMenunggu->keys())->orderBy('tahun_pemeriksaan')->orderBy('id')->get(),
            'tahunOptions' => $tahunOptions->unique()->sortDesc()->values(),
            'tahunTerpilih' => $tahunTerpilih,
        ]);
    }
}
