<?php

namespace App\Http\Controllers\Master;

use App\Models\Rekomendasi;
use Illuminate\Validation\Rule;

class RekomendasiController extends MasterResourceController
{
    protected string $model = Rekomendasi::class;

    protected string $routeBase = 'master.rekomendasi';

    protected string $title = 'Rekomendasi';

    protected array $columns = [
        'kode_rekomendasi' => 'Kode Rekomendasi',
        'uraian' => 'Uraian',
    ];

    protected bool $punyaStatusAktif = true;

    protected array $dipakaiDi = [['lhp_inspektorat_rekomendasis', 'rekomendasi_id']];

    protected function fields(): array
    {
        return [
            ['name' => 'kode_rekomendasi', 'label' => 'Kode Rekomendasi', 'type' => 'text', 'required' => true],
            ['name' => 'uraian', 'label' => 'Uraian', 'type' => 'textarea', 'required' => true],
        ];
    }

    protected function rules(?int $id = null): array
    {
        return [
            'kode_rekomendasi' => ['required', 'string', 'max:20', Rule::unique('rekomendasis', 'kode_rekomendasi')->ignore($id)],
            'uraian' => ['required', 'string'],
        ];
    }
}
