<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Support\DatabaseUjiTrait;

/**
 * Membuktikan pengaman DatabaseUjiTrait berjalan sebelum migration/regress, tanpa
 * menyentuh database sungguhan: koneksi dan runner migration diganti spy yang
 * mencatat urutan panggilan.
 *
 * @internal
 */
final class PengamanDatabaseUjiTest extends CIUnitTestCase
{
    /** @var list<string> */
    private array $catatan = [];

    /**
     * Kelas uji tiruan yang memakai trait, dengan koneksi dan migration palsu.
     */
    private function tiruan(string $databaseAktual): CIUnitTestCase
    {
        $catat = function (string $peristiwa): void {
            $this->catatan[] = $peristiwa;
        };

        $db = new class ($databaseAktual, $catat) {
            public function __construct(private string $nama, private \Closure $catat)
            {
            }

            public function query(string $sql): object
            {
                ($this->catat)('periksa: ' . $sql);

                return new class ($this->nama) {
                    public function __construct(private string $nama)
                    {
                    }

                    public function getRow(): object
                    {
                        return (object) ['nama' => $this->nama];
                    }
                };
            }

            public function getDatabase(): string
            {
                return $this->nama;
            }

            public function table(string $tabel): never
            {
                ($this->catat)('hapus: ' . $tabel);

                throw new \LogicException('Teardown tidak boleh menghapus data.');
            }
        };

        $migrasi = new class ($catat) {
            public function __construct(private \Closure $catat)
            {
            }

            public function __call(string $method, array $argumen): static
            {
                ($this->catat)('migrasi: ' . $method);

                return $this;
            }
        };

        return new class ('tiruan', $db, $migrasi) extends CIUnitTestCase {
            use DatabaseUjiTrait;

            protected $refresh = true;

            public function __construct(string $nama, object $db, object $migrasi)
            {
                parent::__construct($nama);
                $this->db          = $db;
                $this->migrations  = $migrasi;
                $this->insertCache = [['perawatan_nilai', ['id' => 1]]];
            }

            public function jalankanSetUp(): void
            {
                $this->setUpDatabase();
            }

            public function jalankanTearDown(): void
            {
                $this->tearDownDatabase();
            }
        };
    }

    /**
     * @param callable(): void $langkah
     */
    private function harusGagal(callable $langkah, string $pesan): void
    {
        try {
            $langkah();
            $this->fail('Pengaman seharusnya menghentikan setup.');
        } catch (AssertionFailedError $e) {
            $this->assertStringContainsString($pesan, $e->getMessage());
        }
    }

    public function testPemeriksaanBerjalanSebelumRegressDanMigrate(): void
    {
        $tiruan = $this->tiruan('sidadu_test');
        $tiruan->jalankanSetUp();

        $this->assertSame('periksa: SELECT DATABASE() AS nama', $this->catatan[0]);
        $this->assertContains('migrasi: regress', $this->catatan);
        $this->assertGreaterThan(0, array_search('migrasi: regress', $this->catatan, true));
    }

    public function testKonfigurasiMenunjukDatabaseLainDihentikanTanpaMenyentuhDatabase(): void
    {
        $config = config(Database::class);
        $asli   = $config->tests;
        $config->tests['database'] = 'sidadu';

        try {
            $tiruan = $this->tiruan('sidadu');
            $this->harusGagal($tiruan->jalankanSetUp(...), 'tidak menunjuk sidadu_test');
            $tiruan->jalankanTearDown();
        } finally {
            $config->tests = $asli;
        }

        // Tidak ada query, regress, migrate, maupun penghapusan teardown.
        $this->assertSame([], $this->catatan);
    }

    public function testDsnDitolak(): void
    {
        $config = config(Database::class);
        $asli   = $config->tests;
        $config->tests['DSN'] = 'MySQLi://u:p@localhost:3306/sidadu';

        try {
            $tiruan = $this->tiruan('sidadu_test');
            $this->harusGagal($tiruan->jalankanSetUp(...), 'memakai DSN');
            $tiruan->jalankanTearDown();
        } finally {
            $config->tests = $asli;
        }

        $this->assertSame([], $this->catatan);
    }

    public function testKoneksiAktualBerbedaDihentikanSebelumRegress(): void
    {
        $tiruan = $this->tiruan('db_umkm');

        $this->harusGagal($tiruan->jalankanSetUp(...), 'koneksi aktual menuju "db_umkm"');
        $tiruan->jalankanTearDown();

        // Hanya pemeriksaan baca saja yang sempat berjalan.
        $this->assertSame(['periksa: SELECT DATABASE() AS nama'], $this->catatan);
    }
}
