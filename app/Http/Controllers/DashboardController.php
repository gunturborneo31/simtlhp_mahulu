<?php

namespace App\Http\Controllers;

use App\Models\LhpBpkRiLhp;
use App\Models\LhpInspektorat;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $tahunAktif = (int) $request->session()->get('tahun_aktif', $request->user()->tahun_aktif ?? now()->year);

        return view('dashboard.index', [
            'totalLhpInspektorat' => LhpInspektorat::where('tahun_pemeriksaan', $tahunAktif)->count(),
            'totalNomorLhpInspektorat' => LhpInspektorat::where('tahun_pemeriksaan', $tahunAktif)->distinct()->get(['nomor_lhp', 'opd_id', 'jenis_pengawasan_id'])->count(),
            'totalLhpBpkRi' => LhpBpkRiLhp::where('tahun_pemeriksaan', $tahunAktif)->count(),
            'calendar' => $this->buildCalendar(now(config('app.timezone_tampilan'))),
        ]);
    }

    /**
     * Susun grid kalender bulan berjalan (baris minggu, dimulai hari Minggu).
     *
     * @return array{label: string, weeks: array<int, array<int, Carbon>>}
     */
    private function buildCalendar(Carbon $date): array
    {
        $start = $date->copy()->startOfMonth()->startOfWeek(Carbon::SUNDAY);
        $end = $date->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);

        $weeks = [];
        for ($day = $start->copy(); $day->lte($end); $day->addWeek()) {
            $weeks[] = collect(range(0, 6))->map(fn (int $i) => $day->copy()->addDays($i))->all();
        }

        return [
            'label' => $date->copy()->locale('id')->translatedFormat('F Y'),
            'weeks' => $weeks,
        ];
    }
}
