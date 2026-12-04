<?php

namespace Tests\Feature;

use Tests\Support\AksesUjiTrait;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Memastikan halaman tahap pertama dapat dibuka dan tautannya benar.
 *
 * @internal
 */
final class HalamanTest extends CIUnitTestCase
{
    use AksesUjiTrait;
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bukaAksesUji();
    }

    public function testBerandaMenampilkanKartuKendaraan(): void
    {
        $hasil = $this->get('/');

        $hasil->assertOK();
        $hasil->assertSee('SIDADU');
        $hasil->assertSee('Sistem Daus Terpadu');
        $hasil->assertSee('Kendaraan');
        $hasil->assertSee('Dibuat oleh Daus');
        $this->assertMatchesRegularExpression('#href="[^"]*/kendaraan"#', $hasil->getBody());
    }

    public function testKategoriKendaraan(): void
    {
        $hasil = $this->get('kendaraan');

        $hasil->assertOK();
        $hasil->assertSee('Perawatan');
        $hasil->assertSee('Catatan');
        $hasil->assertSee('Kembali ke Beranda');
    }

    public function testPilihanKendaraanPerawatan(): void
    {
        $hasil = $this->get('kendaraan/perawatan');

        $hasil->assertOK();
        $hasil->assertSee('Supra GTR');
        $hasil->assertDontSee('Beat');
        $hasil->assertDontSee('Agya');
        $hasil->assertSee('Kembali ke Kategori');
        $hasil->assertSee('Dibuat oleh Daus');
        $hasil->assertSee('Keluar');
        // Hanya satu kartu (Supra GTR) yang dirender, tetap di dalam wadah terpusat .daftar-kartu.
        $this->assertSame(1, substr_count($hasil->getBody(), 'class="kartu '));
        // Kartu Supra GTR menuju dashboard Ringkasan (diuji di PerawatanTest).
        $this->assertMatchesRegularExpression('#href="[^"]*/kendaraan/perawatan/supra-gtr-2019"#', $hasil->getBody());
    }

    public function testKendaraanTidakDikenalMenghasilkan404(): void
    {
        foreach (['kendaraan/perawatan/tidak-ada', 'kendaraan/perawatan/beat-2023', 'kendaraan/perawatan/agya-2021'] as $alamat) {
            try {
                $this->get($alamat);
                $this->fail("{$alamat} seharusnya 404.");
            } catch (\CodeIgniter\Exceptions\PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
