<?php

namespace App\Models;

use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Model;
use Throwable;

/**
 * Penyimpanan Dashboard Catatan. Isi disimpan sebagai teks biasa apa adanya.
 * Setiap perubahan memakai transaksi dan pemeriksaan "sidik" versi yang dibuka pengguna,
 * agar Simpan dari tab lama tidak diam-diam menimpa perubahan yang lebih baru.
 * Kegagalan database dilempar sebagai exception, tidak pernah dibaca sebagai data kosong.
 */
class CatatanModel extends Model
{
    protected $table = 'catatan_halaman';

    public const POLA_KUNCI = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** @var list<string> */
    private const KUNCI_TERCADANG = ['ekspor-pdf'];

    /**
     * @return list<array{kunci: string, judul: string}>
     */
    public function daftar(string $buku): array
    {
        return array_map(
            static fn (array $b): array => ['kunci' => $b['kunci'], 'judul' => $b['judul']],
            $this->jalankan('SELECT kunci, judul FROM catatan_halaman WHERE buku = ? ORDER BY urutan, id', [$buku])->getResultArray(),
        );
    }

    /**
     * @return list<array{kunci: string, judul: string, isi: string}>
     */
    public function ambilSemua(string $buku): array
    {
        return array_map(
            static fn (array $b): array => [
                'kunci' => $b['kunci'],
                'judul' => $b['judul'],
                'isi'   => (string) $b['isi'],
            ],
            $this->jalankan('SELECT kunci, judul, isi FROM catatan_halaman WHERE buku = ? ORDER BY urutan, id', [$buku])->getResultArray(),
        );
    }

    /**
     * @return array{kunci: string, judul: string, isi: string}|null
     */
    public function ambil(string $buku, string $kunci): ?array
    {
        $b = $this->jalankan('SELECT kunci, judul, isi FROM catatan_halaman WHERE buku = ? AND kunci = ?', [$buku, $kunci])->getRowArray();

        return $b === null ? null : ['kunci' => $b['kunci'], 'judul' => $b['judul'], 'isi' => (string) $b['isi']];
    }

    public function terakhirDiedit(string $buku): string
    {
        return (string) ($this->jalankan('SELECT terakhir_diedit FROM catatan_buku WHERE buku = ?', [$buku])->getRow()->terakhir_diedit ?? '');
    }

    public static function sidikIsi(string $isi): string
    {
        return hash('sha256', $isi);
    }

