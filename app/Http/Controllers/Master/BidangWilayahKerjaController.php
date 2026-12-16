<?php

namespace App\Http\Controllers\Master;

use App\Models\BidangWilayahKerja;

class BidangWilayahKerjaController extends MasterResourceController
{
    protected string $model = BidangWilayahKerja::class;

    protected string $routeBase = 'master.bidang-wilayah-kerja';

    protected string $title = 'Bidang / Wilayah Kerja';

    protected array $columns = [
        'name' => 'Nama Bidang/Wilayah',
    ];

    protected bool $punyaStatusAktif = true;

    protected array $dipakaiDi = [['lhp_inspektorats', 'bidang_wilayah_kerja_id']];

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama Bidang/Wilayah', 'type' => 'text', 'required' => true],
        ];
    }

    protected function rules(?int $id = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
