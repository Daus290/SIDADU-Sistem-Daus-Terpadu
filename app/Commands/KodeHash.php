<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Membuat hash kode akses tanpa menampilkan kode di layar, argumen perintah, riwayat shell, atau log.
 *
 *   php spark sidadu:kode-hash                  cetak baris akses.hash untuk ditempel ke .env privat
 *   php spark sidadu:kode-hash --env /jalur/.env  tulis langsung ke file .env privat itu
 *
 * Kode diketik di prompt tersembunyi (Linux: stty -echo, Windows: Read-Host -AsSecureString)
 * dan diminta dua kali. Bila input bukan terminal (misalnya disalurkan dari pengelola sandi),
 * satu baris dibaca dari STDIN.
 */
class KodeHash extends BaseCommand
{
    protected $group       = 'SIDadu';
    protected $name        = 'sidadu:kode-hash';
    protected $description = 'Membuat hash kode akses (input tersembunyi). Kode tidak disimpan.';
    protected $usage       = 'sidadu:kode-hash [--env <jalur file .env privat>]';
    protected $options     = ['--env' => 'Tulis/ganti baris akses.hash di file .env ini (harus sudah ada, di luar folder publik).'];

    public function run(array $params)
    {
        $env = $params['env'] ?? CLI::getOption('env');

        if ($env !== null && (! is_string($env) || ! is_file($env) || ! is_writable($env))) {
            CLI::error('File .env tidak ditemukan atau tidak bisa ditulis.');

            return EXIT_ERROR;
        }

        if ($this->terminal()) {
            $kode  = $this->bacaTersembunyi('Kode akses: ');
            $ulang = $this->bacaTersembunyi('Ulangi kode: ');

            if ($kode === null || $ulang === null) {
                CLI::error('Input tersembunyi tidak tersedia di terminal ini. Coba di cPanel Terminal atau PowerShell.');

                return EXIT_ERROR;
            }

            if (! hash_equals($kode, $ulang)) {
                CLI::error('Kedua kode tidak sama. Tidak ada yang ditulis.');

                return EXIT_ERROR;
            }
        } else {
            $kode = rtrim((string) fgets(STDIN), "\r\n");
        }

        if ($kode === '') {
            CLI::error('Kode kosong. Tidak ada yang ditulis.');

            return EXIT_ERROR;
        }

        $baris = "akses.hash = '" . password_hash($kode, PASSWORD_DEFAULT) . "'";
        $kode  = $ulang = '';

        if ($env === null) {
            CLI::write('Tempel baris berikut ke .env privat di server (bukan ke Git):');
            CLI::write($baris);

            return EXIT_SUCCESS;
        }

        $isi = (string) file_get_contents($env);
        $isi = preg_match('/^[ \t]*akses\.hash[ \t]*=.*$/m', $isi) === 1
            ? preg_replace_callback('/^[ \t]*akses\.hash[ \t]*=.*$/m', static fn (): string => $baris, $isi, 1)
            : rtrim($isi, "\r\n") . "\n\n# Hash kode akses (sidadu:kode-hash). Kode aslinya tidak disimpan.\n" . $baris . "\n";

        if (file_put_contents($env, $isi, LOCK_EX) === false) {
            CLI::error('Gagal menulis file .env.');

            return EXIT_ERROR;
        }

        CLI::write('Hash kode tersimpan di .env. Sesi yang memakai kode lama otomatis tidak berlaku.', 'green');

        return EXIT_SUCCESS;
    }

    private function terminal(): bool
    {
        if (function_exists('stream_isatty')) {
            return stream_isatty(STDIN);
        }

        return function_exists('posix_isatty') && posix_isatty(STDIN);
    }

    private function bacaTersembunyi(string $prompt): ?string
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            return $this->bacaWindows($prompt);
        }

        $asal = shell_exec('stty -g 2>/dev/null');

        if (! is_string($asal) || trim($asal) === '') {
            return null;
        }

        fwrite(STDOUT, $prompt);
        shell_exec('stty -echo');

        try {
            $nilai = fgets(STDIN);
        } finally {
            shell_exec('stty ' . escapeshellarg(trim($asal)));
            fwrite(STDOUT, PHP_EOL);
        }

        return $nilai === false ? null : rtrim($nilai, "\r\n");
    }

    /**
     * PowerShell menampilkan prompt dengan karakter tersamar; hasilnya hanya lewat pipa ke proses ini.
     */
    private function bacaWindows(string $prompt): ?string
    {
        $skrip = '[Console]::OutputEncoding=[Text.Encoding]::UTF8;'
            . '$s=Read-Host -AsSecureString ' . "'" . str_replace("'", "''", rtrim($prompt, ': ')) . "';"
            . '$b=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($s);'
            . 'try{[Console]::Out.Write([Runtime.InteropServices.Marshal]::PtrToStringBSTR($b))}'
            . 'finally{[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b)}';

        $proses = proc_open(
            ['powershell', '-NoProfile', '-Command', $skrip],
            [0 => STDIN, 1 => ['pipe', 'w'], 2 => STDERR],
            $pipa,
        );

        if (! is_resource($proses)) {
            return null;
        }

        $nilai = stream_get_contents($pipa[1]);
        fclose($pipa[1]);

        return proc_close($proses) === 0 && is_string($nilai) ? $nilai : null;
    }
}
