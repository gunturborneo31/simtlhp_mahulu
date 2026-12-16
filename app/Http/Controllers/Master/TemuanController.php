<?php

namespace App\Http\Controllers\Master;

use App\Models\Temuan;

class TemuanController extends MasterResourceController
{
    protected string $model = Temuan::class;

    protected string $routeBase = 'master.temuan';

    protected string $title = 'Temuan';

    protected array $columns = [
        'kode_kelompok' => 'Kode Kelompok',
        'deskripsi_kelompok' => 'Deskripsi Kelompok',
        'kode_sub_kelompok' => 'Kode Sub Kelompok',
        'deskripsi_sub_kelompok' => 'Deskripsi Sub Kelompok',
        'kode_jenis' => 'Kode Jenis',
        'deskripsi_jenis' => 'Deskripsi Jenis',
    ];

    protected bool $punyaStatusAktif = true;

    protected array $dipakaiDi = [['lhp_inspektorat_temuans', 'temuan_id']];

    protected function fields(): array
    {
        return [
            ['name' => 'kode_kelompok', 'label' => 'Kode Kelompok', 'type' => 'text', 'required' => true],
            ['name' => 'deskripsi_kelompok', 'label' => 'Deskripsi Kelompok', 'type' => 'text', 'required' => true],
            ['name' => 'kode_sub_kelompok', 'label' => 'Kode Sub Kelompok', 'type' => 'text', 'required' => true],
            ['name' => 'deskripsi_sub_kelompok', 'label' => 'Deskripsi Sub Kelompok', 'type' => 'text', 'required' => true],
            ['name' => 'kode_jenis', 'label' => 'Kode Jenis', 'type' => 'text', 'required' => true],
            ['name' => 'deskripsi_jenis', 'label' => 'Deskripsi Jenis', 'type' => 'text', 'required' => true],
        ];
    }

    protected function rules(?int $id = null): array
    {
        return [
            'kode_kelompok' => ['required', 'string', 'max:20'],
            'deskripsi_kelompok' => ['required', 'string', 'max:255'],
            'kode_sub_kelompok' => ['required', 'string', 'max:20'],
            'deskripsi_sub_kelompok' => ['required', 'string', 'max:255'],
            'kode_jenis' => ['required', 'string', 'max:20'],
            'deskripsi_jenis' => ['required', 'string'],
        ];
    }
}
