<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Instrument extends Model
{
    protected $table = 'instrumen';

    public function lab()
    {
        return $this->belongsTo(Laboratory::class, 'id_laboratorium', 'id');
    }

    public function research_lab_instrument()
    {
        return $this->hasMany(ResearchLabInstrument::class, 'id_instrumen', 'id');
    }

    public function research_usage()
    {
        return $this->hasMany(ResearchUsage::class, 'kd_barang', 'kd_bahan');
    }
    public static function getPenggunaanInstrumen(
        int $idJenisBarang = 3,
        int $idStatusPengajuan = 11,
        ?string $namaBarang = null,
        ?string $tglPenggunaan = null,
        ?string $kdLaboratorium = null
    ): array {
        $sql = <<<'SQL'
            SELECT
                pp.kd_barang as kd_instrumen,
                pp.nama_barang                                                      AS nama_instrumen,
                u.no_induk,
                u.nama,
                l.kd_laboratorium,
                l.nama_laboratorium,
                CONCAT(pp.tgl_penggunaan, ' ', pp.jam_mulai, '-', pp.jam_selesai)   AS jadwal,
                CONCAT(pp.jlh_penggunaan, ' ', pp.satuan)                           AS durasi_jumlah
            FROM penelitian_penggunaan pp
            JOIN penelitian p           ON p.id  = pp.id_penelitian
            JOIN laboratorium l         ON l.id  = p.id_laboratorium
            JOIN `user` u               ON u.id  = p.id_user
            JOIN riwayat_penggunaan rp
                ON rp.id_penelitian        = pp.id_penelitian
               AND rp.id                   = pp.id_riwayat_penggunaan
               AND rp.id_status_pengajuan  = ?
            WHERE pp.id_jenis_barang = ?
            SQL;

        $bindings = [$idStatusPengajuan, $idJenisBarang];

        if ($kdLaboratorium !== null && $kdLaboratorium !== '') {
            $sql .= ' AND l.kd_laboratorium = ?';
            $bindings[] = $kdLaboratorium;
        }

        if ($namaBarang !== null && $namaBarang !== '') {
            $sql .= ' AND pp.nama_barang = ?';
            $bindings[] = $namaBarang;
        }

        if ($tglPenggunaan !== null && $tglPenggunaan !== '') {
            // alias `jadwal` tidak bisa dipakai di WHERE (kolom hasil CONCAT),
            // jadi filter langsung ke kolom tgl_penggunaan
            $sql .= ' AND DATE(pp.tgl_penggunaan) = ?';
            $bindings[] = $tglPenggunaan;
        }

        $sql .= ' ORDER BY pp.tgl_penggunaan ASC, pp.jam_mulai ASC';

        return DB::select($sql, $bindings);
    }
}
