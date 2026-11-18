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
        $hasil->assertSee('Beat');
        $hasil->assertSee('Agya');
        $hasil->assertSee('Kembali ke Kategori');
        // Kartu Supra GTR menuju dashboard Ringkasan (diuji di PerawatanTest).
        $this->assertMatchesRegularExpression('#href="[^"]*/kendaraan/perawatan/supra-gtr-2019"#', $hasil->getBody());
    }

    // Supra GTR sudah punya dashboard; Beat dan Agya masih jujur belum tersedia. Catatan diuji di CatatanTest.
    public function testDashboardBelumTersediaJujur(): void
    {
        foreach (['kendaraan/perawatan/beat-2023', 'kendaraan/perawatan/agya-2021'] as $alamat) {
            $hasil = $this->get($alamat);
            $hasil->assertOK();
            $hasil->assertSee('Halaman ini belum tersedia.');
        }
    }

    public function testKendaraanTidakDikenalMenghasilkan404(): void
    {
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->get('kendaraan/perawatan/tidak-ada');
    }
}
