<?php

namespace Tests\Feature;

use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Config\Akses;
use Tests\Support\AksesUjiTrait;
use Tests\Support\DatabaseUjiTrait;

/**
 * Layar "Masukkan kode", filter akses, sesi, pembatasan percobaan, dan Keluar.
 *
 * @internal
 */
final class AksesTest extends CIUnitTestCase
{
    use AksesUjiTrait;
    use DatabaseUjiTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    private const SUPRA = 'kendaraan/perawatan/supra-gtr-2019';

    private function masuk(mixed $kode): TestResponse
    {
        return $this->post('masuk', ['kode' => $kode, csrf_token() => csrf_hash()]);
    }

    private function kolomKodeKosong(string $badan): void
    {
        $this->assertMatchesRegularExpression('#<input [^>]*id="kode" name="kode" type="password" placeholder="Masukkan kode"#', $badan);
        $this->assertDoesNotMatchRegularExpression('#name="kode"[^>]*value=#', $badan);
    }

    public function testBerandaTanpaSesiHanyaLayarAkses(): void
    {
        $this->pasangHashUji();
        $hasil = $this->get('/');

        $hasil->assertOK();
        $hasil->assertSee('Masukkan kode');
        $hasil->assertSee('Buka akses');
        $badan = $hasil->getBody();
        $this->kolomKodeKosong($badan);
        // Kartu dan tautan Kendaraan tidak dikirim, tidak ada tombol Keluar.
        $this->assertStringNotContainsString('kartu-penuh-merah', $badan);
        $this->assertStringNotContainsString('/kendaraan', $badan);
        $this->assertStringNotContainsString('Keluar', $badan);
        $this->assertStringNotContainsString(self::$kodeUji, $badan);
    }

    public function testSemuaRouteTerkunciTanpaSesi(): void
    {
        $this->pasangHashUji();

        foreach (['kendaraan', 'kendaraan/perawatan', self::SUPRA, self::SUPRA . '/oli-mesin', self::SUPRA . '/rantai-gear', 'kendaraan/perawatan/beat-2023', 'kendaraan/catatan'] as $alamat) {
            $hasil = $this->get($alamat);
            $hasil->assertRedirectTo(site_url('/'));
            $this->assertStringNotContainsString('Oli', $hasil->getBody(), $alamat);
        }

        $hasil = $this->post(self::SUPRA . '/oli-mesin', ['produk' => 'x', csrf_token() => csrf_hash()]);
        $hasil->assertStatus(401);
        $hasil->assertDontSee('Data tersimpan');

        $hasil = $this->withHeaders(['Accept' => 'application/json'])
            ->post(self::SUPRA . '/metadata/terakhir-diedit', ['terakhir_diedit' => 'x', csrf_token() => csrf_hash()]);
        $hasil->assertStatus(401);
        $this->assertFalse(json_decode($hasil->response()->getBody(), true)['ok']);
        $this->withHeaders([]);

        $this->seeNumRecords(0, 'perawatan_nilai', []);
    }

    public function testKodeKosongSalahDanBenar(): void
    {
        $this->pasangHashUji();

        $hasil = $this->masuk('');
        $hasil->assertStatus(400);
        $hasil->assertSee('Masukkan kode untuk membuka akses.');
        $this->kolomKodeKosong($hasil->getBody());

        $hasil = $this->masuk(['larik']);
        $hasil->assertStatus(400);

        $hasil = $this->masuk('kode-salah');
        $hasil->assertStatus(401);
        $hasil->assertSee('Kode tidak sesuai.');
        $this->kolomKodeKosong($hasil->getBody());
        $this->assertStringNotContainsString('kode-salah', $hasil->getBody());
        $hasil->assertSessionMissing('akses');

        $hasil = $this->masuk(self::$kodeUji);
        $hasil->assertRedirectTo(site_url('/'));
        $hasil->assertSessionHas('akses');
        $this->assertTrue(session()->get('akses')['masuk'] <= time());

        // Setelah masuk: kartu Kendaraan dan Keluar tampil.
        $this->withSession(['akses' => session()->get('akses')]);
        $beranda = $this->get('/');
        $beranda->assertSee('kartu-penuh-merah');
        $beranda->assertSee('Keluar');
        $this->get(self::SUPRA . '/oli-mesin')->assertOK();
    }

    public function testHashBelumDikonfigurasiTetapTerkunci(): void
    {
        foreach (['', 'bukan-hash', '   '] as $hash) {
            config(Akses::class)->hash = $hash;

            $hasil = $this->masuk('apa saja');
            $hasil->assertStatus(503);
            $hasil->assertSee('Akses belum dikonfigurasi');
            $hasil->assertSessionMissing('akses');

            // Sesi buatan tanpa sidik yang sah tidak membuka apa pun.
            $this->withSession(['akses' => ['masuk' => time(), 'sidik' => '']]);
            $this->get('kendaraan')->assertRedirectTo(site_url('/'));
            $this->withSession([]);
        }
    }

