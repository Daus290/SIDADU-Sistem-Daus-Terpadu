<?php

namespace App\Libraries;

use App\Controllers\Catatan;
use App\Models\CatatanModel;
use App\Models\PerawatanNilaiModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use Config\Perawatan;
use InvalidArgumentException;
use Throwable;

/**
 * Impor isi Perawatan dan Catatan dari file JSON privat (bukan bagian Git), dipakai oleh
 * `php spark sidadu:impor`.
 *
 * Aturan:
 * - Field Perawatan hanya diisi bila belum ada atau masih kosong. Nilai yang sudah diisi tidak
 *   ditimpa; bila berbeda dari sumber dicatat sebagai konflik untuk ditinjau.
 * - Halaman Catatan dicocokkan lewat kunci stabil: dibuat bila belum ada, isinya diisi bila
 *   kosong, selain itu dipertahankan (konflik bila berbeda). Judul yang ada tidak diubah.
 * - "Terakhir diedit" tidak pernah diisi oleh impor.
 * - Semua penulisan dalam satu transaksi; impor ulang tidak menggandakan apa pun.
 *
 * Format file:
 * {
 *   "versi": 1,
 *   "kendaraan": "supra-gtr-2019",
 *   "perawatan": { "<halaman>": { "<field>": "<teks>" } },
 *   "catatan": { "buku": "kendaraan", "halaman": [ { "kunci": "...", "judul": "...", "isi": "..." } ] },
 *   "tinjau": [ "keterangan untuk ditinjau pemilik" ]
 * }
 */
final class ImporData
{
    /** @var array<string, mixed> */
    private array $data;

    /**
     * @param array<string, mixed> $data hasil json_decode(..., true)
     *
     * @throws InvalidArgumentException bila file tidak sesuai konfigurasi field
     */
    public function __construct(array $data)
    {
        $this->data = $data;
        $this->periksa();
    }

    public static function dariFile(string $jalur): self
    {
        $isi = @file_get_contents($jalur);

        if ($isi === false) {
            // spark berpindah ke folder public/, jadi jalur relatif tidak dapat dipakai.
            throw new InvalidArgumentException('File impor tidak dapat dibaca. Gunakan jalur lengkap, misalnya /home/<user>/sidadu_privat/impor.json.');
        }

        $data = json_decode($isi, true, 16, JSON_THROW_ON_ERROR);

        if (! is_array($data)) {
            throw new InvalidArgumentException('File impor bukan objek JSON.');
        }

        return new self($data);
    }

    /**
     * Ringkasan isi file tanpa database.
     *
     * @return array{halaman: int, field: int, catatan: int, tinjau: list<string>}
     */
    public function ringkas(): array
    {
        $field = 0;
        foreach ($this->data['perawatan'] as $nilai) {
            $field += count(array_filter($nilai, static fn (string $v): bool => $v !== ''));
        }

        return [
            'halaman' => count($this->data['perawatan']),
            'field'   => $field,
            'catatan' => count($this->data['catatan']['halaman']),
            'tinjau'  => $this->data['tinjau'],
        ];
    }

