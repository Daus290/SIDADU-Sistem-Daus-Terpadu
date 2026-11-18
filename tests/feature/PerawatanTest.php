<?php

namespace Tests\Feature;

use Tests\Support\AksesUjiTrait;
use App\Models\PerawatanNilaiModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Config\Database;
use Config\Perawatan;
use Tests\Support\DatabaseUjiTrait;

/**
 * Dashboard Perawatan Supra GTR dan penyimpanan nilainya.
 * Memakai database uji `sidadu_test` (grup "tests"); tabel dibuat ulang tiap tes.
 * DatabaseUjiTrait menghentikan tes sebelum reset bila koneksi bukan ke `sidadu_test`.
 *
 * @internal
 */
final class PerawatanTest extends CIUnitTestCase
{
    use DatabaseUjiTrait;
    use AksesUjiTrait;
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bukaAksesUji();
    }

    private const DASAR = 'kendaraan/perawatan/supra-gtr-2019';

    protected $namespace = 'App';
    protected $refresh   = true;

    /**
     * Semua field halaman bernilai kosong, lalu ditimpa $ubah.
     *
     * @param array<string, mixed> $ubah
     *
     * @return array<string, mixed>
     */
    private function isian(string $slug, array $ubah = []): array
    {
        $field = config(Perawatan::class)->halaman['supra-gtr-2019'][$slug]['field'];

        return array_replace(array_fill_keys(array_keys($field), ''), $ubah);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function kirim(string $slug, array $data): TestResponse
    {
        $alamat = self::DASAR . ($slug === 'ringkasan' ? '' : '/' . $slug);

        return $this->post($alamat, $data + [csrf_token() => csrf_hash()]);
    }

    /**
     * Kiriman editor "Terakhir diedit" di sidebar, seperti fetch dari dashboard.js.
     *
     * @param array<string, mixed> $data
     */
    private function kirimDiedit(array $data, bool $token = true): TestResponse
    {
        $hasil = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->post(self::DASAR . '/metadata/terakhir-diedit', $data + ($token ? [csrf_token() => csrf_hash()] : []));
        $this->withHeaders([]);

        return $hasil;
    }

    /**
     * @return array<string, mixed>
     */
    private function json(TestResponse $hasil): array
    {
        $this->assertStringContainsString('application/json', $hasil->response()->getHeaderLine('Content-Type'));

        return json_decode($hasil->response()->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    /** Isi mentah kolom nilai, untuk membuktikan record tidak berubah sama sekali. */
    private function mentah(string $slug): ?string
    {
        return $this->db->table('perawatan_nilai')->where(['kendaraan' => 'supra-gtr-2019', 'halaman' => $slug])->get()->getRow()?->nilai;
    }

    /**
     * @return array<string, string>
     */
    private function tersimpan(string $slug): array
    {
        return model(PerawatanNilaiModel::class)->ambil('supra-gtr-2019', $slug);
    }

    /**
     * Nilai $harap ada persis di $tersimpan (tanpa memedulikan urutan kunci).
     *
     * @param array<string, string> $harap
     * @param array<string, string> $tersimpan
     */
    private function assertSameNilai(array $harap, array $tersimpan): void
    {
        $ada = array_intersect_key($tersimpan, $harap);
        ksort($harap);
        ksort($ada);
        $this->assertSame($harap, $ada);
    }

    public function testRingkasanMenjadiDashboard(): void
    {
        $hasil = $this->get(self::DASAR);

        $hasil->assertOK();
        $hasil->assertSee('KENDARAAN');
        $hasil->assertSee('Supra GTR');
        $hasil->assertSee('Pekerjaan selanjutnya');
        $hasil->assertSee('Servis rutin');
        $hasil->assertSee('Biaya servis');
        $hasil->assertSee('Google Keep');
        $hasil->assertSee('Agustus 2024');
        // Nilai kosong: tanpa placeholder "...", diikuti tombol pensil untuk editor sidebar.
        $hasil->assertDontSee('Terakhir diedit: ...');
        $this->assertMatchesRegularExpression('#Terakhir diedit: <span class="diedit-nilai" id="diedit-nilai"></span>\s*<button class="diedit-pensil"[^>]*aria-label="Edit terakhir diedit"#', $hasil->getBody());
        $hasil->assertSee('Jenis Kendaraan');
        $hasil->assertSee('csrf_test_name');
        $hasil->assertDontSee('Halaman ini belum tersedia.');
        $this->assertMatchesRegularExpression('#class="menu-tautan aktif" href="[^"]*/supra-gtr-2019" aria-current="page"#', $hasil->getBody());
    }

    public function testSemua17HalamanDapatDibukaDenganFieldnya(): void
    {
        $halaman = config(Perawatan::class)->halaman['supra-gtr-2019'];
        $this->assertCount(17, $halaman);

        foreach ($halaman as $slug => $h) {
            $hasil = $this->get(self::DASAR . ($slug === 'ringkasan' ? '' : '/' . $slug));
            $hasil->assertOK();
            $badan = $hasil->getBody();

            // Semua menu tampil di setiap halaman.
            foreach ($halaman as $lain) {
                $hasil->assertSee(esc($lain['menu']));
            }

            foreach ($h['field'] as $kunci => $f) {
                $this->assertStringContainsString('name="' . $kunci . '"', $badan, "{$slug}: {$kunci}");
                $hasil->assertSee(esc($f['label']));
            }

            $this->assertSame(1, substr_count($badan, 'aria-current="page"'), $slug);
            // Satu formulir utama, ditambah form editor sidebar yang terpisah (tidak bersarang).
            $this->assertSame(1, substr_count($badan, '<form class="formulir"'), $slug);
            $this->assertSame(1, substr_count($badan, '<form class="diedit-form"'), $slug);
            $this->assertSame(2, substr_count($badan, '<form '), $slug);
            $this->assertLessThan(strpos($badan, '</aside>'), strpos($badan, '<form class="diedit-form"'), $slug);
            $this->assertGreaterThan(strpos($badan, '<main class="konten"'), strpos($badan, '<form class="formulir"'), $slug);
            // "Terakhir diedit" hanya ada di editor sidebar, bukan di formulir utama.
            $this->assertSame(1, substr_count($badan, 'name="terakhir_diedit"'), $slug);

            // Grup yang memuat halaman aktif langsung terbuka.
            if (isset($h['grup'])) {
                $this->assertMatchesRegularExpression('#aria-expanded="true" aria-controls="submenu-\d+">\s*<span class="menu-label">' . preg_quote($h['grup'], '#') . '#', $badan, $slug);
            }
        }
    }

    public function testGrupYangTerbukaDiHalamanSebelumnyaTetapTerbuka(): void
    {
        $polaGrup = static fn (string $nama, string $buka): string => '#aria-expanded="' . $buka . '" aria-controls="submenu-\d+">\s*<span class="menu-label">' . $nama . '#';

        // Tanpa cookie: hanya grup halaman aktif yang terbuka.
        $badan = $this->get(self::DASAR . '/oli-mesin')->getBody();
        $this->assertMatchesRegularExpression($polaGrup('Perawatan Dasar', 'true'), $badan);
        $this->assertMatchesRegularExpression($polaGrup('Perawatan Lanjutan', 'false'), $badan);

        // Grup yang terbuka di halaman sebelumnya ikut terbuka, grup aktif tetap terbuka.
        service('superglobals')->setCookie('sd_grup', '3');
        $badan = $this->get(self::DASAR . '/oli-mesin')->getBody();
        $this->assertMatchesRegularExpression($polaGrup('Perawatan Dasar', 'true'), $badan);
        $this->assertMatchesRegularExpression($polaGrup('Perawatan Lanjutan', 'true'), $badan);

        // Nilai yang tidak sah diabaikan tanpa galat.
        foreach (['abc', '3;2', '<x>', str_repeat('1.', 40)] as $nilai) {
            service('superglobals')->setCookie('sd_grup', $nilai);
            $hasil = $this->get(self::DASAR . '/oli-mesin');
            $hasil->assertOK();
            $this->assertMatchesRegularExpression($polaGrup('Perawatan Lanjutan', 'false'), $hasil->getBody(), $nilai);
        }
        service('superglobals')->setCookieArray([]);
    }

    public function testSimpanBacaUlangDanTimpaTanpaDuplikat(): void
    {
        $hasil = $this->kirim('oli-mesin', $this->isian('oli-mesin', ['kapasitas' => 'Contoh 1,0 L', 'catatan_lengkap' => "Baris satu\nBaris dua"]));

        $hasil->assertRedirectTo(site_url(self::DASAR . '/oli-mesin'));
        $hasil->assertSessionHas('tersimpan', true);
        $this->assertSame('Contoh 1,0 L', $this->tersimpan('oli-mesin')['kapasitas']);

        $tampil = $this->get(self::DASAR . '/oli-mesin');
        $tampil->assertSee('value="Contoh 1,0 L"', null);
        $tampil->assertSee("Baris satu\nBaris dua</textarea>", null);

        // Simpan ulang dengan nilai lain beberapa kali: tetap satu baris.
        $this->kirim('oli-mesin', $this->isian('oli-mesin', ['kapasitas' => 'Contoh 2,0 L']));
        $this->kirim('oli-mesin', $this->isian('oli-mesin', ['kapasitas' => 'Contoh 2,0 L']));

        $this->seeNumRecords(1, 'perawatan_nilai', ['kendaraan' => 'supra-gtr-2019', 'halaman' => 'oli-mesin']);
        $this->assertSame('Contoh 2,0 L', $this->tersimpan('oli-mesin')['kapasitas']);
        $this->assertSame('', $this->tersimpan('oli-mesin')['catatan_lengkap']);
    }

    public function testNilaiKosongDanNolTersimpanApaAdanya(): void
    {
        $this->kirim('ringkasan', $this->isian('ringkasan', ['interval_servis' => 'Contoh 5.000 km', 'biaya_servis' => 'Contoh Rp 100rb']));

        $this->kirim('ringkasan', $this->isian('ringkasan', ['interval_servis' => '', 'biaya_servis' => '0']))
            ->assertRedirectTo(site_url(self::DASAR));

        $nilai = $this->tersimpan('ringkasan');
        $this->assertSame('', $nilai['interval_servis']);
        $this->assertSame('0', $nilai['biaya_servis']);
        $this->get(self::DASAR)->assertSee('name="biaya_servis" type="text" value="0"', null);
    }

    public function testBarisKosongDiAwalTextareaTidakHilang(): void
    {
        $this->kirim('oli-mesin', $this->isian('oli-mesin', ['catatan_lengkap' => "\nbaris kedua"]));

        $this->assertSame("\nbaris kedua", $this->tersimpan('oli-mesin')['catatan_lengkap']);
        // Satu baris baru penyangga dibuang parser HTML; baris kosong milik nilai tetap ada.
        $this->get(self::DASAR . '/oli-mesin')->assertSee(">\n\nbaris kedua</textarea>", null);
    }

    public function testMenyimpanSatuHalamanTidakMengubahHalamanLain(): void
    {
        $this->kirim('ringkasan', $this->isian('ringkasan', ['pekerjaan_selanjutnya' => 'Contoh pekerjaan A']));
        $this->kirim('oli-mesin', $this->isian('oli-mesin', ['produk' => 'Contoh oli X']));
        $this->kirim('oli-mesin', $this->isian('oli-mesin', ['produk' => '']));

        $this->assertSame('Contoh pekerjaan A', $this->tersimpan('ringkasan')['pekerjaan_selanjutnya']);
        $this->assertSame('', $this->tersimpan('oli-mesin')['produk']);
        $this->seeNumRecords(2, 'perawatan_nilai', []);
    }

    public function testKunciLamaDiDatabaseTidakIkutTerhapus(): void
    {
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'busi',
            'nilai'     => json_encode(['produk' => 'Lama', 'kunci_lama' => 'tetap ada']),
        ]);

        $this->kirim('busi', $this->isian('busi', ['produk' => 'Baru']));

        $this->assertSame(['produk' => 'Baru', 'kunci_lama' => 'tetap ada'], array_intersect_key($this->tersimpan('busi'), ['produk' => 1, 'kunci_lama' => 1]));
    }

    public function testTerakhirDieditDariEditorSidebarTampilDiSemuaHalaman(): void
    {
        $hasil = $this->kirimDiedit(['terakhir_diedit' => 'Contoh Oktober 2026']);
        $hasil->assertOK();
        $this->assertTrue($this->json($hasil)['ok']);

        foreach (['/rantai-gear', '', '/catatan-umum'] as $alamat) {
            $badan = $this->get(self::DASAR . $alamat)->getBody();
            $this->assertStringContainsString('Terakhir diedit: <span class="diedit-nilai" id="diedit-nilai">Contoh Oktober 2026</span>', $badan, $alamat);
            $this->assertStringContainsString('name="terakhir_diedit" type="text" value="Contoh Oktober 2026"', $badan, $alamat);
        }
    }

    public function testTerakhirDieditMenerimaTeksBebasTanpaNormalisasi(): void
    {
        $contoh = [
            '17/10/2026', '17-10', '17 Okt', '17-Okt', 'Oktober 2026', 'oktober 2026',
            'Okt', '31/02/26', '  17  oktober ', 'Sebelum mudik, kira-kira <minggu> ke-2 & "selesai"', '',
        ];

        foreach ($contoh as $nilai) {
            $hasil = $this->kirimDiedit(['terakhir_diedit' => $nilai]);
            $hasil->assertOK();
            $json = $this->json($hasil);
            $this->assertTrue($json['ok'], $nilai);
            $this->assertSame($nilai, $json['nilai']);
            $this->assertSame($nilai, $this->tersimpan('catatan-umum')['terakhir_diedit']);

            // HTML mentah (getBody() menormalkan entitas): keluaran di-escape, isi tidak diubah.
            $badan = (string) $this->get(self::DASAR . '/aki')->response()->getBody();
            $this->assertStringContainsString('id="diedit-nilai">' . esc($nilai) . '</span>', $badan, $nilai);
            $this->assertStringContainsString('value="' . esc($nilai, 'attr') . '"', $badan, $nilai);
        }

        // Nilai yang sama ditimpa di tempat: tetap satu record, bukan riwayat.
        $this->kirimDiedit(['terakhir_diedit' => '17 Okt']);
        $this->kirimDiedit(['terakhir_diedit' => '17 Okt']);
        $this->seeNumRecords(1, 'perawatan_nilai', []);
        $this->assertSame('17 Okt', $this->tersimpan('catatan-umum')['terakhir_diedit']);
    }

    public function testNilaiLamaTetapTerbacaDanFormulirUtamaTanpaFieldDuplikat(): void
    {
        // Nilai yang dulu disimpan lewat field di formulir Catatan Umum.
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'catatan-umum',
            'nilai'     => json_encode(['nama_sebutan' => 'Contoh GTR', 'terakhir_diedit' => 'Contoh Agustus 2024']),
        ]);

        $badan = $this->get(self::DASAR . '/catatan-umum')->getBody();
        $this->assertStringContainsString('id="diedit-nilai">Contoh Agustus 2024</span>', $badan);
        $this->assertStringContainsString('name="nama_sebutan" type="text" value="Contoh GTR"', $badan);

        $utama = substr($badan, strpos($badan, '<form class="formulir"'));
        $this->assertStringNotContainsString('terakhir_diedit', $utama);
        $this->assertStringNotContainsString('Contoh Agustus 2024', $utama);
        $this->assertArrayNotHasKey('terakhir_diedit', config(Perawatan::class)->halaman['supra-gtr-2019']['catatan-umum']['field']);
    }

    public function testMetadataTidakMengubahFieldLainAtauHalamanLain(): void
    {
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'catatan-umum',
            'nilai'     => json_encode([
                'nama_sebutan'    => 'Contoh GTR',
                'catatan_lengkap' => "Baris satu\n\nBaris tiga",
                'kunci_lama'      => 'tetap ada',
                'terakhir_diedit' => 'Contoh lama',
            ]),
        ]);
        $this->kirim('oli-mesin', $this->isian('oli-mesin', ['produk' => 'Contoh oli']));
        $sebelum = $this->tersimpan('catatan-umum');
        $oli     = $this->mentah('oli-mesin');

        $this->kirimDiedit(['terakhir_diedit' => '17 Okt'])->assertOK();

        $sesudah = $this->tersimpan('catatan-umum');
        $this->assertSame('17 Okt', $sesudah['terakhir_diedit']);
        unset($sebelum['terakhir_diedit'], $sesudah['terakhir_diedit']);
        $this->assertSame($sebelum, $sesudah);
        $this->assertSame($oli, $this->mentah('oli-mesin'));
        $this->seeNumRecords(2, 'perawatan_nilai', []);
    }

    public function testSimpanFormulirUtamaSesudahMetadataTidakMengembalikanNilaiLama(): void
    {
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'catatan-umum',
            'nilai'     => json_encode(['terakhir_diedit' => 'Contoh lama']),
        ]);

        // Formulir utama dibuka (dan mungkin sedang diisi) sebelum pensil dipakai.
        $this->get(self::DASAR . '/catatan-umum')->assertOK();
        $hasil = $this->kirimDiedit(['terakhir_diedit' => 'Contoh baru']);
        $hasil->assertOK();
        $token = $this->json($hasil)['csrf'];
        $this->assertSame(csrf_token(), $token['nama']);
        $this->assertNotSame('', $token['hash']);

        // Formulir utama dikirim dengan token dari respons metadata (seperti yang dipasang dashboard.js).
        $this->post(self::DASAR . '/catatan-umum', $this->isian('catatan-umum', ['nama_sebutan' => 'Contoh GTR']) + [$token['nama'] => $token['hash']])
            ->assertRedirectTo(site_url(self::DASAR . '/catatan-umum'));
        $this->assertSame('Contoh baru', $this->tersimpan('catatan-umum')['terakhir_diedit']);
        $this->assertSame('Contoh GTR', $this->tersimpan('catatan-umum')['nama_sebutan']);

        // Formulir lama (tab yang belum dimuat ulang) yang masih membawa salinan field ditolak utuh.
        $hasil = $this->kirim('catatan-umum', $this->isian('catatan-umum', ['nama_sebutan' => 'Contoh lain', 'terakhir_diedit' => 'Contoh lama']));
        $hasil->assertStatus(400);
        $hasil->assertDontSee('Data tersimpan');
        $hasil->assertSee('name="nama_sebutan" type="text" value="Contoh lain"', null); // isian tetap ada untuk disimpan ulang
        $this->assertSame('Contoh baru', $this->tersimpan('catatan-umum')['terakhir_diedit']);
        $this->assertSame('Contoh GTR', $this->tersimpan('catatan-umum')['nama_sebutan']);
    }

    public function testMetadataTidakSahDitolakTanpaMengubahData(): void
    {
        $this->kirimDiedit(['terakhir_diedit' => 'Contoh tersimpan'])->assertOK();
        $awal = $this->mentah('catatan-umum');

        $salah = [
            'field asing'     => ['terakhir_diedit' => 'x', 'nama_sebutan' => 'y'],
            'field lain saja' => ['nama_sebutan' => 'y'],
            'tanpa field'     => [],
            'bukan teks'      => ['terakhir_diedit' => ['a']],
            'terlalu panjang' => ['terakhir_diedit' => str_repeat('a', 501)],
            'bukan UTF-8'     => ['terakhir_diedit' => "\xC3\x28"],
        ];

        foreach ($salah as $alasan => $data) {
            $hasil = $this->kirimDiedit($data);
            $hasil->assertStatus(400);
            $json = $this->json($hasil);
            $this->assertFalse($json['ok'], $alasan);
            $this->assertArrayNotHasKey('nilai', $json, $alasan);
            $this->assertNotSame('', $json['pesan'], $alasan);
            $this->assertSame($awal, $this->mentah('catatan-umum'), $alasan);
        }

        // Tepat di batas panjang masih diterima.
        $this->kirimDiedit(['terakhir_diedit' => str_repeat('é', 500)])->assertOK();

        // Kendaraan tanpa dashboard atau tidak dikenal, dan GET ke alamat metadata: 404.
        $alamat = [
            ['post', 'kendaraan/perawatan/beat-2023/metadata/terakhir-diedit'],
            ['post', 'kendaraan/perawatan/tidak-ada/metadata/terakhir-diedit'],
            ['post', self::DASAR . '/metadata/lain'],
            ['get', self::DASAR . '/metadata/terakhir-diedit'],
        ];
        foreach ($alamat as [$metode, $url]) {
            try {
                $metode === 'get' ? $this->get($url) : $this->post($url, ['terakhir_diedit' => 'x', csrf_token() => csrf_hash()]);
                $this->fail("{$metode} {$url} seharusnya 404.");
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->seeNumRecords(1, 'perawatan_nilai', []);
    }

    public function testMetadataTanpaTokenCsrfAtauTokenSalahDitolak(): void
    {
        $this->kirimDiedit(['terakhir_diedit' => 'Contoh tersimpan'])->assertOK();
        $awal = $this->mentah('catatan-umum');

        foreach ([[], [csrf_token() => 'token-salah']] as $token) {
            try {
                $this->kirimDiedit(['terakhir_diedit' => 'Contoh palsu'] + $token, false);
                $this->fail('Kiriman metadata dengan token CSRF tidak sah seharusnya ditolak.');
            } catch (SecurityException $e) {
                $this->assertSame(403, $e->getCode());
            }
        }

        $this->assertSame($awal, $this->mentah('catatan-umum'));
    }

    public function testMetadataGagalBacaAtauGagalSimpanTidakMelaporkanBerhasil(): void
    {
        // Gagal baca: record Catatan Umum berbentuk salah tidak dianggap kosong dan tidak ditimpa.
        $rusak = '{"nama_sebutan":"Isi catatan contoh","terakhir_diedit":5}';
        $this->db->table('perawatan_nilai')->insert(['kendaraan' => 'supra-gtr-2019', 'halaman' => 'catatan-umum', 'nilai' => $rusak]);

        $hasil = $this->kirimDiedit(['terakhir_diedit' => 'Contoh baru']);
        $hasil->assertStatus(500);
        $json = $this->json($hasil);
        $this->assertFalse($json['ok']);
        $this->assertArrayNotHasKey('nilai', $json);
        $this->assertStringNotContainsString('Isi catatan contoh', $hasil->response()->getBody());
        $this->assertSame($rusak, $this->mentah('catatan-umum'));

        // Sidebar menampilkan keterangan galat tanpa editor; formulir halaman lain tetap ada.
        $badan = $this->get(self::DASAR . '/aki')->getBody();
        $this->assertStringContainsString('Terakhir diedit: tidak dapat dimuat', $badan);
        $this->assertStringNotContainsString('diedit-form', $badan);
        $this->assertStringNotContainsString('name="terakhir_diedit"', $badan);
        $this->assertStringContainsString('<form class="formulir"', $badan);

        // Gagal simpan: database tidak dapat dipakai.
        Database::forge($this->db)->dropTable('perawatan_nilai');
        $hasil = $this->kirimDiedit(['terakhir_diedit' => 'Contoh baru']);
        $hasil->assertStatus(500);
        $json = $this->json($hasil);
        $this->assertFalse($json['ok']);
        $this->assertArrayNotHasKey('nilai', $json);
        $this->assertStringContainsString('Belum tersimpan', $json['pesan']);
    }

    public function testKeluaranDiEscape(): void
    {
        $this->kirim('aki', $this->isian('aki', ['produk' => '"><script>x()</script>', 'catatan_lengkap' => '</textarea><b>x</b>']));

        $badan = $this->get(self::DASAR . '/aki')->getBody();
        $this->assertStringNotContainsString('<script>x()', $badan);
        $this->assertStringNotContainsString('</textarea><b>', $badan);
        $this->assertStringContainsString('&lt;/textarea&gt;&lt;b&gt;x&lt;/b&gt;', $badan);
    }

    public function testFieldTidakDikenalDitolak(): void
    {
        $this->kirim('oli-mesin', $this->isian('oli-mesin', ['produk' => 'Contoh tersimpan']));

        $hasil = $this->kirim('oli-mesin', $this->isian('oli-mesin', ['produk' => 'Contoh baru', 'field_asing' => 'x']));

        $hasil->assertStatus(400);
        $hasil->assertSee('tidak dikenali');
        $hasil->assertDontSee('Data tersimpan');
        $hasil->assertSee('value="Contoh baru"', null); // isian pengguna tetap di formulir
        $this->assertSame('Contoh tersimpan', $this->tersimpan('oli-mesin')['produk']);
        $this->assertArrayNotHasKey('field_asing', $this->tersimpan('oli-mesin'));
    }

    public function testKirimanTidakLengkapDitolakTanpaMengosongkanData(): void
    {
        $this->kirim('oli-mesin', $this->isian('oli-mesin', ['produk' => 'Contoh tersimpan', 'harga' => 'Contoh Rp 1']));

        $data = $this->isian('oli-mesin', ['produk' => 'Contoh baru']);
        unset($data['harga']);
        $hasil = $this->kirim('oli-mesin', $data);

        $hasil->assertStatus(400);
        $hasil->assertSee('tidak lengkap');
        $hasil->assertDontSee('Data tersimpan');
        // Field yang tidak terkirim ditampilkan dengan nilai tersimpan, bukan kosong.
        $hasil->assertSee('name="harga" type="text" value="Contoh Rp 1"', null);
        $this->assertSame(['produk' => 'Contoh tersimpan', 'harga' => 'Contoh Rp 1'], array_intersect_key($this->tersimpan('oli-mesin'), ['produk' => 1, 'harga' => 1]));
    }

    public function testNilaiBukanTeksAtauTerlaluPanjangDitolak(): void
    {
        $this->kirim('ban', $this->isian('ban', ['produk' => ['a', 'b']]))->assertStatus(400);
        $this->kirim('ban', $this->isian('ban', ['produk' => str_repeat('a', 501)]))->assertStatus(400);
        $this->kirim('ban', $this->isian('ban', ['produk' => "\xC3\x28"]))->assertStatus(400);

        $this->seeNumRecords(0, 'perawatan_nilai', []);
    }

    public function testTanpaTokenCsrfDitolak(): void
    {
        try {
            $this->post(self::DASAR, $this->isian('ringkasan', ['interval_servis' => 'x']));
            $this->fail('Kiriman tanpa token CSRF seharusnya ditolak.');
        } catch (SecurityException $e) {
            $this->assertSame(403, $e->getCode());
        }

        try {
            $this->post(self::DASAR, $this->isian('ringkasan') + [csrf_token() => 'token-salah']);
            $this->fail('Kiriman dengan token CSRF salah seharusnya ditolak.');
        } catch (SecurityException) {
        }

        $this->seeNumRecords(0, 'perawatan_nilai', []);
    }

    public function testDatabaseGagalTidakMelaporkanBerhasil(): void
    {
        Database::forge($this->db)->dropTable('perawatan_nilai');

        $hasil = $this->kirim('oli-mesin', $this->isian('oli-mesin', ['produk' => 'Contoh isian']));
        $hasil->assertStatus(500);
        $hasil->assertSee('Data belum tersimpan karena database gagal');
        $hasil->assertDontSee('Data tersimpan');
        $hasil->assertSee('value="Contoh isian"', null);

        // Saat data tidak bisa dibaca, formulir disembunyikan agar tidak tersimpan kosong.
        $tampil = $this->get(self::DASAR . '/oli-mesin');
        $tampil->assertStatus(503);
        $tampil->assertSee('tidak dapat dimuat');
        $this->assertStringNotContainsString('<form ', $tampil->getBody());
    }

    public function testKirimanTidakLengkapSaatNilaiLamaGagalDibacaTidakMemberiFormulir(): void
    {
        $lama = ['kapasitas' => 'Contoh kapasitas lama', 'produk' => 'Contoh produk lama', 'harga' => 'Contoh harga lama'];
        $this->kirim('oli-mesin', $this->isian('oli-mesin', $lama));

        // Simulasi: membaca nilai lama gagal; simpan tidak boleh tercapai.
        $gagalBaca = new class () extends PerawatanNilaiModel {
            public bool $simpanDipanggil = false;

            public function ambil(string $kendaraan, string $halaman): array
            {
                throw new DatabaseException('Simulasi baca gagal.');
            }

            public function simpan(string $kendaraan, string $halaman, array $nilai): void
            {
                $this->simpanDipanggil = true;
            }
        };
        Factories::injectMock('models', PerawatanNilaiModel::class, $gagalBaca);

        $data = $this->isian('oli-mesin', ['produk' => 'Tulisan baru pengguna', 'kapasitas' => '']);
        unset($data['harga']);
        $hasil = $this->kirim('oli-mesin', $data);

        $hasil->assertStatus(503);
        $hasil->assertSee('tidak lengkap');
        $hasil->assertSee('formulir disembunyikan');
        $hasil->assertDontSee('Data tersimpan');
        $badan = $hasil->getBody();
        // Tidak ada jalur Simpan: tanpa form, tanpa field bernama, tanpa token.
        $this->assertStringNotContainsString('<form ', $badan);
        $this->assertDoesNotMatchRegularExpression('#<(input|textarea|select|button)\b[^>]*\sname="#', $badan);
        $this->assertStringNotContainsString('tombol-simpan', $badan);
        // Tulisan yang terkirim tetap ada, baca saja.
        $this->assertMatchesRegularExpression('#<textarea [^>]*id="t-produk" readonly>\s*Tulisan baru pengguna</textarea>#', $badan);
        $this->assertFalse($gagalBaca->simpanDipanggil);

        // Baca pulih: data lama utuh, field yang tidak terkirim tampil dari data tersimpan.
        Factories::reset('models');
        $this->assertSame($lama, array_intersect_key($this->tersimpan('oli-mesin'), $lama));
        $this->get(self::DASAR . '/oli-mesin')->assertSee('name="harga" type="text" value="Contoh harga lama"', null);

        // Kiriman tidak lengkap setelah pulih: kosong yang dikirim dihormati, field hilang dari data tersimpan.
        $hasil = $this->kirim('oli-mesin', $data);
        $hasil->assertStatus(400);
        $hasil->assertSee('name="kapasitas" type="text" value=""', null);
        $hasil->assertSee('name="harga" type="text" value="Contoh harga lama"', null);
        $hasil->assertSee('name="produk" type="text" value="Tulisan baru pengguna"', null);

        // Kiriman lengkap dengan nilai kosong yang disengaja tetap tersimpan.
        $this->kirim('oli-mesin', $this->isian('oli-mesin', ['produk' => 'Tulisan baru pengguna', 'harga' => 'Contoh harga lama']))
            ->assertRedirectTo(site_url(self::DASAR . '/oli-mesin'));
        $this->assertSame(['kapasitas' => '', 'produk' => 'Tulisan baru pengguna', 'harga' => 'Contoh harga lama'], array_intersect_key($this->tersimpan('oli-mesin'), $lama));
    }

    public function testBentukJsonTersimpanYangSalahDitolakTanpaMenimpaRecord(): void
    {
        $salah = [
            '{rusak', '[]', '["a","b"]', '"teks"', '5', 'null',
            '{"produk":5}', '{"produk":null}', '{"produk":true}', '{"produk":{"a":"b"}}', '{"produk":["a"]}',
            '{"Bukan Kunci":"x"}', '{"":"x"}',
        ];

        foreach ($salah as $json) {
            $this->db->table('perawatan_nilai')->where('halaman', 'kopling')->delete();
            $this->db->table('perawatan_nilai')->insert(['kendaraan' => 'supra-gtr-2019', 'halaman' => 'kopling', 'nilai' => $json]);

            $tampil = $this->get(self::DASAR . '/kopling');
            $tampil->assertStatus(503);
            $this->assertStringNotContainsString('<form class="formulir"', $tampil->getBody(), $json);

            $hasil = $this->kirim('kopling', $this->isian('kopling', ['produk' => 'Contoh baru']));
            $hasil->assertStatus(500);
            $hasil->assertDontSee('Data tersimpan');

            $this->seeInDatabase('perawatan_nilai', ['halaman' => 'kopling', 'nilai' => $json]);
        }

        // Halaman lain tidak terpengaruh record yang bermasalah.
        $this->get(self::DASAR . '/aki')->assertOK();
    }

    public function testObjekJsonKosongDibacaSebagaiBelumAdaIsian(): void
    {
        $this->db->table('perawatan_nilai')->insert(['kendaraan' => 'supra-gtr-2019', 'halaman' => 'ban', 'nilai' => '{}']);

        $this->assertSame([], $this->tersimpan('ban'));
        $this->get(self::DASAR . '/ban')->assertSee('name="produk" type="text" value=""', null);
        $this->kirim('ban', $this->isian('ban', ['produk' => 'Contoh ban']))->assertRedirectTo(site_url(self::DASAR . '/ban'));
        $this->assertSame('Contoh ban', $this->tersimpan('ban')['produk']);
    }

    public function testUnicodeKutipanBarisBaruKosongDanNolUtuhSetelahSimpan(): void
    {
        $nilai = [
            'produk'          => 'Oli “sintetis” — ½ L, 10W-40 ✓ ’ \' " \\ <>&',
            'harga'           => '0',
            'kapasitas'       => '',
            'catatan_lengkap' => "Baris satu\r\nBaris dua\n\n  berindentasi\tdan tab\nÄÖÜ 日本語 🙂",
        ];
        $this->kirim('oli-mesin', $this->isian('oli-mesin', $nilai))->assertRedirectTo(site_url(self::DASAR . '/oli-mesin'));

        $this->assertSameNilai($nilai, $this->tersimpan('oli-mesin'));
        $mentah = $this->db->table('perawatan_nilai')->where('halaman', 'oli-mesin')->get()->getRow()->nilai;
        $this->assertStringStartsWith('{', $mentah);

        // Simpan ulang nilai yang sama tidak mengubah apa pun.
        $this->kirim('oli-mesin', $this->isian('oli-mesin', $nilai));
        $this->assertSameNilai($nilai, $this->tersimpan('oli-mesin'));
    }

    public function testAlamatTidakDikenalMenghasilkan404(): void
    {
        $alamat = [
            ['get', self::DASAR . '/tidak-ada'],
            ['get', self::DASAR . '/ringkasan'],
            ['get', 'kendaraan/perawatan/beat-2023/oli-mesin'],
            ['post', self::DASAR . '/tidak-ada'],
            ['post', 'kendaraan/perawatan/beat-2023'],
            ['post', 'kendaraan/perawatan/tidak-ada/oli-mesin'],
        ];

        foreach ($alamat as [$metode, $url]) {
            try {
                $metode === 'get' ? $this->get($url) : $this->post($url, [csrf_token() => csrf_hash()]);
                $this->fail("{$metode} {$url} seharusnya 404.");
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->seeNumRecords(0, 'perawatan_nilai', []);
    }
}
