<?php

namespace App\Models;

use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Model;
use JsonException;
use stdClass;
use Throwable;
use UnexpectedValueException;

/**
 * Nilai formulir Perawatan: satu baris per kendaraan dan halaman,
 * isian disimpan sebagai objek JSON di kolom `nilai`.
 *
 * Kedua method melempar exception bila database atau JSON bermasalah,
 * sehingga kegagalan tidak pernah terbaca sebagai "data kosong".
 */
class PerawatanNilaiModel extends Model
{
    protected $table      = 'perawatan_nilai';
    protected $returnType = 'array';

    /**
     * @return array<string, string> Kosong bila halaman belum pernah disimpan.
     */
    public function ambil(string $kendaraan, string $halaman): array
    {
        $baris = $this->jalankan(
            'SELECT nilai FROM perawatan_nilai WHERE kendaraan = ? AND halaman = ?',
            [$kendaraan, $halaman],
        )->getRowArray();

        return $baris === null ? [] : $this->urai($baris['nilai']);
    }

    /**
     * Semua halaman satu kendaraan dalam satu query (dipakai ekspor PDF).
     *
     * @return array<string, array<string, string>>
     */
    public function ambilSemua(string $kendaraan): array
    {
        $semua = [];
        foreach ($this->jalankan('SELECT halaman, nilai FROM perawatan_nilai WHERE kendaraan = ?', [$kendaraan])->getResultArray() as $b) {
            $semua[$b['halaman']] = $this->urai($b['nilai']);
        }

        return $semua;
    }

    /**
     * Menimpa nilai satu halaman dalam satu transaksi.
     * Kunci lama yang tidak ada di $nilai tetap dipertahankan.
     *
     * @param array<string, string> $nilai
     */
    public function simpan(string $kendaraan, string $halaman, array $nilai): void
    {
        $this->db->transBegin();

        try {
            $baris = $this->jalankan(
                'SELECT nilai FROM perawatan_nilai WHERE kendaraan = ? AND halaman = ? FOR UPDATE',
                [$kendaraan, $halaman],
            )->getRowArray();

            $lama  = $baris === null ? [] : $this->urai($baris['nilai']);
            $json  = json_encode(array_replace($lama, $nilai), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT);
            $waktu = date('Y-m-d H:i:s');

            $this->jalankan(
                'INSERT INTO perawatan_nilai (kendaraan, halaman, nilai, created_at, updated_at) VALUES (?, ?, ?, ?, ?)'
                . ' ON DUPLICATE KEY UPDATE nilai = VALUES(nilai), updated_at = VALUES(updated_at)',
                [$kendaraan, $halaman, $json, $waktu, $waktu],
            );

            if (! $this->db->transCommit()) {
                throw new DatabaseException('Transaksi penyimpanan gagal.');
            }
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Dengan DBDebug mati, query yang gagal mengembalikan false, bukan exception.
     *
     * @param list<string> $binds
     */
    private function jalankan(string $sql, array $binds): mixed
    {
        $hasil = $this->db->query($sql, $binds);

        if ($hasil === false) {
            throw new DatabaseException('Query database gagal.');
        }

        return $hasil;
    }

    /**
     * Kontrak penyimpanan: objek JSON berisi nama field => teks. Objek kosong berarti belum ada isian.
     * Bentuk lain (daftar, angka, null, objek bertingkat, kunci tidak sah) ditolak tanpa
     * mengubah record, agar dapat diperiksa. Pesan galat tidak memuat isi catatan.
     *
     * @return array<string, string>
     *
     * @throws JsonException|UnexpectedValueException
     */
    public static function urai(string $json): array
    {
        $data = json_decode($json, false, 512, JSON_THROW_ON_ERROR);

        if (! $data instanceof stdClass) {
            throw new UnexpectedValueException('Nilai tersimpan bukan objek JSON (' . get_debug_type($data) . ').');
        }

        $nilai = [];
        foreach (get_object_vars($data) as $kunci => $isi) {
            $kunci = (string) $kunci;

            if (preg_match('/^[a-z][a-z0-9_]{0,63}$/', $kunci) !== 1) {
                throw new UnexpectedValueException('Nilai tersimpan memuat nama field yang tidak sah.');
            }

            if (! is_string($isi)) {
                throw new UnexpectedValueException("Nilai field {$kunci} bukan teks (" . get_debug_type($isi) . ').');
            }

            $nilai[$kunci] = $isi;
        }

        return $nilai;
    }
}