    /**
     * Rencana impor terhadap isi database saat ini. Bila $kunci = true, baris yang dibaca dikunci
     * (dipakai di dalam transaksi tulis).
     *
     * @return array{perawatan: array<string, array{diisi: array<string, string>, sama: list<string>, konflik: list<string>, baru: bool}>,
     *               catatan: array<string, array{aksi: 'buat'|'isi'|'sama'|'konflik', judul: string, isi: string}>}
     */
    public function rencana(BaseConnection $db, bool $kunci = false): array
    {
        $kendaraan = $this->data['kendaraan'];
        $kunciSql  = $kunci ? ' FOR UPDATE' : '';
        $hasil     = ['perawatan' => [], 'catatan' => []];

        foreach ($this->data['perawatan'] as $halaman => $sumber) {
            $baris = $this->query($db, 'SELECT nilai FROM perawatan_nilai WHERE kendaraan = ? AND halaman = ?' . $kunciSql, [$kendaraan, $halaman])->getRow();
            $lama  = $baris === null ? [] : PerawatanNilaiModel::urai($baris->nilai);
            $r     = ['diisi' => [], 'sama' => [], 'konflik' => [], 'baru' => $baris === null];

            foreach ($sumber as $field => $nilai) {
                if ($nilai === '') {
                    continue;
                }
                $ada = $lama[$field] ?? '';
                if ($ada === '') {
                    $r['diisi'][$field] = $nilai;
                } elseif ($ada === $nilai) {
                    $r['sama'][] = $field;
                } else {
                    $r['konflik'][] = $field;
                }
            }

            $hasil['perawatan'][$halaman] = $r;
        }

        $buku = $this->data['catatan']['buku'];
        foreach ($this->data['catatan']['halaman'] as $h) {
            $baris = $this->query($db, 'SELECT isi FROM catatan_halaman WHERE buku = ? AND kunci = ?' . $kunciSql, [$buku, $h['kunci']])->getRow();
            $aksi  = match (true) {
                $baris === null           => 'buat',
                (string) $baris->isi === '' => 'isi',
                $baris->isi === $h['isi'] => 'sama',
                default                   => 'konflik',
            };
            $hasil['catatan'][$h['kunci']] = ['aksi' => $aksi, 'judul' => $h['judul'], 'isi' => $h['isi']];
        }

        return $hasil;
    }

    /**
     * Menulis rencana dalam satu transaksi. Mengembalikan rencana yang benar-benar diterapkan.
     *
     * @return array<string, mixed>
     */
    public function tulis(BaseConnection $db): array
    {
        $db->transBegin();

        try {
            $rencana   = $this->rencana($db, true);
            $kendaraan = $this->data['kendaraan'];
            $kini      = date('Y-m-d H:i:s');

            foreach ($rencana['perawatan'] as $halaman => $r) {
                if ($r['diisi'] === []) {
                    continue;
                }
                $baris = $this->query($db, 'SELECT nilai FROM perawatan_nilai WHERE kendaraan = ? AND halaman = ? FOR UPDATE', [$kendaraan, $halaman])->getRow();
                $lama  = $baris === null ? [] : PerawatanNilaiModel::urai($baris->nilai);
                $json  = json_encode(array_replace($lama, $r['diisi']), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT);

                $this->query(
                    $db,
                    'INSERT INTO perawatan_nilai (kendaraan, halaman, nilai, created_at, updated_at) VALUES (?, ?, ?, ?, ?)'
                    . ' ON DUPLICATE KEY UPDATE nilai = VALUES(nilai), updated_at = VALUES(updated_at)',
                    [$kendaraan, $halaman, $json, $kini, $kini],
                );
            }

            $buku   = $this->data['catatan']['buku'];
            $urutan = (int) ($this->query($db, 'SELECT COALESCE(MAX(urutan) + 1, 0) AS u FROM catatan_halaman WHERE buku = ?', [$buku])->getRow()->u ?? 0);

            foreach ($rencana['catatan'] as $kunci => $c) {
                if ($c['aksi'] === 'buat') {
                    $this->query(
                        $db,
                        'INSERT INTO catatan_halaman (buku, kunci, judul, isi, urutan, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                        [$buku, $kunci, $c['judul'], $c['isi'], $urutan++, $kini, $kini],
                    );
                } elseif ($c['aksi'] === 'isi') {
                    $this->query($db, 'UPDATE catatan_halaman SET isi = ?, updated_at = ? WHERE buku = ? AND kunci = ? AND isi = ?', [$c['isi'], $kini, $buku, $kunci, '']);
                }
            }

            if (! $db->transCommit()) {
                throw new DatabaseException('Transaksi impor gagal.');
            }

            return $rencana;
        } catch (Throwable $e) {
            $db->transRollback();

            throw $e;
        }
    }

