<?php

namespace App\Http\Controllers\Master;

use App\Models\Panduan;
use App\Models\Role;
use Illuminate\Validation\Rule;

class PanduanController extends MasterResourceController
{
    protected string $model = Panduan::class;

    protected string $routeBase = 'master.panduan';

    protected string $title = 'Panduan';

    protected array $columns = [
        'judul' => 'Judul',
        'url' => 'URL',
        'hak_akses_label' => 'Hak Akses',
    ];

    protected function fields(): array
    {
        return [
            ['name' => 'judul', 'label' => 'Judul', 'type' => 'text', 'required' => true],
            ['name' => 'url', 'label' => 'URL Panduan', 'type' => 'text', 'required' => true],
            ['name' => 'hak_akses', 'label' => 'Hak Akses', 'type' => 'checkboxes', 'required' => true, 'options' => Role::orderBy('id')->pluck('name', 'name')->all()],
            ['name' => 'isi_panduan', 'label' => 'Isi Panduan', 'type' => 'textarea'],
        ];
    }

    protected function rules(?int $id = null): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:255'],
            'hak_akses' => ['required', 'array', 'min:1'],
            'hak_akses.*' => ['string', Rule::exists('roles', 'name')],
            'isi_panduan' => ['nullable', 'string'],
        ];
    }
}
