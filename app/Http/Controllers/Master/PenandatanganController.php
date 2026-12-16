<?php

namespace App\Http\Controllers\Master;

use App\Models\Penandatangan;
use Illuminate\Validation\Rule;

class PenandatanganController extends MasterResourceController
{
    protected string $model = Penandatangan::class;

    protected string $routeBase = 'master.penandatangan';

    protected string $title = 'Penandatangan Laporan';

    protected array $columns = [
        'nama' => 'Nama',
        'nip' => 'NIP',
        'jabatan' => 'Jabatan',
        'posisi_label' => 'Posisi',
    ];

    protected bool $punyaStatusAktif = true;

    protected function fields(): array
    {
        return [
            ['name' => 'posisi', 'label' => 'Posisi', 'type' => 'select', 'required' => true, 'options' => Penandatangan::POSISI, 'hint' => 'Laporan memakai satu penandatangan aktif per posisi (yang terakhir ditambahkan)'],
            ['name' => 'keterangan_atas', 'label' => 'Keterangan di Atas Jabatan', 'type' => 'text', 'hint' => 'Mis. "Mengetahui," (boleh kosong)'],
            ['name' => 'jabatan', 'label' => 'Jabatan', 'type' => 'text', 'required' => true],
            ['name' => 'nama', 'label' => 'Nama', 'type' => 'text', 'required' => true],
            ['name' => 'nip', 'label' => 'NIP', 'type' => 'text'],
        ];
    }

    protected function rules(?int $id = null): array
    {
        return [
            'posisi' => ['required', Rule::in(array_keys(Penandatangan::POSISI))],
            'keterangan_atas' => ['nullable', 'string', 'max:255'],
            'jabatan' => ['required', 'string', 'max:255'],
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:50'],
        ];
    }
}