    /**
     * Struktur file harus cocok dengan field yang benar-benar ada di app/Config/Perawatan.php.
     */
    private function periksa(): void
    {
        $d   = $this->data;
        $cfg = config(Perawatan::class);
        $tolak = static function (string $pesan): never {
            throw new InvalidArgumentException('File impor tidak sah: ' . $pesan);
        };

        if (($d['versi'] ?? null) !== 1) {
            $tolak('versi harus 1');
        }
        $kendaraan = $d['kendaraan'] ?? null;
        if (! is_string($kendaraan) || ! isset($cfg->halaman[$kendaraan])) {
            $tolak('kendaraan tidak dikenal');
        }
        if (! is_array($d['perawatan'] ?? null) || array_is_list($d['perawatan']) && $d['perawatan'] !== []) {
            $tolak('perawatan harus objek halaman');
        }

        foreach ($d['perawatan'] as $halaman => $nilai) {
            $field = $cfg->halaman[$kendaraan][$halaman]['field'] ?? null;
            if ($field === null) {
                $tolak("halaman {$halaman} tidak ada di konfigurasi");
            }
            if (! is_array($nilai)) {
                $tolak("isi halaman {$halaman} harus objek");
            }
            $kunciLama = $cfg->kunciLama($kendaraan, $halaman);
            foreach ($nilai as $k => $v) {
                $f = $field[$k] ?? $kunciLama[$k] ?? null;
                if ($f === null) {
                    $tolak("field {$halaman}.{$k} tidak ada di konfigurasi");
                }
                if (! is_string($v) || ! mb_check_encoding($v, 'UTF-8')) {
                    $tolak("nilai {$halaman}.{$k} harus teks UTF-8");
                }
                $area = ($f['tipe'] ?? 'teks') === 'area';
                if (! $area && preg_match('/[\r\n]/', $v) === 1) {
                    $tolak("field satu baris {$halaman}.{$k} berisi baris baru");
                }
                if (mb_strlen($v) > $cfg->batas($f)) {
                    $tolak("nilai {$halaman}.{$k} terlalu panjang");
                }
            }
        }

        $c = $d['catatan'] ?? null;
        if (! is_array($c) || ! is_string($c['buku'] ?? null) || preg_match('/^[a-z][a-z0-9-]{0,49}$/', $c['buku']) !== 1 || ! is_array($c['halaman'] ?? null) || ! array_is_list($c['halaman'])) {
            $tolak('catatan harus berisi buku dan daftar halaman');
        }
        $kunciDipakai = [];
        foreach ($c['halaman'] as $i => $h) {
            if (! is_array($h) || array_keys($h) !== ['kunci', 'judul', 'isi']) {
                $tolak("catatan #{$i} harus berisi kunci, judul, isi");
            }
            if (! is_string($h['kunci']) || strlen($h['kunci']) > 64 || preg_match(CatatanModel::POLA_KUNCI, $h['kunci']) !== 1 || in_array($h['kunci'], $kunciDipakai, true)) {
                $tolak("kunci catatan #{$i} tidak sah atau ganda");
            }
            if (! is_string($h['judul']) || trim($h['judul']) === '' || mb_strlen($h['judul']) > Catatan::PANJANG_JUDUL || preg_match('/[\r\n]/', $h['judul']) === 1) {
                $tolak("judul catatan #{$i} tidak sah");
            }
            if (! is_string($h['isi']) || ! mb_check_encoding($h['isi'], 'UTF-8') || str_contains($h['isi'], "\r") || mb_strlen($h['isi']) > Catatan::PANJANG_ISI) {
                $tolak("isi catatan #{$i} tidak sah");
            }
            $kunciDipakai[] = $h['kunci'];
        }

        if (! is_array($d['tinjau'] ?? null) || ! array_is_list($d['tinjau']) || array_filter($d['tinjau'], static fn ($t): bool => ! is_string($t)) !== []) {
            $tolak('tinjau harus daftar teks');
        }
    }

    /**
     * @param list<int|string> $binds
     */
    private function query(BaseConnection $db, string $sql, array $binds): mixed
    {
        $hasil = $db->query($sql, $binds);

        if ($hasil === false) {
            throw new DatabaseException('Query impor gagal.');
        }

        return $hasil;
    }
}
