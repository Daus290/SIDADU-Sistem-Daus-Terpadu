<?php

namespace App\Controllers;

use App\Libraries\SesiAkses;

class Home extends BaseController
{
    /**
     * Sebelum kode dimasukkan, beranda hanya berisi layar akses; kartu Kendaraan tidak dikirim.
     */
    public function index(): string
    {
        if (! SesiAkses::aktif()) {
            // Di produksi, token CSRF kedaluwarsa dialihkan kembali ke beranda dengan flash "error".
            $pesan = session()->getFlashdata('error') !== null ? 'Halaman sudah terlalu lama dibuka. Masukkan kode lagi.' : null;

            return view('akses/layar', ['judul' => 'SIDadu', 'pesan' => $pesan]);
        }

        return view('home', ['judul' => 'SIDadu']);
    }
}
