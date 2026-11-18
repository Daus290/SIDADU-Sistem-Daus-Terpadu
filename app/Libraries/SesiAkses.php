<?php

namespace App\Libraries;

use Config\Akses;

/**
 * Status akses di sesi server. Sesi hanya berisi waktu masuk dan sidik hash kode;
 * masa berlaku dan kecocokan sidik diperiksa di server setiap request.
 */
final class SesiAkses
{
    private const KUNCI = 'akses';

    public static function aktif(): bool
    {
        $cfg   = config(Akses::class);
        $sidik = $cfg->sidik();
        $data  = session()->get(self::KUNCI);

        $sah = $sidik !== null
            && is_array($data)
            && is_int($data['masuk'] ?? null)
            && is_string($data['sidik'] ?? null)
            && hash_equals($sidik, $data['sidik'])
            && time() - $data['masuk'] < $cfg->umurDetik
            && $data['masuk'] <= time();

        if (! $sah && $data !== null) {
            // Kedaluwarsa atau kode sudah diganti: sesi lama tidak boleh dipakai lagi.
            self::akhiri();
        }

        return $sah;
    }

    /**
     * Dipanggil setelah kode benar. ID sesi diganti agar sesi lama (sebelum masuk) tidak bisa dipakai.
     */
    public static function mulai(): void
    {
        $sesi = session();
        $sesi->regenerate(true);
        $sesi->set(self::KUNCI, ['masuk' => time(), 'sidik' => config(Akses::class)->sidik()]);
    }

    public static function akhiri(): void
    {
        $sesi = session();
        $sesi->remove(self::KUNCI);
        $sesi->regenerate(true);
    }
}
