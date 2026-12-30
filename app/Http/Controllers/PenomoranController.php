<?php

namespace App\Http\Controllers;

use App\Exports\RegisterPenomoran;
use App\Models\Document;
use App\Models\LhpInspektoratRekomendasi;
use App\Models\Opd;
use App\Models\Penomoran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Penomoran LHP & NHP: pengajuan nomor oleh Pengelola Data, penetapan oleh Petugas Penomoran, dan registernya.
 */
class PenomoranController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $this->filter($request);
        $hariIni = Penomoran::hariIni();

        return view('penomoran.index', [
            'pengajuan' => Penomoran::with(['opd', 'pengaju', 'documents'])->where('status', '!=', Penomoran::STATUS_DITETAPKAN)->orderBy('id')->get(),
            'register' => $this->register($filter)->with(['opd', 'pengaju', 'petugas', 'documents', 'lhpInspektorat'])->get(),
            'filter' => $filter,
            'tahunOptions' => Penomoran::whereNotNull('tahun')->distinct()->pluck('tahun')->push($hariIni->year)->unique()->sortDesc()->values(),
            'hariIni' => $hariIni,
            'sudahMulai' => $hariIni->year >= config('penomoran.tahun_mulai'),
            'urutBerikutnya' => collect(Penomoran::JENIS_DOKUMEN)->map(fn (string $label, string $jenis): int => Penomoran::urutBerikutnya($jenis, $hariIni->year)),
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request, null);

        DB::transaction(function () use ($data, $request): void {
            $penomoran = Penomoran::create([...$data, 'status' => Penomoran::STATUS_MENUNGGU, 'diajukan_oleh' => $request->user()->id]);
            $this->simpanBerkas($penomoran, $request);
        });

        return redirect()->route('penomoran.index')->with('success', 'Pengajuan nomor berhasil dikirim dan menunggu Petugas Penomoran.');
    }

    public function edit(Request $request, int $id): View
    {
        return $this->form($this->yangBisaDiubah($request, $id));
    }

    /**
     * Pengajuan yang diperbaiki kembali menunggu penetapan.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $penomoran = $this->yangBisaDiubah($request, $id);
        $data = $this->validasi($request, $penomoran);

        $berkasLama = DB::transaction(function () use ($penomoran, $data, $request): array {
            // Nomor bisa saja ditetapkan petugas saat form ini terbuka.
            $diubah = Penomoran::whereKey($penomoran->id)->where('status', '!=', Penomoran::STATUS_DITETAPKAN)
                ->update([...$data, 'status' => Penomoran::STATUS_MENUNGGU, 'catatan' => null]);
            abort_if($diubah === 0, 403);

            return $this->simpanBerkas($penomoran, $request);
        });
        Storage::delete($berkasLama);

        return redirect()->route('penomoran.index')->with('success', 'Pengajuan nomor berhasil diperbaiki dan dikirim ulang.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $penomoran = $this->yangBisaDiubah($request, $id);

        $berkas = DB::transaction(function () use ($penomoran): array {
            $dihapus = Penomoran::whereKey($penomoran->id)->where('status', '!=', Penomoran::STATUS_DITETAPKAN)->delete();
            abort_if($dihapus === 0, 403);
            $berkas = $penomoran->documents()->pluck('file_path')->all();
            $penomoran->documents()->delete();

            return $berkas;
        });
        Storage::delete($berkas);

        return redirect()->route('penomoran.index')->with('success', 'Pengajuan nomor berhasil dihapus.');
    }

    public function tetapkan(Request $request, int $id): RedirectResponse
    {
        $penomoran = Penomoran::findOrFail($id);
        $tahunMulai = config('penomoran.tahun_mulai');

        $data = $request->validate([
            'tanggal_terbit' => [
                'required', 'date',
                'after_or_equal:'.$tahunMulai.'-01-01',
                'after_or_equal:'.$penomoran->tanggal_st->toDateString(),
                'before_or_equal:'.Penomoran::hariIni()->toDateString(),
            ],
        ], [
            'tanggal_terbit.after_or_equal' => "Tanggal Terbit tidak boleh sebelum Tanggal Surat Tugas, dan penomoran lewat aplikasi dimulai 1 Januari {$tahunMulai}.",
            'tanggal_terbit.before_or_equal' => 'Tanggal Terbit tidak boleh setelah hari ini.',
        ], ['tanggal_terbit' => 'Tanggal Terbit']);

        $penomoran->tetapkan(Carbon::parse($data['tanggal_terbit']), $request->user());

        return redirect()->route('penomoran.index')->with('success', "Nomor ditetapkan: {$penomoran->nomor}");
    }

    public function kembalikan(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['catatan' => ['required', 'string', 'max:1000']], [], ['catatan' => 'Alasan dikembalikan']);

        $diubah = Penomoran::whereKey($id)->where('status', Penomoran::STATUS_MENUNGGU)
            ->update(['status' => Penomoran::STATUS_DIKEMBALIKAN, 'catatan' => $data['catatan']]);
        abort_if($diubah === 0, 403);

        return redirect()->route('penomoran.index')->with('success', 'Pengajuan dikembalikan ke pengaju untuk diperbaiki.');
    }

    /**
     * Catat penyerahan LHP yang sudah ditandatangani ke Bagian Perencanaan Program (Pedoman bagian VI).
     */
    public function serahkan(Request $request, int $id): RedirectResponse
    {
        $penomoran = Penomoran::where('status', Penomoran::STATUS_DITETAPKAN)->where('jenis_dokumen', Penomoran::LHP)->findOrFail($id);

        $penomoran->update($request->validate([
            'tanggal_diserahkan' => ['nullable', 'date', 'after_or_equal:'.$penomoran->tanggal_terbit->toDateString(), 'before_or_equal:'.Penomoran::hariIni()->toDateString()],
        ], [
            'after_or_equal' => 'Tanggal Diserahkan tidak boleh sebelum tanggal terbit.',
            'before_or_equal' => 'Tanggal Diserahkan tidak boleh setelah hari ini.',
        ], ['tanggal_diserahkan' => 'Tanggal Diserahkan']));

        return redirect()->route('penomoran.index', ['tahun' => $penomoran->tahun])->with('success', "Penyerahan {$penomoran->nomor} berhasil dicatat.");
    }

    public function unduh(Request $request): BinaryFileResponse
    {
        $filter = $this->filter($request);

        return Excel::download(
            new RegisterPenomoran($this->register($filter)->with(['opd', 'pengaju', 'petugas'])->get()),
            Str::slug('register penomoran '.implode(' ', array_filter([$filter['jenis_dokumen'], $filter['kode_jenis'], $filter['tahun']]))).'.xlsx',
        );
    }

    /**
     * Pratinjau berkas pengajuan di browser (PDF/JPG/PNG); format lain diunduh.
     */
    public function berkas(int $dokumenId): StreamedResponse
    {
        $berkas = Document::where('documentable_type', (new Penomoran)->getMorphClass())->findOrFail($dokumenId);

        abort_unless(Storage::exists($berkas->file_path), 404);

        if (! in_array($berkas->mime_type, Document::MIME_PRATINJAU, true)) {
            return Storage::download($berkas->file_path, $berkas->file_name);
        }

        return Storage::response($berkas->file_path, $berkas->file_name, [
            'Content-Type' => $berkas->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    /**
     * @return array{tahun: int|string, jenis_dokumen: ?string, kode_jenis: ?string}
     */
    private function filter(Request $request): array
    {
        $data = $request->validate([
            'tahun' => ['nullable', Rule::when($request->query('tahun') !== 'semua', ['integer', 'between:2000,2100'])],
            'jenis_dokumen' => ['nullable', Rule::in(array_keys(Penomoran::JENIS_DOKUMEN))],
            'kode_jenis' => ['nullable', Rule::in(array_keys(Penomoran::KODE_JENIS))],
        ]);

        return [
            'tahun' => $data['tahun'] ?? Penomoran::hariIni()->year,
            'jenis_dokumen' => $data['jenis_dokumen'] ?? null,
            'kode_jenis' => $data['kode_jenis'] ?? null,
        ];
    }

    /**
     * @param  array{tahun: int|string, jenis_dokumen: ?string, kode_jenis: ?string}  $filter
     * @return Builder<Penomoran>
     */
    private function register(array $filter): Builder
    {
        return Penomoran::where('status', Penomoran::STATUS_DITETAPKAN)
            ->when($filter['tahun'] !== 'semua', fn (Builder $query) => $query->where('tahun', $filter['tahun']))
            ->when($filter['jenis_dokumen'], fn (Builder $query, string $jenis) => $query->where('jenis_dokumen', $jenis))
            ->when($filter['kode_jenis'], fn (Builder $query, string $kode) => $query->where('kode_jenis', $kode))
            ->orderByDesc('tahun')->orderBy('jenis_dokumen')->orderByDesc('nomor_urut');
    }

    private function form(?Penomoran $penomoran): View
    {
        return view('penomoran.form', [
            'penomoran' => $penomoran?->load('documents'),
            'opdOptions' => Opd::aktifAtau([$penomoran?->opd_id])->orderBy('kode')->get()->pluck('kode_nama', 'id'),
        ]);
    }

    private function yangBisaDiubah(Request $request, int $id): Penomoran
    {
        $penomoran = Penomoran::findOrFail($id);

        abort_unless($penomoran->bisaDiubahOleh($request->user()), 403);

        return $penomoran;
    }

    /**
     * Kedua berkas wajib ada; saat memperbaiki pengajuan, berkas lama tetap dipakai bila tidak diganti.
     *
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?Penomoran $penomoran): array
    {
        $data = $request->validate([
            'jenis_dokumen' => ['required', Rule::in(array_keys(Penomoran::JENIS_DOKUMEN))],
            'kode_jenis' => ['required', Rule::in(array_keys(Penomoran::KODE_JENIS))],
            'judul' => ['required', 'string', 'max:255'],
            'opd_id' => ['nullable', 'exists:opds,id'],
            'nomor_st' => ['required', 'string', 'max:255'],
            'tanggal_st' => ['required', 'date', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            ...collect(Penomoran::BERKAS)->map(fn (string $jenis): array => [
                $penomoran?->documents()->where('document_type', $jenis)->exists() ? 'nullable' : 'required',
                'file', 'max:'.LhpInspektoratRekomendasi::batasDokumenKb(), 'mimes:'.implode(',', LhpInspektoratRekomendasi::EKSTENSI_DOKUMEN),
            ])->all(),
        ], [
            'berkas_draf.required' => 'Halaman depan draf final wajib diunggah. Tanpa draf final dan Surat Tugas, nomor tidak bisa diajukan.',
            'berkas_st.required' => 'Surat Tugas wajib diunggah. Tanpa draf final dan Surat Tugas, nomor tidak bisa diajukan.',
        ], [
            'jenis_dokumen' => 'Dokumen', 'kode_jenis' => 'Jenis Kegiatan', 'judul' => 'Judul', 'opd_id' => 'Objek Pengawasan',
            'nomor_st' => 'Nomor Surat Tugas', 'tanggal_st' => 'Tanggal Surat Tugas', ...Penomoran::LABEL_BERKAS,
        ]);

        return Arr::except($data, array_keys(Penomoran::BERKAS));
    }

    /**
     * Simpan berkas yang diunggah, menggantikan berkas lama yang sejenis.
     *
     * @return array<int, string> jalur berkas lama yang boleh dihapus setelah transaksi berhasil
     */
    private function simpanBerkas(Penomoran $penomoran, Request $request): array
    {
        $digantikan = [];

        foreach (Penomoran::BERKAS as $isian => $jenis) {
            if (! $file = $request->file($isian)) {
                continue;
            }
            $lama = $penomoran->documents()->where('document_type', $jenis);
            $digantikan = [...$digantikan, ...$lama->pluck('file_path')->all()];
            $lama->delete();
            $penomoran->documents()->create([
                'document_type' => $jenis,
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $file->store('penomoran'),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'disk' => 'local',
                'created_by' => $request->user()->id,
            ]);
        }

        return $digantikan;
    }
}