    public function testPercobaanSalahDibatasiDanBertahanTanpaCookie(): void
    {
        $this->pasangHashUji();
        $cfg = config(Akses::class);

        for ($i = 1; $i <= $cfg->maksGagalPerIp; $i++) {
            $this->masuk('salah-' . $i)->assertStatus(401);
        }

        // Kode benar pun ditolak selama terkunci; sesi/cookie baru tidak mereset hitungan.
        $this->withSession([]);
        $hasil = $this->masuk(self::$kodeUji);
        $hasil->assertStatus(429);
        $hasil->assertSee('Terlalu banyak percobaan');
        $hasil->assertSessionMissing('akses');

        // IP asli tidak disimpan.
        $baris = $this->db->table('akses_percobaan')->get()->getResultArray();
        $this->assertCount(2, $baris);
        foreach ($baris as $b) {
            $this->assertMatchesRegularExpression('/^([0-9a-f]{64}|global)$/', $b['kunci']);
        }

        // Setelah masa kunci lewat, kode benar diterima dan hitungan IP dihapus.
        $this->db->table('akses_percobaan')->update(['kunci_sampai' => time() - 1]);
        $this->masuk(self::$kodeUji)->assertRedirectTo(site_url('/'));
        $this->seeNumRecords(1, 'akses_percobaan', ['kunci' => 'global']);
    }

    public function testBatasGlobalMenahanTebakanDariBanyakIp(): void
    {
        $this->pasangHashUji();
        $this->db->table('akses_percobaan')->insert(['kunci' => 'global', 'gagal' => 0, 'mulai' => time(), 'kunci_sampai' => time() + 600]);

        $this->masuk(self::$kodeUji)->assertStatus(429);
    }

    public function testSesiKedaluwarsaAtauKodeDigantiTidakBerlaku(): void
    {
        $this->pasangHashUji();
        $cfg = config(Akses::class);

        $this->withSession(['akses' => ['masuk' => time() - $cfg->umurDetik - 1, 'sidik' => $cfg->sidik()]]);
        $this->get('kendaraan')->assertRedirectTo(site_url('/'));

        $this->withSession(['akses' => ['masuk' => time() + 3600, 'sidik' => $cfg->sidik()]]);
        $this->get('kendaraan')->assertRedirectTo(site_url('/'));

        // Sesi sah, lalu kode diganti di server: sesi lama ditolak.
        $this->withSession(['akses' => ['masuk' => time(), 'sidik' => $cfg->sidik()]]);
        $this->get('kendaraan')->assertOK();
        $cfg->hash = password_hash('kode-baru-fiktif', PASSWORD_BCRYPT, ['cost' => 4]);
        $this->get('kendaraan')->assertRedirectTo(site_url('/'));
    }

    public function testKeluarMengakhiriSesiDanButuhCsrf(): void
    {
        $this->bukaAksesUji();

        try {
            $this->post('keluar', []);
            $this->fail('Keluar tanpa token CSRF seharusnya ditolak.');
        } catch (SecurityException) {
            $this->addToAssertionCount(1);
        }

        $hasil = $this->post('keluar', [csrf_token() => csrf_hash()]);
        $hasil->assertRedirectTo(site_url('/'));
        $hasil->assertSessionMissing('akses');
    }

    public function testMasukButuhCsrf(): void
    {
        $this->pasangHashUji();
        $this->expectException(SecurityException::class);
        $this->post('masuk', ['kode' => self::$kodeUji]);
    }

    public function testHstsHanyaPadaHttps(): void
    {
        $this->pasangHashUji();
        $this->assertSame('', $this->get('/')->response()->getHeaderLine('Strict-Transport-Security'));

        service('superglobals')->setServer('HTTPS', 'on');
        $this->assertSame('max-age=31536000', $this->get('/')->response()->getHeaderLine('Strict-Transport-Security'));
        service('superglobals')->setServer('HTTPS', '');
    }

    public function testResponsTidakDisimpanCache(): void
    {
        $this->bukaAksesUji();

        foreach (['/', self::SUPRA] as $alamat) {
            $r = $this->get($alamat)->response();
            $this->assertStringContainsString('no-store', $r->getHeaderLine('Cache-Control'), $alamat);
            $this->assertStringContainsString('private', $r->getHeaderLine('Cache-Control'), $alamat);
            $this->assertSame('no-cache', $r->getHeaderLine('X-LiteSpeed-Cache-Control'), $alamat);
        }
    }
}
