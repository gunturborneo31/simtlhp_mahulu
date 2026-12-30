<?php

namespace App\Services;

use App\Models\LhpBpkRi;
use App\Models\LhpInspektorat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sidik data yang dibawa form Edit (isian "_versi"). Bila data sudah berubah sejak form dibuka (tab lain,
 * pengguna lain, atau klik Simpan dua kali), penyimpanan ditolak agar perubahan itu tidak tertimpa atau terhapus.
 */
class VersiData
{
    public static function bpk(LhpBpkRi $st): string
    {
        $lhp = DB::table('lhp_bpk_ri_lhps')->where('lhp_bpk_ri_id', $st->id);
        $subObjek = DB::table('lhp_bpk_ri_sub_objeks')->whereIn('lhp_bpk_ri_lhp_id', (clone $lhp)->select('id'));
        $temuan = DB::table('lhp_bpk_ri_sub_objek_temuans')->whereIn('lhp_bpk_ri_sub_objek_id', (clone $subObjek)->select('id'));
        $rekomendasi = DB::table('lhp_bpk_ri_temuan_rekomendasis')->whereIn('lhp_bpk_ri_sub_objek_temuan_id', (clone $temuan)->select('id'));

        $paket = DB::table('lhp_bpk_ri_rekomendasi_pakets')->whereIn('lhp_bpk_ri_temuan_rekomendasi_id', (clone $rekomendasi)->select('id'));

        $setoran = DB::table('lhp_bpk_ri_paket_setorans')->whereIn('lhp_bpk_ri_rekomendasi_paket_id', (clone $paket)->select('id'));

        $tindakLanjut = DB::table('lhp_bpk_ri_tindak_lanjuts')->whereIn('lhp_bpk_ri_temuan_rekomendasi_id', (clone $rekomendasi)->select('id'));

        return self::sidik([$lhp, $subObjek, $temuan, $rekomendasi, $paket, $setoran, $tindakLanjut]);
    }

    public static function inspektorat(LhpInspektorat $lhp): string
    {
        $temuan = DB::table('lhp_inspektorat_temuans')->where('lhp_inspektorat_id', $lhp->id);
        $penanggungJawab = DB::table('lhp_inspektorat_penanggung_jawabs')->whereIn('lhp_inspektorat_temuan_id', (clone $temuan)->select('id'));

        return self::sidik([
            DB::table('lhp_inspektorats')->where('id', $lhp->id),
            $temuan,
            DB::table('lhp_inspektorat_rekomendasis')->where('lhp_inspektorat_id', $lhp->id),
            $penanggungJawab,
            DB::table('lhp_inspektorat_penanggung_jawab_setorans')->whereIn('lhp_inspektorat_penanggung_jawab_id', (clone $penanggungJawab)->select('id')),
        ]);
    }

    public static function baris(Model $baris): string
    {
        return self::sidik([DB::table($baris->getTable())->where('id', $baris->getKey())]);
    }

    /**
     * @throws ValidationException
     */
    public static function pastikanSama(Request $request, string $versiSekarang): void
    {
        $versiForm = $request->input('_versi');

        if ($versiForm !== null && $versiForm !== $versiSekarang) {
            throw ValidationException::withMessages([
                '_versi' => 'Data ini sudah berubah sejak halaman dibuka (disimpan dari tab, halaman, atau pengguna lain). Isian Anda belum disimpan supaya perubahan itu tidak tertimpa. Buka ulang halaman ini, lalu ulangi perubahannya.',
            ]);
        }
    }

    /**
     * @param  array<int, Builder>  $kueri
     */
    private static function sidik(array $kueri): string
    {
        return sha1(json_encode(array_map(
            fn (Builder $tabel): array => $tabel->orderBy('id')->get()
                ->map(fn (object $baris): array => collect((array) $baris)->except(['created_at', 'updated_at'])->all())->all(),
            $kueri,
        )));
    }
}
