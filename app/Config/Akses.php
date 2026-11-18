<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Akses SIDadu dengan satu kode.
 *
 * Hanya hash kode yang disimpan, di .env privat (di luar folder publik):
 *     akses.hash = '$2y$...'
 * Buat hash dengan `php spark sidadu:kode-hash` (input tersembunyi). Tidak ada kode bawaan:
 * bila hash kosong atau tidak sah, akses tetap terkunci.
 */
class Akses extends BaseConfig
{
    /** Hash dari password_hash(); diisi lewat .env (akses.hash). */
    public string $hash = '';

    /** Masa berlaku akses di satu perangkat, dihitung dari saat kode dimasukkan. */
    public int $umurDetik = 30 * 24 * 3600;

    /** Pembatasan percobaan salah per alamat IP. */
    public int $maksGagalPerIp = 5;

    /** Pembatasan percobaan salah dari semua alamat, agar tebakan dari banyak IP tetap tertahan. */
    public int $maksGagalGlobal = 30;

    /** Jendela penghitungan percobaan salah. */
    public int $jendelaDetik = 15 * 60;

    /** Lama penguncian setelah batas tercapai. */
    public int $kunciDetik = 15 * 60;

    /**
     * Hash yang bisa dipakai password_verify(); null bila belum dikonfigurasi.
     */
    public function hashSah(): ?string
    {
        $hash = trim($this->hash);

        if ($hash === '' || password_get_info($hash)['algo'] === null) {
            return null;
        }

        return $hash;
    }

    /**
     * Penanda versi hash. Disimpan di sesi; bila kode diganti, sesi lama otomatis tidak berlaku.
     */
    public function sidik(): ?string
    {
        $hash = $this->hashSah();

        return $hash === null ? null : substr(hash('sha256', $hash), 0, 24);
    }
}
