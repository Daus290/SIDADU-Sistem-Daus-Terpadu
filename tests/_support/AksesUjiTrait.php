<?php

namespace Tests\Support;

use Config\Akses;

/**
 * Membuka akses untuk tes fitur: hash kode fiktif di konfigurasi dan sesi yang sudah masuk.
 * Factories di-reset setiap tes, sehingga hash ini tidak bocor ke tes lain.
 */
trait AksesUjiTrait
{
    protected static string $kodeUji = 'kode-uji-fiktif';

    protected function pasangHashUji(): void
    {
        config(Akses::class)->hash = password_hash(self::$kodeUji, PASSWORD_BCRYPT, ['cost' => 4]);
    }

    protected function bukaAksesUji(): void
    {
        $this->pasangHashUji();
        $this->withSession(['akses' => ['masuk' => time(), 'sidik' => config(Akses::class)->sidik()]]);
    }
}
