<?php

namespace App\Models;

use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Model;
use Config\Akses;
use Throwable;

/**
 * Pembatasan percobaan kode salah. Baris per IP (sha256 dari IP, IP asli tidak disimpan)
 * dan satu baris "global". Semua perubahan memakai transaksi dan SELECT ... FOR UPDATE.
 * Kegagalan database dilempar sebagai exception agar pemanggil menolak akses (gagal tertutup).
 */
class AksesPercobaanModel extends Model
{
    protected $table = 'akses_percobaan';

    private const GLOBAL = 'global';

    /**
     * Sisa detik penguncian (0 bila tidak terkunci), dari IP ini atau batas global.
     */
    public function sisaKunci(string $ip, int $sekarang): int
    {
        $hasil = $this->db->query(
            'SELECT MAX(kunci_sampai) AS sampai FROM akses_percobaan WHERE kunci IN (?, ?)',
            [$this->kunciIp($ip), self::GLOBAL],
        );

        if ($hasil === false) {
            throw new DatabaseException('Query pembatasan akses gagal.');
        }

        return max(0, (int) ($hasil->getRow()->sampai ?? 0) - $sekarang);
    }

    public function catatGagal(string $ip, int $sekarang): void
    {
        $cfg = config(Akses::class);

        $this->db->transBegin();

        try {
            $this->tambah($this->kunciIp($ip), $cfg->maksGagalPerIp, $sekarang, $cfg);
            $this->tambah(self::GLOBAL, $cfg->maksGagalGlobal, $sekarang, $cfg);

            if (! $this->db->transCommit()) {
                throw new DatabaseException('Transaksi pembatasan akses gagal.');
            }
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Setelah kode benar: hitungan IP ini dihapus. Hitungan global tidak, agar tebakan dari IP lain tetap terhitung.
     */
    public function bersihkan(string $ip): void
    {
        if ($this->db->query('DELETE FROM akses_percobaan WHERE kunci = ?', [$this->kunciIp($ip)]) === false) {
            throw new DatabaseException('Query pembatasan akses gagal.');
        }
    }

    private function tambah(string $kunci, int $maks, int $sekarang, Akses $cfg): void
    {
        $this->jalankan('INSERT IGNORE INTO akses_percobaan (kunci, gagal, mulai, kunci_sampai) VALUES (?, 0, ?, 0)', [$kunci, $sekarang]);
        $baris = $this->jalankan('SELECT gagal, mulai, kunci_sampai FROM akses_percobaan WHERE kunci = ? FOR UPDATE', [$kunci])->getRow();

        if ((int) $baris->kunci_sampai > $sekarang) {
            return;
        }

        $mulai = (int) $baris->mulai;
        $gagal = $sekarang - $mulai >= $cfg->jendelaDetik ? 1 : (int) $baris->gagal + 1;
        $mulai = $gagal === 1 ? $sekarang : $mulai;
        $sampai = 0;

        if ($gagal >= $maks) {
            $sampai = $sekarang + $cfg->kunciDetik;
            $gagal  = 0;
            $mulai  = $sekarang;
        }

        $this->jalankan('UPDATE akses_percobaan SET gagal = ?, mulai = ?, kunci_sampai = ? WHERE kunci = ?', [$gagal, $mulai, $sampai, $kunci]);
    }

    /**
     * @param list<int|string> $binds
     */
    private function jalankan(string $sql, array $binds): mixed
    {
        $hasil = $this->db->query($sql, $binds);

        if ($hasil === false) {
            throw new DatabaseException('Query pembatasan akses gagal.');
        }

        return $hasil;
    }

    private function kunciIp(string $ip): string
    {
        return hash('sha256', 'sidadu-akses|' . $ip);
    }
}
