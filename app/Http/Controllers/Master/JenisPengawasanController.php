<?php

namespace App\Http\Controllers\Master;

use App\Models\JenisPengawasan;

class JenisPengawasanController extends MasterResourceController
{
    protected string $model = JenisPengawasan::class;

    protected string $routeBase = 'master.jenis-pengawasan';

    protected string $title = 'Jenis Pengawasan / Objek Pemeriksaan';

    protected array $columns = [
        'name' => 'Jenis Pengawasan / Objek Pemeriksaan',
    ];

    protected bool $punyaStatusAktif = true;

    protected array $dipakaiDi = [['lhp_inspektorats', 'jenis_pengawasan_id']];

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Jenis Pengawasan / Objek Pemeriksaan', 'type' => 'text', 'required' => true],
        ];
    }

    protected function rules(?int $id = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
