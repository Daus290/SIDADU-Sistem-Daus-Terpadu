<?php

namespace App\Commands;

use App\Libraries\ImporData;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;
use Throwable;

/**
 * Impor isi Perawatan dan Catatan dari file JSON privat.
 *
 *   php spark sidadu:impor <file.json> --tanpa-db       periksa file saja, tanpa database
 *   php spark sidadu:impor <file.json>                  pratinjau (dry-run) terhadap database, tidak menulis
 *   php spark sidadu:impor <file.json> --rinci          pratinjau beserta nilai yang akan diisi
 *   php spark sidadu:impor <file.json> --tulis --db=<nama database>
 *                                                       tulis; hanya di ENVIRONMENT=production dan bila
 *                                                       nama database cocok dengan koneksi aktual
 *
 * Nilai yang sudah ada tidak pernah ditimpa. Simpan file impor di luar folder publik dan hapus
 * setelah selesai. Perintah ini tidak menulis isi catatan ke log.
 */
class Impor extends BaseCommand
{
    protected $group       = 'SIDadu';
    protected $name        = 'sidadu:impor';
    protected $description = 'Pratinjau atau impor isi Perawatan/Catatan dari file JSON privat (tidak menimpa nilai yang ada).';
    protected $usage       = 'sidadu:impor <file.json> [--tanpa-db] [--rinci] [--tulis --db=<nama database>]';
    protected $arguments   = ['file.json' => 'File impor privat, di luar folder publik.'];
    protected $options     = [
        '--tanpa-db' => 'Hanya memeriksa file terhadap konfigurasi field.',
        '--rinci'    => 'Tampilkan nilai yang akan diisi (hanya di terminal pribadi).',
        '--tulis'    => 'Benar-benar menulis. Wajib bersama --db.',
        '--db'       => 'Nama database tujuan, harus sama dengan koneksi aktual.',
    ];

    public function run(array $params)
    {
        $jalur = $params[0] ?? null;

        if (! is_string($jalur) || $jalur === '') {
            CLI::error('Sebutkan file impor.');

            return EXIT_USAGE;
        }

        try {
            $impor = ImporData::dariFile($jalur);
        } catch (Throwable $e) {
            CLI::error($e->getMessage());

            return EXIT_ERROR;
        }

        $r = $impor->ringkas();
        CLI::write("File sah: {$r['halaman']} halaman Perawatan, {$r['field']} field berisi, {$r['catatan']} halaman Catatan.", 'green');

        if (CLI::getOption('tanpa-db') !== null) {
            $this->tinjau($r['tinjau']);

            return EXIT_SUCCESS;
        }

        $tulis = CLI::getOption('tulis') !== null;
        $db    = Database::connect();

        try {
            $aktual = $db->query('SELECT DATABASE() AS nama')->getRow()->nama ?? null;

            if ($tulis) {
                $target = CLI::getOption('db');

                if (ENVIRONMENT !== 'production') {
                    CLI::error('Penulisan hanya diizinkan dengan ENVIRONMENT=production (database hosting yang terlindungi). Tidak ada yang ditulis.');

                    return EXIT_ERROR;
                }
                if (! is_string($target) || $target === '' || $target !== $aktual || $target !== $db->getDatabase()) {
                    CLI::error('Nama database --db tidak cocok dengan koneksi aktual. Tidak ada yang ditulis.');

                    return EXIT_ERROR;
                }

                $rencana = $impor->tulis($db);
                CLI::write('Impor selesai dalam satu transaksi.', 'green');
            } else {
                $rencana = $impor->rencana($db);
                CLI::write('PRATINJAU saja: belum ada yang ditulis. Database: ' . $aktual, 'yellow');
            }
        } catch (Throwable $e) {
            CLI::error('Impor gagal, tidak ada yang berubah: ' . $e::class . ': ' . $e->getMessage());

            return EXIT_ERROR;
        }

        $this->cetak($rencana, CLI::getOption('rinci') !== null);
        $this->tinjau($r['tinjau']);

        return EXIT_SUCCESS;
    }

    /**
     * @param array<string, mixed> $rencana
     */
    private function cetak(array $rencana, bool $rinci): void
    {
        $diisi = $konflik = 0;

        CLI::newLine();
        CLI::write('Perawatan (diisi / sudah sama / konflik dipertahankan):');
        foreach ($rencana['perawatan'] as $halaman => $p) {
            $diisi   += count($p['diisi']);
            $konflik += count($p['konflik']);
            CLI::write(sprintf('  %-22s %2d / %2d / %2d%s', $halaman, count($p['diisi']), count($p['sama']), count($p['konflik']), $p['baru'] ? '  (record baru)' : ''));

            foreach ($p['konflik'] as $f) {
                CLI::write("      konflik: {$f} sudah berisi nilai lain, tidak ditimpa", 'yellow');
            }
            if ($rinci) {
                foreach ($p['diisi'] as $f => $v) {
                    CLI::write('      + ' . $f . ': ' . str_replace("\n", ' / ', mb_strimwidth($v, 0, 90, '...')));
                }
            }
        }

        CLI::newLine();
        CLI::write('Catatan:');
        foreach ($rencana['catatan'] as $kunci => $c) {
            $ket = ['buat' => 'dibuat', 'isi' => 'isi kosong diisi', 'sama' => 'sudah sama', 'konflik' => 'konflik: isi lain dipertahankan'][$c['aksi']];
            CLI::write(sprintf('  %-34s %s (%d karakter)', $kunci, $ket, mb_strlen($c['isi'])), $c['aksi'] === 'konflik' ? 'yellow' : null);
        }

        CLI::newLine();
        CLI::write("Total: {$diisi} field Perawatan diisi, {$konflik} konflik.");
    }

    /**
     * @param list<string> $tinjau
     */
    private function tinjau(array $tinjau): void
    {
        if ($tinjau === []) {
            return;
        }
        CLI::newLine();
        CLI::write('Perlu ditinjau pemilik:');
        foreach ($tinjau as $t) {
            CLI::write('  - ' . $t);
        }
    }
}
