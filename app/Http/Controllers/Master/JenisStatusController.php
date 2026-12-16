<?php

namespace App\Http\Controllers\Master;

use App\Models\JenisStatus;
use Illuminate\Validation\Rule;

class JenisStatusController extends MasterResourceController
{
    protected string $model = JenisStatus::class;

    protected string $routeBase = 'master.jenis-status';

    protected string $title = 'Jenis Status';

    protected array $columns = [
        'kode_status' => 'Kode Status',
        'jenis_status' => 'Jenis Status',
    ];

    protected array $dipakaiDi = [['lhp_inspektorat_rekomendasis', 'jenis_status_id']];

    protected function fields(): array
    {
        return [
            ['name' => 'kode_status', 'label' => 'Kode Status', 'type' => 'text', 'required' => true],
            ['name' => 'jenis_status', 'label' => 'Jenis Status', 'type' => 'text', 'required' => true],
        ];
    }

    protected function rules(?int $id = null): array
    {
        return [
            'kode_status' => ['required', 'string', 'max:20', Rule::unique('jenis_statuses', 'kode_status')->ignore($id)],
            'jenis_status' => ['required', 'string', 'max:255'],
        ];
    }
}
