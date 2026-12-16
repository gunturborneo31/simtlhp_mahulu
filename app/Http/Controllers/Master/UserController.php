<?php

namespace App\Http\Controllers\Master;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class UserController extends MasterResourceController
{
    protected string $model = User::class;

    protected string $routeBase = 'master.users';

    protected string $title = 'User';

    protected array $columns = [
        'name' => 'Nama',
        'username' => 'Username',
        'email' => 'Email',
        'role.name' => 'Role',
        'phone' => 'Nomor HP (WA)',
        'tahun_aktif' => 'Tahun',
        'status_label' => 'Status',
    ];

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
            ['name' => 'username', 'label' => 'Username', 'type' => 'text', 'required' => true],
            ['name' => 'role_id', 'label' => 'Role', 'type' => 'select', 'required' => true, 'options' => Role::orderBy('id')->pluck('name', 'id')->all()],
            ['name' => 'phone', 'label' => 'Nomor HP (WA)', 'type' => 'text', 'hint' => 'Boleh kosong'],
            ['name' => 'password', 'label' => 'Password', 'type' => 'password'],
            ['name' => 'password_confirmation', 'label' => 'Ulang Password', 'type' => 'password'],
            ['name' => 'tahun_aktif', 'label' => 'Tahun', 'type' => 'select', 'required' => true, 'options' => array_combine($tahun = range(now()->year, 2014), $tahun)],
            ['name' => 'is_active', 'label' => 'Status', 'type' => 'select', 'required' => true, 'default' => 1, 'options' => [1 => 'Aktif', 0 => 'Nonaktif'], 'hint' => 'User nonaktif tidak dapat login'],
        ];
    }

    protected function rules(?int $id = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($id)],
            'role_id' => ['required', Rule::exists('roles', 'id')],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$id === null ? 'required' : 'nullable', 'string', 'min:6', 'confirmed'],
            'tahun_aktif' => ['required', 'integer', 'between:2000,2100'],
            'is_active' => [
                'required',
                'boolean',
                function (string $attribute, mixed $value, Closure $fail) use ($id): void {
                    if ($id !== null && $id === auth()->id() && ! filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                        $fail('Anda tidak dapat menonaktifkan akun yang sedang digunakan untuk login.');
                    }
                },
            ],
        ];
    }

    protected function alasanTidakBisaDihapus(Model $item): ?string
    {
        if ($item->getKey() === auth()->id()) {
            return 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.';
        }

        return parent::alasanTidakBisaDihapus($item);
    }

    protected function prepare(array $data, ?Model $item): array
    {
        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }
}
