<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanBpkRiController;
use App\Http\Controllers\LaporanInspektoratController;
use App\Http\Controllers\LhpBpkRiController;
use App\Http\Controllers\LhpBpkRiRekomendasiController;
use App\Http\Controllers\LhpInspektoratController;
use App\Http\Controllers\LhpInspektoratRencanaAksiController;
use App\Http\Controllers\LhpInspektoratSetoranController;
use App\Http\Controllers\LhpInspektoratTpgrController;
use App\Http\Controllers\Master;
use App\Http\Controllers\PanduanPenggunaController;
use App\Http\Controllers\PenomoranController;
use App\Http\Controllers\TahunAktifController;
use App\Http\Controllers\ValidasiController;
use App\Services\LaporanBpkRi;
use App\Services\LaporanInspektorat;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('tahun-aktif', [TahunAktifController::class, 'update'])->name('tahun-aktif.update');
    Route::get('panduan', [PanduanPenggunaController::class, 'index'])->name('panduan.index');
});

Route::get('validasi', [ValidasiController::class, 'index'])
    ->middleware(['auth', 'role:Verifikator,Admin'])
    ->name('validasi.index');

Route::prefix('penomoran')->name('penomoran.')->middleware('auth')->group(function () {
    Route::get('/', [PenomoranController::class, 'index'])->name('index');
    Route::get('unduh', [PenomoranController::class, 'unduh'])->name('unduh');
    Route::get('berkas/{dokumenId}', [PenomoranController::class, 'berkas'])->name('berkas');

    Route::middleware('role:Admin,Pengelola Data')->group(function () {
        Route::get('create', [PenomoranController::class, 'create'])->name('create');
        Route::post('/', [PenomoranController::class, 'store'])->name('store');
        Route::get('{id}/edit', [PenomoranController::class, 'edit'])->name('edit');
        Route::put('{id}', [PenomoranController::class, 'update'])->name('update');
        Route::delete('{id}', [PenomoranController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('role:Admin,Petugas Penomoran')->group(function () {
        Route::post('{id}/tetapkan', [PenomoranController::class, 'tetapkan'])->name('tetapkan');
        Route::post('{id}/kembalikan', [PenomoranController::class, 'kembalikan'])->name('kembalikan');
        Route::post('{id}/serahkan', [PenomoranController::class, 'serahkan'])->name('serahkan');
    });
});

Route::prefix('lhp-inspektorat')->name('lhp-inspektorat.')->middleware('auth')->group(function () {
    Route::get('/', [LhpInspektoratController::class, 'index'])->name('index');
    Route::get('dokumen/{rekomendasiId}', [LhpInspektoratController::class, 'dokumen'])->name('dokumen');
    Route::get('tlhp/{dokumenId}', [LhpInspektoratController::class, 'tlhpUnduh'])->name('tlhp.unduh');
    Route::get('tlhp/{dokumenId}/pratinjau', [LhpInspektoratController::class, 'tlhpPratinjau'])->name('tlhp.pratinjau');
    Route::get('rekomendasi/{rekomendasiId}/tpgr', [LhpInspektoratTpgrController::class, 'index'])->name('tpgr.index');
    Route::get('{id}/rencana-aksi', [LhpInspektoratRencanaAksiController::class, 'index'])->name('rencana-aksi.index');

    Route::get('{id}/setoran', [LhpInspektoratSetoranController::class, 'index'])
        ->middleware('role:Admin,Pengelola Data,Verifikator')
        ->name('setoran.index');

    Route::middleware('role:Verifikator,Admin')->group(function () {
        Route::post('{id}/validasi', [LhpInspektoratController::class, 'validasi'])->name('validasi');
        Route::post('{id}/setoran/{setoranId}/validasi', [LhpInspektoratSetoranController::class, 'validasi'])->name('setoran.validasi');
        Route::post('{id}/setoran-kategori/{rekomendasiId}', [LhpInspektoratSetoranController::class, 'kategori'])->name('setoran.kategori');
    });

    Route::middleware('role:Admin,Pengelola Data')->group(function () {
        Route::get('create', [LhpInspektoratController::class, 'create'])->name('create');
        Route::post('/', [LhpInspektoratController::class, 'store'])->name('store');
        Route::get('{id}/edit', [LhpInspektoratController::class, 'edit'])->name('edit');
        Route::put('{id}', [LhpInspektoratController::class, 'update'])->name('update');
        Route::delete('{id}', [LhpInspektoratController::class, 'destroy'])->name('destroy');
        Route::post('{id}/ajukan', [LhpInspektoratController::class, 'ajukan'])->name('ajukan');
        Route::post('{id}/setoran/{penanggungJawabId}', [LhpInspektoratSetoranController::class, 'store'])->name('setoran.store');
        Route::delete('{id}/setoran/{setoranId}', [LhpInspektoratSetoranController::class, 'destroy'])->name('setoran.destroy');
        Route::get('{id}/temuan', [LhpInspektoratController::class, 'temuan'])->name('temuan');
        Route::post('{id}/tlhp', [LhpInspektoratController::class, 'tlhpStore'])->name('tlhp.store');
        Route::post('{id}/temuan/{temuanId}/tlhp', [LhpInspektoratController::class, 'temuanTlhpStore'])->name('temuan.tlhp.store');
        Route::delete('{id}/tlhp/{dokumenId}', [LhpInspektoratController::class, 'tlhpDestroy'])->name('tlhp.destroy');
        Route::post('{id}/temuan', [LhpInspektoratController::class, 'temuanStore'])->name('temuan.store');
        Route::put('{id}/temuan/{temuanId}', [LhpInspektoratController::class, 'temuanUpdate'])->name('temuan.update');
        Route::delete('{id}/temuan/{temuanId}', [LhpInspektoratController::class, 'temuanDestroy'])->name('temuan.destroy');
        Route::post('{id}/temuan/{temuanId}/rekomendasi', [LhpInspektoratController::class, 'rekomendasiStore'])->name('rekomendasi.store');
        Route::put('{id}/rekomendasi/{rekomendasiId}', [LhpInspektoratController::class, 'rekomendasiUpdate'])->name('rekomendasi.update');
        Route::delete('{id}/rekomendasi/{rekomendasiId}', [LhpInspektoratController::class, 'rekomendasiDestroy'])->name('rekomendasi.destroy');

        Route::post('rekomendasi/{rekomendasiId}/tpgr', [LhpInspektoratTpgrController::class, 'store'])->name('tpgr.store');
        Route::put('rekomendasi/{rekomendasiId}/tpgr/{tpgrId}', [LhpInspektoratTpgrController::class, 'update'])->name('tpgr.update');
        Route::delete('rekomendasi/{rekomendasiId}/tpgr/{tpgrId}', [LhpInspektoratTpgrController::class, 'destroy'])->name('tpgr.destroy');

        Route::post('{id}/rencana-aksi', [LhpInspektoratRencanaAksiController::class, 'store'])->name('rencana-aksi.store');
        Route::put('{id}/rencana-aksi/{rencanaAksiId}', [LhpInspektoratRencanaAksiController::class, 'update'])->name('rencana-aksi.update');
        Route::delete('{id}/rencana-aksi/{rencanaAksiId}', [LhpInspektoratRencanaAksiController::class, 'destroy'])->name('rencana-aksi.destroy');
    });

    Route::get('{id}', [LhpInspektoratController::class, 'show'])->name('show');
});

Route::prefix('laporan/inspektorat')->name('laporan-inspektorat.')->middleware('auth')->group(function () {
    $daftar = array_keys(LaporanInspektorat::DAFTAR);

    Route::get('{laporan}', [LaporanInspektoratController::class, 'show'])->whereIn('laporan', $daftar)->name('show');
    Route::get('{laporan}/download', [LaporanInspektoratController::class, 'download'])->whereIn('laporan', $daftar)->name('download');
});

Route::prefix('laporan/bpk-ri')->name('laporan-bpk-ri.')->middleware('auth')->group(function () {
    $daftar = array_keys(LaporanBpkRi::DAFTAR);

    Route::get('{laporan}', [LaporanBpkRiController::class, 'show'])->whereIn('laporan', $daftar)->name('show');
    Route::get('{laporan}/download', [LaporanBpkRiController::class, 'download'])->whereIn('laporan', $daftar)->name('download');
});

Route::prefix('lhp-bpk-ri')->name('lhp-bpk-ri.')->middleware('auth')->group(function () {
    Route::get('/', [LhpBpkRiController::class, 'index'])->name('index');
    Route::get('lhp/{lhpId}/sub-objek', [LhpBpkRiController::class, 'subObjek'])->name('sub-objek');
    Route::get('temuan/{temuanId}/rekomendasi', [LhpBpkRiRekomendasiController::class, 'index'])->name('rekomendasi.index');
    Route::get('berkas/{dokumenId}', [LhpBpkRiRekomendasiController::class, 'unduhBerkas'])->name('berkas.unduh');
    Route::get('berkas/{dokumenId}/pratinjau', [LhpBpkRiRekomendasiController::class, 'pratinjauBerkas'])->name('berkas.pratinjau');

    Route::middleware('role:Admin,Pengelola Data')->group(function () {
        Route::get('create', [LhpBpkRiController::class, 'create'])->name('create');
        Route::post('/', [LhpBpkRiController::class, 'store'])->name('store');
        Route::post('impor-matriks', [LhpBpkRiController::class, 'imporMatriks'])->name('impor-matriks');
        Route::get('{id}/edit', [LhpBpkRiController::class, 'edit'])->name('edit');
        Route::put('{id}', [LhpBpkRiController::class, 'update'])->name('update');
        Route::delete('{id}', [LhpBpkRiController::class, 'destroy'])->name('destroy');
        Route::put('lhp/{lhpId}/sub-objek', [LhpBpkRiController::class, 'subObjekSimpan'])->name('sub-objek.simpan');
        Route::post('temuan/{temuanId}/rekomendasi', [LhpBpkRiRekomendasiController::class, 'store'])->name('rekomendasi.store');
        Route::put('temuan/{temuanId}/rekomendasi/{rekomendasiId}', [LhpBpkRiRekomendasiController::class, 'update'])->name('rekomendasi.update');
        Route::delete('temuan/{temuanId}/rekomendasi/{rekomendasiId}', [LhpBpkRiRekomendasiController::class, 'destroy'])->name('rekomendasi.destroy');
    });
});

Route::prefix('master')->name('master.')->middleware(['auth', 'role:Admin'])->group(function () {
    $masters = [
        'users' => Master\UserController::class,
        'bidang-wilayah-kerja' => Master\BidangWilayahKerjaController::class,
        'jenis-pengawasan' => Master\JenisPengawasanController::class,
        'jenis-kerugian' => Master\JenisKerugianController::class,
        'temuan' => Master\TemuanController::class,
        'jenis-status' => Master\JenisStatusController::class,
        'rekomendasi' => Master\RekomendasiController::class,
        'panduan' => Master\PanduanController::class,
        'opd' => Master\OpdController::class,
        'penandatangan' => Master\PenandatanganController::class,
    ];

    foreach ($masters as $slug => $controller) {
        Route::resource($slug, $controller)
            ->except('show')
            ->parameters([$slug => 'id']);
    }
});
