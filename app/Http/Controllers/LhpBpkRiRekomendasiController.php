<?php

namespace App\Http\Controllers;

use App\Models\LhpBpkRiSubObjekTemuan;
use App\Models\LhpBpkRiTemuanRekomendasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Rekomendasi, status tindak lanjut & rencana aksi per Temuan BPK RI.
 * Manual tidak mendokumentasikan form ini; isiannya mengikuti kolom laporan
 * Matrik Temuan (2.2), DRTLHP, Rekapitulasi & Matriks Rencana Aksi (PRD Open Question #2).
 */
class LhpBpkRiRekomendasiController extends Controller
{
    public function index(int $temuanId): View
    {
        $temuan = LhpBpkRiSubObjekTemuan::with(['subObjek.lhp.opd', 'rekomendasis' => fn ($query) => $query->orderBy('id')])
            ->findOrFail($temuanId);

        return view('lhp_bpk_ri.rekomendasi', ['temuan' => $temuan]);
    }

    public function store(Request $request, int $temuanId): RedirectResponse
    {
        $temuan = LhpBpkRiSubObjekTemuan::findOrFail($temuanId);

        $temuan->rekomendasis()->create($this->validasi($request));

        return redirect()->route('lhp-bpk-ri.rekomendasi.index', $temuan->id)
            ->with('success', 'Data Rekomendasi BPK berhasil ditambahkan!');
    }

    public function update(Request $request, int $temuanId, int $rekomendasiId): RedirectResponse
    {
        $temuan = LhpBpkRiSubObjekTemuan::findOrFail($temuanId);

        $temuan->rekomendasis()->findOrFail($rekomendasiId)->update($this->validasi($request));

        return redirect()->route('lhp-bpk-ri.rekomendasi.index', $temuan->id)
            ->with('success', 'Data Rekomendasi BPK berhasil diubah!');
    }

    public function destroy(int $temuanId, int $rekomendasiId): RedirectResponse
    {
        $temuan = LhpBpkRiSubObjekTemuan::findOrFail($temuanId);

        $temuan->rekomendasis()->findOrFail($rekomendasiId)->delete();

        return redirect()->route('lhp-bpk-ri.rekomendasi.index', $temuan->id)
            ->with('success', 'Data Rekomendasi BPK berhasil dihapus!');
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request): array
    {
        $this->normalisasiRupiah($request, ['nilai_rekomendasi', 'nilai_sesuai', 'nilai_belum_sesuai', 'nilai_belum_ditindaklanjuti', 'nilai_tddas', 'nilai_penyetoran']);

        $data = $request->validate([
            'uraian_rekomendasi' => ['required', 'string'],
            'nilai_rekomendasi' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(array_keys(LhpBpkRiTemuanRekomendasi::STATUS))],
            'tindak_lanjut' => ['nullable', 'string'],
            'nilai_sesuai' => ['nullable', 'numeric', 'min:0'],
            'nilai_belum_sesuai' => ['nullable', 'numeric', 'min:0'],
            'nilai_belum_ditindaklanjuti' => ['nullable', 'numeric', 'min:0'],
            'nilai_tddas' => ['nullable', 'numeric', 'min:0'],
            'kesimpulan' => ['nullable', 'string'],
            'nilai_penyetoran' => ['nullable', 'numeric', 'min:0'],
            'rencana_aksi' => ['nullable', 'string'],
            'waktu_pelaksanaan' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string'],
        ]);

        // Kolom nilai hasil pemantauan tidak boleh NULL di database: kosong berarti 0.
        foreach (['nilai_sesuai', 'nilai_belum_sesuai', 'nilai_belum_ditindaklanjuti', 'nilai_tddas', 'nilai_penyetoran'] as $kolom) {
            $data[$kolom] ??= 0;
        }

        return $data;
    }
}
