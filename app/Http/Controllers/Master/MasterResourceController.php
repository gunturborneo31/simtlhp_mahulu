<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Pola CRUD global untuk seluruh Master Data (PRD §11):
 * list + tombol "+ Tambah" (biru), form dengan tombol "Kembali" (merah)
 * dan "Submit" (biru), aksi baris Edit (pensil biru) dan Hapus (merah)
 * dengan modal konfirmasi "Ya, hapus data".
 */
abstract class MasterResourceController extends Controller
{
    /** @var class-string<Model> */
    protected string $model;

    protected string $routeBase;

    protected string $title;

    /** @var array<string, string> Peta atribut (mendukung notasi titik) => label kolom tabel. */
    protected array $columns = [];

    /** Tambahkan isian & kolom Status (Aktif/Nonaktif); data nonaktif disembunyikan dari dropdown form LHP. */
    protected bool $punyaStatusAktif = false;

    /** @var array<int, array{0: string, 1: string}> Pasangan [tabel, kolom] yang merujuk data master ini. */
    protected array $dipakaiDi = [];

    /**
     * Definisi field form.
     *
     * @return array<int, array{name: string, label: string, type: string, required?: bool, hint?: string, options?: array<int|string, string>}>
     */
    abstract protected function fields(): array;

    /**
     * @return array<string, array<int, mixed>>
     */
    abstract protected function rules(?int $id = null): array;

    public function index(): View
    {
        return view('master.index', [
            'title' => $this->title,
            'routeBase' => $this->routeBase,
            'columns' => $this->punyaStatusAktif ? [...$this->columns, 'is_active' => 'Status'] : $this->columns,
            'items' => $this->model::latest('id')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->semuaRules());

        $this->model::create($this->prepare($data, null));

        return redirect()
            ->route("{$this->routeBase}.index")
            ->with('success', "Data {$this->title} berhasil ditambahkan!");
    }

    public function edit(int $id): View
    {
        return $this->form($this->model::findOrFail($id));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = $this->model::findOrFail($id);

        $data = $request->validate($this->semuaRules($id));

        $item->update($this->prepare($data, $item));

        return redirect()
            ->route("{$this->routeBase}.index")
            ->with('success', "Data {$this->title} berhasil diubah!");
    }

    public function destroy(int $id): RedirectResponse
    {
        $item = $this->model::findOrFail($id);

        if ($alasan = $this->alasanTidakBisaDihapus($item)) {
            return redirect()
                ->route("{$this->routeBase}.index")
                ->with('error', $alasan);
        }

        $item->delete();

        return redirect()
            ->route("{$this->routeBase}.index")
            ->with('success', "Data {$this->title} berhasil dihapus!");
    }

    /**
     * Tolak penghapusan bila data masih dirujuk tabel lain. Relasi di database
     * memakai nullOnDelete, jadi tanpa pengecekan ini data LHP akan kosong diam-diam.
     */
    protected function alasanTidakBisaDihapus(Model $item): ?string
    {
        foreach ($this->dipakaiDi as [$table, $column]) {
            if (DB::table($table)->where($column, $item->getKey())->exists()) {
                return "Data {$this->title} tidak dapat dihapus karena masih digunakan pada data LHP.";
            }
        }

        return null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function semuaRules(?int $id = null): array
    {
        return $this->punyaStatusAktif
            ? [...$this->rules($id), 'is_active' => ['required', 'boolean']]
            : $this->rules($id);
    }

    /**
     * Sesuaikan data tervalidasi sebelum disimpan (override bila perlu).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepare(array $data, ?Model $item): array
    {
        return $data;
    }

    private function form(?Model $item): View
    {
        return view('master.form', [
            'title' => $this->title,
            'routeBase' => $this->routeBase,
            'fields' => $this->punyaStatusAktif
                ? [...$this->fields(), ['name' => 'is_active', 'label' => 'Status', 'type' => 'select', 'required' => true, 'default' => 1, 'options' => [1 => 'Aktif', 0 => 'Nonaktif'], 'hint' => 'Data nonaktif tidak muncul di pilihan form LHP']]
                : $this->fields(),
            'item' => $item,
        ]);
    }
}
