<?php

namespace App\Http\Controllers;

use App\Models\LhpInspektorat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Rencana Aksi per temuan LHP Inspektorat, hanya untuk LHP berstatus Setuju (PRD §8.2, manual p23-25).
 */
class LhpInspektoratRencanaAksiController extends Controller
{
    public function index(int $id): View
    {
        $lhp = $this->lhpDisetujui($id);
        $lhp->load(['temuans.rencanaAksi', 'temuans.temuan']);

        return view('lhp_inspektorat.rencana_aksi', ['lhp' => $lhp]);
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        $lhp = $this->lhpDisetujui($id);

        $data = $request->validate([
            ...$this->rules(),
            'lhp_inspektorat_temuan_id' => ['required', 'integer', Rule::exists('lhp_inspektorat_temuans', 'id')->where('lhp_inspektorat_id', $lhp->id)],
        ]);

        $lhp->rencanaAksi()->create([...$data, 'created_by' => $request->user()->id]);

        return redirect()->route('lhp-inspektorat.rencana-aksi.index', $lhp->id)
            ->with('success', 'Data Rencana Aksi berhasil ditambahkan!');
    }

    public function update(Request $request, int $id, int $rencanaAksiId): RedirectResponse
    {
        $lhp = $this->lhpDisetujui($id);
        $rencanaAksi = $lhp->rencanaAksi()->findOrFail($rencanaAksiId);

        $rencanaAksi->update($request->validate($this->rules()));

        return redirect()->route('lhp-inspektorat.rencana-aksi.index', $lhp->id)
            ->with('success', 'Data Rencana Aksi berhasil diubah!');
    }

    public function destroy(int $id, int $rencanaAksiId): RedirectResponse
    {
        $lhp = $this->lhpDisetujui($id);
        $lhp->rencanaAksi()->findOrFail($rencanaAksiId)->delete();

        return redirect()->route('lhp-inspektorat.rencana-aksi.index', $lhp->id)
            ->with('success', 'Data Rencana Aksi berhasil dihapus!');
    }

    private function lhpDisetujui(int $id): LhpInspektorat
    {
        $lhp = LhpInspektorat::findOrFail($id);

        abort_unless($lhp->status === LhpInspektorat::STATUS_SETUJU, 403);

        return $lhp;
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(): array
    {
        return [
            'keterangan' => ['required', 'string'],
        ];
    }
}
