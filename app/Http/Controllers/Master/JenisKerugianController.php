<?php

namespace App\Http\Controllers\Master;

use App\Models\JenisKerugian;

class JenisKerugianController extends MasterResourceController
{
    protected string $model = JenisKerugian::class;

    protected string $routeBase = 'master.jenis-kerugian';

    protected string $title = 'Jenis Kerugian';

    protected array $columns = [
        'name' => 'Jenis Kerugian',
    ];

    protected bool $punyaStatusAktif = true;

    protected array $dipakaiDi = [['lhp_inspektorat_rekomendasis', 'jenis_kerugian_id']];

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Jenis Kerugian', 'type' => 'text', 'required' => true],
        ];
    }

    protected function rules(?int $id = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
