<?php

namespace App\Http\Controllers\Master;

use App\Models\Opd;
use Illuminate\Validation\Rule;

class OpdController extends MasterResourceController
{
    protected string $model = Opd::class;

    protected string $routeBase = 'master.opd';

    protected string $title = 'OPD';

    protected array $columns = [
        'kode' => 'Kode',
        'nama' => 'Nama OPD',
        'kecamatan' => 'Kecamatan',
    ];

    protected bool $punyaStatusAktif = true;

    protected array $dipakaiDi = [
        ['lhp_inspektorats', 'opd_id'],
        ['lhp_bpk_ri_lhps', 'opd_id'],
        ['lhp_bpk_ri_temuan_rekomendasis', 'opd_id'],
    ];

    protected function fields(): array
    {
        return [
            ['name' => 'kode', 'label' => 'Kode OPD', 'type' => 'text', 'required' => true],
            ['name' => 'nama', 'label' => 'Nama OPD', 'type' => 'text', 'required' => true],
            ['name' => 'kecamatan', 'label' => 'Kecamatan', 'type' => 'text'],
        ];
    }

    protected function rules(?int $id = null): array
    {
        return [
            'kode' => ['required', 'string', 'max:50', Rule::unique('opds', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:255'],
            'kecamatan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