    /**
     * Sidik susunan menu (kunci, judul, urutan) dan Terakhir diedit.
     *
     * @param list<array{kunci: string, judul: string}> $daftar
     */
    public static function sidikMenu(array $daftar, string $terakhirDiedit): string
    {
        return hash('sha256', json_encode([$daftar, $terakhirDiedit], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @return 'tersimpan'|'bentrok'|'tidak-ada'
     */
    public function simpanIsi(string $buku, string $kunci, string $isi, string $asal): string
    {
        return $this->transaksi(function () use ($buku, $kunci, $isi, $asal): string {
            $b = $this->jalankan('SELECT isi FROM catatan_halaman WHERE buku = ? AND kunci = ? FOR UPDATE', [$buku, $kunci])->getRow();

            if ($b === null) {
                return 'tidak-ada';
            }

            if (! hash_equals(self::sidikIsi((string) $b->isi), $asal)) {
                return 'bentrok';
            }

            $this->jalankan('UPDATE catatan_halaman SET isi = ?, updated_at = ? WHERE buku = ? AND kunci = ?', [$isi, date('Y-m-d H:i:s'), $buku, $kunci]);

            return 'tersimpan';
        });
    }

    /**
     * Menerapkan hasil Edit Sidebar dalam satu transaksi.
     *
     * @param list<array{kunci: string, judul: string}> $susunan Urutan akhir; kunci '' berarti menu baru.
     * @param list<string>                              $hapus   Kunci yang dihapus beserta isinya.
     *
     * @return 'tersimpan'|'bentrok'
     */
    public function simpanMenu(string $buku, array $susunan, array $hapus, string $terakhirDiedit, string $asal): string
    {
        return $this->transaksi(function () use ($buku, $susunan, $hapus, $terakhirDiedit, $asal): string {
            $ada = $this->jalankan('SELECT kunci, judul FROM catatan_halaman WHERE buku = ? ORDER BY urutan, id FOR UPDATE', [$buku])->getResultArray();
            $ada = array_map(static fn (array $b): array => ['kunci' => $b['kunci'], 'judul' => $b['judul']], $ada);
            $metaLama = (string) ($this->jalankan('SELECT terakhir_diedit FROM catatan_buku WHERE buku = ? FOR UPDATE', [$buku])->getRow()->terakhir_diedit ?? '');

            if (! hash_equals(self::sidikMenu($ada, $metaLama), $asal)) {
                return 'bentrok';
            }

            // Setiap menu lama harus tepat sekali dipertahankan atau dihapus; selain itu permintaan basi/rusak.
            $kunciAda   = array_column($ada, 'kunci');
            $dipertahankan = array_values(array_filter(array_column($susunan, 'kunci'), static fn (string $k): bool => $k !== ''));
            $gabung = array_merge($dipertahankan, $hapus);
            sort($gabung);
            sort($kunciAda);

            if ($gabung !== $kunciAda) {
                return 'bentrok';
            }

            $kini = date('Y-m-d H:i:s');

            foreach ($hapus as $k) {
                $this->jalankan('DELETE FROM catatan_halaman WHERE buku = ? AND kunci = ?', [$buku, $k]);
            }

            $terpakai = $dipertahankan;

            foreach ($susunan as $urutan => $m) {
                if ($m['kunci'] !== '') {
                    $this->jalankan('UPDATE catatan_halaman SET judul = ?, urutan = ?, updated_at = ? WHERE buku = ? AND kunci = ?', [$m['judul'], $urutan, $kini, $buku, $m['kunci']]);

                    continue;
                }

                $kunci      = $this->kunciBaru($m['judul'], $terpakai);
                $terpakai[] = $kunci;
                $this->jalankan(
                    'INSERT INTO catatan_halaman (buku, kunci, judul, isi, urutan, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$buku, $kunci, $m['judul'], '', $urutan, $kini, $kini],
                );
            }

            $this->jalankan(
                'INSERT INTO catatan_buku (buku, terakhir_diedit, updated_at) VALUES (?, ?, ?)'
                . ' ON DUPLICATE KEY UPDATE terakhir_diedit = VALUES(terakhir_diedit), updated_at = VALUES(updated_at)',
                [$buku, $terakhirDiedit, $kini],
            );

            return 'tersimpan';
        });
    }

    /**
     * Kunci alamat dari judul; huruf non-ASCII dibuang, bentrok diberi akhiran -2, -3, ...
     *
     * @param list<string> $terpakai
     */
    public static function kunciBaru(string $judul, array $terpakai): string
    {
        $dasar = strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $judul) ?: ''));
        $dasar = trim(substr(trim($dasar, '-'), 0, 50), '-');
        $dasar = $dasar === '' ? 'catatan' : $dasar;

        $kunci = $dasar;
        for ($i = 2; in_array($kunci, self::KUNCI_TERCADANG, true) || in_array($kunci, $terpakai, true); $i++) {
            $kunci = $dasar . '-' . $i;
        }

        return $kunci;
    }

    /**
     * @template T
     *
     * @param callable(): T $kerja
     *
     * @return T
     */
    private function transaksi(callable $kerja): mixed
    {
        $this->db->transBegin();

        try {
            $hasil = $kerja();

            if (! $this->db->transCommit()) {
                throw new DatabaseException('Transaksi Catatan gagal.');
            }

            return $hasil;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * @param list<int|string> $binds
     */
    private function jalankan(string $sql, array $binds): mixed
    {
        $hasil = $this->db->query($sql, $binds);

        if ($hasil === false) {
            throw new DatabaseException('Query Catatan gagal.');
        }

        return $hasil;
    }
}
