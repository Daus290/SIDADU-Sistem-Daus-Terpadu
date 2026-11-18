<?php

namespace Tests\Support;

use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;

/**
 * Pengganti DatabaseTestTrait untuk tes SIDadu: memastikan koneksi grup tes benar-benar
 * menuju `sidadu_test` SEBELUM migration, regress (reset), atau seeding dijalankan.
 *
 * CIUnitTestCase::setUp() memanggil setUpDatabase(); versi bawaan langsung menjalankan
 * loadDependencies -> setUpMigrate (regress bila $refresh) -> setUpSeed. Method itu
 * dibungkus di sini sehingga pemeriksaan selalu berjalan lebih dulu.
 */
trait DatabaseUjiTrait
{
    use DatabaseTestTrait {
        setUpDatabase as private setUpDatabaseBawaan;
        tearDownDatabase as private tearDownDatabaseBawaan;
    }

    /** Satu-satunya database yang boleh direset oleh tes. */
    private static string $databaseUji = 'sidadu_test';

    /** true hanya setelah pemeriksaan lulus; teardown tidak menghapus apa pun bila false. */
    private bool $databaseUjiTerperiksa = false;

    protected function setUpDatabase(): void
    {
        $this->pastikanDatabaseUji();
        $this->databaseUjiTerperiksa = true;

        $this->setUpDatabaseBawaan();
    }

    protected function tearDownDatabase(): void
    {
        // Teardown bawaan menghapus baris dari insert cache; lewati bila setup dihentikan pengaman.
        if ($this->databaseUjiTerperiksa) {
            $this->tearDownDatabaseBawaan();
        }
    }

    /**
     * Hanya membaca konfigurasi dan menjalankan SELECT DATABASE(); tidak mengubah tabel.
     */
    private function pastikanDatabaseUji(): void
    {
        $henti = static fn (string $alasan) => self::fail(
            "Tes database dihentikan sebelum migration/reset: {$alasan}. "
            . 'Periksa database.tests.* di .env dan grup $tests di app/Config/Database.php.',
        );

        if (ENVIRONMENT !== 'testing') {
            $henti('ENVIRONMENT bukan testing');
        }

        $grup = is_string($this->DBGroup) ? (config(Database::class)->{$this->DBGroup} ?? null) : null;

        if (! is_array($grup)) {
            $henti('grup koneksi tes harus berupa nama grup konfigurasi');
        }

        // DSN dapat menimpa nama database; grup tes tidak boleh memakainya.
        if (($grup['DSN'] ?? '') !== '') {
            $henti('grup "' . $this->DBGroup . '" memakai DSN');
        }

        if (($grup['database'] ?? null) !== self::$databaseUji) {
            $henti('grup "' . $this->DBGroup . '" tidak menunjuk ' . self::$databaseUji);
        }

        $db = $this->db ?? Database::connect($this->DBGroup);

        $baris = $db->query('SELECT DATABASE() AS nama');
        $aktual = $baris === false ? null : ($baris->getRow()->nama ?? null);

        if ($aktual !== self::$databaseUji || $db->getDatabase() !== self::$databaseUji) {
            $henti('koneksi aktual menuju "' . ($aktual ?? '?') . '", bukan ' . self::$databaseUji);
        }

        $this->db = $db;
    }
}
