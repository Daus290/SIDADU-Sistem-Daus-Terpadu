<?php

namespace App\Controllers;

use App\Libraries\SesiAkses;
use App\Models\AksesPercobaanModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Akses as AksesConfig;
use Throwable;

/**
 * Layar "Masukkan kode" di beranda, POST /masuk, dan POST /keluar.
 * Kode diperiksa di server dengan password_verify() terhadap hash di .env; kode tidak pernah
 * disimpan, dicatat di log, atau dikirim kembali ke browser.
 */
class Akses extends BaseController
{
    public function masuk(): RedirectResponse|ResponseInterface
    {
        $cfg  = config(AksesConfig::class);
        $hash = $cfg->hashSah();

        if ($hash === null) {
            return $this->layar('Akses belum dikonfigurasi di server.', 503);
        }

        $kode = $this->request->getPost('kode');
        $ip   = $this->request->getIPAddress();
        $kini = time();
        $batas = model(AksesPercobaanModel::class);

        try {
            $sisa = $batas->sisaKunci($ip, $kini);
        } catch (Throwable $e) {
            $this->catat($e);

            return $this->layar('Akses tidak dapat diperiksa saat ini. Coba lagi beberapa saat lagi.', 503);
        }

        if ($sisa > 0) {
            return $this->layar('Terlalu banyak percobaan. Coba lagi dalam ' . (int) ceil($sisa / 60) . ' menit.', 429);
        }

        if (! is_string($kode) || $kode === '') {
            return $this->layar('Masukkan kode untuk membuka akses.', 400);
        }

        if (! password_verify($kode, $hash)) {
            try {
                $batas->catatGagal($ip, $kini);
            } catch (Throwable $e) {
                $this->catat($e);

                return $this->layar('Akses tidak dapat diperiksa saat ini. Coba lagi beberapa saat lagi.', 503);
            }

            return $this->layar('Kode tidak sesuai.', 401);
        }

        try {
            $batas->bersihkan($ip);
        } catch (Throwable $e) {
            // Kode benar; hitungan lama akan kedaluwarsa sendiri.
            $this->catat($e);
        }

        SesiAkses::mulai();

        return redirect()->to(site_url('/'));
    }

    public function keluar(): RedirectResponse
    {
        SesiAkses::akhiri();

        return redirect()->to(site_url('/'));
    }

    /**
     * Layar akses tanpa kartu atau data. Kolom kode selalu kosong.
     */
    private function layar(?string $pesan, int $status): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setBody(view('akses/layar', ['judul' => 'SIDadu', 'pesan' => $pesan]));
    }

    private function catat(Throwable $e): void
    {
        log_message('error', 'Pemeriksaan akses gagal: {kelas}: {pesan}', ['kelas' => $e::class, 'pesan' => $e->getMessage()]);
    }
}
