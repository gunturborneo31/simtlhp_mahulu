<?php

namespace App\Http\Controllers;

use App\Models\LhpInspektoratRekomendasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Data TPGR (Tuntutan Ganti Rugi) per baris rekomendasi LHP Inspektorat (PRD §8.3, manual p26-28).
 */
class LhpInspektoratTpgrController extends Controller
{
    public function index(int $rekomendasiId): View
    {
        $rekomendasi = LhpInspektoratRekomendasi::with(['lhpInspektorat', 'lhpInspektoratTemuan', 'rekomendasi', 'jenisStatus', 'jenisKerugian', 'tpgrs'])
            ->findOrFail($rekomendasiId);

        return view('lhp_inspektorat.tpgr', ['rekomendasi' => $rekomendasi]);
    }

    public function store(Request $request, int $rekomendasiId): RedirectResponse
    {
        $rekomendasi = LhpInspektoratRekomendasi::findOrFail($rekomendasiId);

        $this->normalisasiRupiah($request, ['nilai', 'ditarik']);
        $data = $request->validate($this->rules());

        $rekomendasi->tpgrs()->create([
            ...$this->attributes($data),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('lhp-inspektorat.tpgr.index', $rekomendasi->id)
            ->with('success', 'Data TPGR Inspektorat berhasil ditambahkan!');
    }

    public function update(Request $request, int $rekomendasiId, int $tpgrId): RedirectResponse
    {
        $rekomendasi = LhpInspektoratRekomendasi::findOrFail($rekomendasiId);
        $tpgr = $rekomendasi->tpgrs()->findOrFail($tpgrId);

        $this->normalisasiRupiah($request, ['nilai', 'ditarik']);
        $data = $request->validate($this->rules());

        $tpgr->update($this->attributes($data));

        return redirect()->route('lhp-inspektorat.tpgr.index', $rekomendasi->id)
            ->with('success', 'Data TPGR Inspektorat berhasil diubah!');
    }

    public function destroy(int $rekomendasiId, int $tpgrId): RedirectResponse
    {
        $rekomendasi = LhpInspektoratRekomendasi::findOrFail($rekomendasiId);
        $rekomendasi->tpgrs()->findOrFail($tpgrId)->delete();

        return redirect()->route('lhp-inspektorat.tpgr.index', $rekomendasi->id)
            ->with('success', 'Data TPGR Inspektorat berhasil dihapus!');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'nilai' => ['required', 'numeric', 'min:0'],
            'ditarik' => ['required', 'numeric', 'min:0', 'lte:nilai'],
            'tgl_sts' => ['required', 'date'],
        ];
    }

    /**
     * Sisa selalu dihitung di server: Nilai − Ditarik.
     *
     * @param  array{nama: string, nilai: numeric-string|float, ditarik: numeric-string|float, tgl_sts: string}  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            ...$data,
            'sisa' => (float) $data['nilai'] - (float) $data['ditarik'],
        ];
    }
}
