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
        $hasil->assertSee('Ekspor PDF');
        $this->assertMatchesRegularExpression('#href="[^"]*/supra-gtr-2019/ekspor-pdf"#', $hasil->getBody());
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
            // Tidak ada atribut placeholder di dashboard Perawatan (field maupun kotak pencarian),
            // sementara kotak pencarian tetap memiliki nama aksesibel.
            $this->assertStringNotContainsString('placeholder=', $badan, $slug);
            $this->assertStringContainsString('id="cari-menu" type="search" aria-label="Cari menu"', $badan, $slug);
            $this->assertStringContainsString('id="cari-halaman" type="search" aria-label="Cari di halaman ini"', $badan, $slug);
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

    public function testFieldServisDigabungDanLabelKonsisten(): void
    {
        $cfg     = config(Perawatan::class);
        $halaman = $cfg->halaman['supra-gtr-2019'];

        // Urutan field Ringkasan: terakhir_servis di kiri bawah dan servis_berikutnya di kanan bawah.
        $this->assertSame(
            ['pekerjaan_selanjutnya', 'interval_servis', 'bengkel_terakhir', 'biaya_servis', 'terakhir_servis', 'servis_berikutnya', 'catatan_tambahan'],
            array_keys($halaman['ringkasan']['field']),
        );
        $badanRingkasan = $this->get(self::DASAR)->getBody();
        $this->assertMatchesRegularExpression('#class="isian isian-baris-baru" data-cari>\s*<label class="label-isian" for="f-terakhir_servis"#', $badanRingkasan);

        // Catatan Umum: label dirapikan, pencucian_penggunaan & servis_bengkel dikeluarkan dari formulir.
        $catatanUmum = $halaman['catatan-umum']['field'];
        $this->assertArrayNotHasKey('pencucian_penggunaan', $catatanUmum);
        $this->assertArrayNotHasKey('servis_bengkel', $catatanUmum);
        $this->assertSame('Keterangan sumber dan arti kode', $catatanUmum['keterangan_sumber_kode']['label']);
        $this->assertSame('Catatan tambahan', $catatanUmum['catatan_lengkap']['label']);

        // Urutan field Perawatan Dasar: interval di kiri atas, pasangan terakhir ganti di kiri bawah, berikutnya di kanan bawah.
        $this->assertSame(
            ['interval_penggantian', 'kapasitas', 'produk', 'harga', 'terakhir_servis', 'servis_berikutnya', 'pilihan_produk', 'catatan_lengkap'],
            array_keys($halaman['oli-mesin']['field']),
        );
        $this->assertSame(
            ['interval_penggantian', 'tambah_terakhir', 'produk', 'harga', 'terakhir_servis', 'servis_berikutnya', 'pilihan_produk', 'catatan_lengkap'],
            array_keys($halaman['air-radiator']['field']),
        );
        $this->assertSame(
            ['interval_penggantian', 'produk', 'harga', 'terakhir_servis', 'servis_berikutnya', 'catatan_pembersihan', 'catatan_lengkap'],
            array_keys($halaman['filter-udara']['field']),
        );
        $this->assertSame(
            ['interval_penggantian', 'cop_terakhir', 'produk', 'harga', 'terakhir_servis', 'servis_berikutnya', 'pilihan_produk', 'catatan_lengkap'],
            array_keys($halaman['busi']['field']),
        );
        // Filter udara punya 5 field teks: produk memulai baris baru agar terakhir_servis jatuh di kolom kiri bawah.
        $badanFilter = $this->get(self::DASAR . '/filter-udara')->getBody();
        $this->assertMatchesRegularExpression('#class="isian isian-baris-baru" data-cari>\s*<label class="label-isian" for="f-produk"#', $badanFilter);

        // Label spesifik per jenis pada Perawatan Dasar + interval_penggantian + Catatan tambahan.
        $labelPerawatanDasar = [
            'oli-mesin'    => ['Terakhir ganti oli', 'Ganti oli berikutnya'],
            'air-radiator' => ['Terakhir ganti air radiator', 'Ganti air radiator berikutnya'],
            'filter-udara' => ['Terakhir ganti filter udara', 'Ganti filter udara berikutnya'],
            'busi'         => ['Terakhir ganti busi', 'Ganti busi berikutnya'],
        ];
        foreach ($labelPerawatanDasar as $slug => [$labelTerakhir, $labelBerikutnya]) {
            $field = $halaman[$slug]['field'];
            $this->assertArrayHasKey('interval_penggantian', $field, $slug);
            $this->assertSame('Interval penggantian', $field['interval_penggantian']['label'], $slug);
            $this->assertArrayNotHasKey('interval_pilihan', $field, $slug);
            $this->assertArrayNotHasKey('interval_manual', $field, $slug);
            $this->assertSame($labelTerakhir, $field['terakhir_servis']['label'], $slug);
            $this->assertSame($labelBerikutnya, $field['servis_berikutnya']['label'], $slug);
            $this->assertSame('Catatan tambahan', $field['catatan_lengkap']['label'], $slug);
        }
        $this->assertSame('Pilihan produk dan alternatif', $halaman['filter-udara']['field']['catatan_pembersihan']['label']);
        $this->assertSame('Pilihan produk dan alternatif', $halaman['busi']['field']['pilihan_produk']['label']);
        $this->assertSame('Catatan tambahan', $halaman['lampu-kelistrikan']['field']['catatan_lengkap']['label']);
        $this->assertArrayNotHasKey('target_pemeriksaan', $halaman['lampu-kelistrikan']['field']);

        // Pemeriksaan Mekanik: label dirapikan dan rencana_berikutnya dikeluarkan dari formulir.
        $this->assertSame('Keterangan kode', $halaman['pemeriksaan-mekanik']['field']['keterangan_kode']['label']);
        $this->assertArrayNotHasKey('rencana_berikutnya', $halaman['pemeriksaan-mekanik']['field']);

        // Semua 6 halaman dengan pasangan km+waktu lama memakai kunci gabungan + maxlength gabungan.
        $halamanGabung = ['ringkasan', 'oli-mesin', 'air-radiator', 'filter-udara', 'busi', 'throttle-body-tps'];
        foreach ($halamanGabung as $slug) {
            $field = $halaman[$slug]['field'];
            $this->assertArrayHasKey('terakhir_servis', $field, $slug);
            $this->assertArrayHasKey('servis_berikutnya', $field, $slug);

            foreach (['km_terakhir_servis', 'km_terakhir', 'tanggal_terakhir', 'target_km', 'target_waktu'] as $lama) {
                $this->assertArrayNotHasKey($lama, $field, "{$slug}: {$lama}");
            }

            $badan = $this->get(self::DASAR . ($slug === 'ringkasan' ? '' : '/' . $slug))->getBody();
            $this->assertStringContainsString('name="terakhir_servis" type="text" value="" maxlength="' . $cfg->panjangGabung . '"', $badan, $slug);
            $this->assertStringContainsString('name="servis_berikutnya" type="text" value="" maxlength="' . $cfg->panjangGabung . '"', $badan, $slug);
        }

        // Ringkasan tetap memakai label umum; Perawatan Lanjutan mengikuti pola yang sama dengan Perawatan Dasar.
        $this->assertSame('Terakhir servis', $halaman['ringkasan']['field']['terakhir_servis']['label']);
        $this->assertSame('Servis berikutnya', $halaman['ringkasan']['field']['servis_berikutnya']['label']);

        $labelPerawatanLanjutan = [
            'minyak-rem'        => ['terakhir', 'target', 'Terakhir ganti minyak rem', 'Ganti minyak rem berikutnya'],
            'kampas-rem'        => ['terakhir', 'target', 'Terakhir ganti kampas rem', 'Ganti kampas rem berikutnya'],
            'kopling'           => ['terakhir', 'target', 'Terakhir ganti kopling', 'Ganti kopling berikutnya'],
            'aki'               => ['terakhir', 'target', 'Terakhir ganti aki', 'Ganti aki berikutnya'],
            'ban'               => ['terakhir', 'target', 'Terakhir ganti ban', 'Ganti ban berikutnya'],
            'filter-oli'        => ['terakhir', 'target', 'Terakhir bersihkan filter oli', 'Bersihkan filter oli berikutnya'],
            'throttle-body-tps' => ['terakhir_servis', 'servis_berikutnya', 'Terakhir servis Throttle Body dan TPS', 'Servis Throttle Body dan TPS berikutnya'],
        ];
        foreach ($labelPerawatanLanjutan as $slug => [$kTerakhir, $kBerikutnya, $lTerakhir, $lBerikutnya]) {
            $field = $halaman[$slug]['field'];
            $this->assertSame($lTerakhir, $field[$kTerakhir]['label'], $slug);
            $this->assertSame($lBerikutnya, $field[$kBerikutnya]['label'], $slug);
        }

        // Kampas Rem: menu/judul diringkas, depan/belakang digabung ke terakhir.
        $this->assertSame('Kampas rem', $halaman['kampas-rem']['menu']);
        $this->assertSame('Kampas Rem', $halaman['kampas-rem']['judul']);
        $this->assertArrayNotHasKey('depan_terakhir', $halaman['kampas-rem']['field']);
        $this->assertArrayNotHasKey('belakang_terakhir', $halaman['kampas-rem']['field']);

        // Semua 8 tab Perawatan Lanjutan memiliki Pilihan produk dan alternatif serta Catatan tambahan.
        foreach (['minyak-rem', 'kampas-rem', 'kopling', 'rantai-gear', 'aki', 'ban', 'filter-oli', 'throttle-body-tps'] as $slug) {
            $field = $halaman[$slug]['field'];
            $this->assertArrayHasKey('pilihan_produk', $field, $slug);
            $this->assertSame('Pilihan produk dan alternatif', $field['pilihan_produk']['label'], $slug);
            $this->assertSame('Catatan tambahan', $field['catatan_lengkap']['label'], $slug);
        }

        // Konsistensi label Harga, Produk yang digunakan, dan Perkiraan umur pakai.
        foreach (['oli-mesin', 'air-radiator', 'filter-udara', 'busi', 'minyak-rem', 'kampas-rem', 'kopling', 'rantai-gear', 'aki', 'ban'] as $slug) {
            $this->assertSame('Harga', $halaman[$slug]['field']['harga']['label'], $slug);
            $this->assertSame('Produk yang digunakan', $halaman[$slug]['field']['produk']['label'], $slug);
        }
        $this->assertSame('Harga', $halaman['filter-oli']['field']['biaya']['label']);
        $this->assertSame('Produk yang digunakan', $halaman['filter-oli']['field']['jenis']['label']);
        $this->assertSame('Harga', $halaman['throttle-body-tps']['field']['biaya']['label']);
        $this->assertSame('Produk yang digunakan', $halaman['throttle-body-tps']['field']['produk']['label']);
        $this->assertSame('Perkiraan umur pakai', $halaman['minyak-rem']['field']['interval_ganti']['label']);
        $this->assertSame('Perkiraan umur pakai', $halaman['kopling']['field']['perkiraan_jangka']['label']);
        $this->assertSame('Perkiraan umur pakai', $halaman['rantai-gear']['field']['perkiraan_jangka']['label']);
        $this->assertSame('Perkiraan umur pakai', $halaman['aki']['field']['perkiraan_umur']['label']);
        $this->assertSame('Perkiraan umur pakai', $halaman['ban']['field']['perkiraan_umur']['label']);

        // Field catatan khusus yang sudah masuk ke Catatan tambahan dikeluarkan dari formulir.
        $this->assertArrayNotHasKey('catatan_ces', $halaman['aki']['field']);
        $this->assertArrayNotHasKey('catatan_proses', $halaman['filter-oli']['field']);

        // Interval gabungan di Perawatan Lanjutan.
        foreach (['minyak-rem', 'kampas-rem', 'kopling', 'rantai-gear', 'aki', 'ban'] as $slug) {
            $field = $halaman[$slug]['field'];
            $this->assertArrayHasKey('interval_pemeriksaan', $field, $slug);
            $this->assertArrayNotHasKey('interval_periksa', $field, $slug);
            $this->assertArrayNotHasKey('interval_manual', $field, $slug);
        }
        $this->assertArrayHasKey('interval_pembersihan', $halaman['filter-oli']['field']);
        $this->assertSame('Interval pemeriksaan', $halaman['filter-oli']['field']['interval_pembersihan']['label']);
        $this->assertSame('Interval pemeriksaan', $halaman['throttle-body-tps']['field']['interval_pilihan']['label']);
        $this->assertArrayNotHasKey('interval_pilihan', $halaman['filter-oli']['field']);
        $this->assertArrayNotHasKey('interval_manual', $halaman['filter-oli']['field']);

        // Urutan field Perawatan Lanjutan: interval di kiri paling atas, pasangan terakhir di kiri bawah, berikutnya di kanan bawah.
        $this->assertSame(
            ['interval_pemeriksaan', 'interval_ganti', 'spesifikasi', 'produk', 'harga', 'terakhir', 'target', 'pilihan_produk', 'catatan_lengkap'],
            array_keys($halaman['minyak-rem']['field']),
        );
        $this->assertSame(
            ['interval_pemeriksaan', 'perkiraan_umur', 'produk', 'harga', 'terakhir', 'target', 'pilihan_produk', 'catatan_lengkap'],
            array_keys($halaman['kampas-rem']['field']),
        );
        $this->assertSame('Perkiraan umur pakai', $halaman['kampas-rem']['field']['perkiraan_umur']['label']);
        $this->assertSame(
            ['interval_pemeriksaan', 'perkiraan_jangka', 'produk', 'harga', 'terakhir', 'target', 'pilihan_produk', 'catatan_lengkap'],
            array_keys($halaman['kopling']['field']),
        );
        $this->assertSame(
            ['interval_pemeriksaan', 'interval_pelumasan', 'perkiraan_jangka', 'ketegangan', 'panjang', 'gear_depan', 'gear_belakang', 'produk', 'harga', 'rantai_terakhir', 'rantai_target', 'gear_terakhir', 'gear_target', 'pilihan_produk', 'peralatan', 'catatan_lengkap'],
            array_keys($halaman['rantai-gear']['field']),
        );
        $this->assertSame(
            ['interval_pemeriksaan', 'perkiraan_umur', 'spesifikasi', 'produk', 'harga', 'terakhir', 'target', 'pilihan_produk', 'catatan_lengkap'],
            array_keys($halaman['aki']['field']),
        );
        $this->assertSame(
            ['interval_pemeriksaan', 'perkiraan_umur', 'ukuran_depan', 'ukuran_belakang', 'produk', 'harga', 'terakhir', 'target', 'pilihan_produk', 'catatan_lengkap'],
            array_keys($halaman['ban']['field']),
        );
        $this->assertSame(
            ['interval_pembersihan', 'jenis', 'biaya', 'terakhir', 'target', 'pilihan_produk', 'catatan_lengkap'],
            array_keys($halaman['filter-oli']['field']),
        );
        $this->assertSame(
            ['interval_pilihan', 'produk', 'biaya', 'terakhir_servis', 'servis_berikutnya', 'pilihan_produk', 'catatan_lengkap'],
            array_keys($halaman['throttle-body-tps']['field']),
        );

        // Pembeda komponen/tindakan tetap dipertahankan.
        $this->assertSame('Terakhir ganti rantai', $halaman['rantai-gear']['field']['rantai_terakhir']['label']);
        $this->assertSame('Ganti rantai berikutnya', $halaman['rantai-gear']['field']['rantai_target']['label']);
        $this->assertSame('Terakhir ganti gear', $halaman['rantai-gear']['field']['gear_terakhir']['label']);
        $this->assertSame('Ganti gear berikutnya', $halaman['rantai-gear']['field']['gear_target']['label']);
        $this->assertSame('Penambahan air radiator terakhir', $halaman['air-radiator']['field']['tambah_terakhir']['label']);
        $this->assertSame('Cop busi terakhir diganti', $halaman['busi']['field']['cop_terakhir']['label']);
    }

    public function testFallbackIntervalPenggantianDanServisBengkelTetapUtuhDiJson(): void
    {
        // 1. Interval lama (pilihan + manual) terbaca tergabung di Perawatan Dasar.
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'oli-mesin',
            'nilai'     => json_encode([
                'interval_pilihan' => '2.000 km',
                'interval_manual'  => '4.000 km',
            ]),
        ]);
        $this->get(self::DASAR . '/oli-mesin')->assertSee('name="interval_penggantian" type="text" value="2.000 km / 4.000 km"', null);

        // Simpan nilai baru dan pastikan kunci lama tetap ada di JSON.
        $this->kirim('oli-mesin', $this->isian('oli-mesin', ['interval_penggantian' => '2.500 km']))
            ->assertRedirectTo(site_url(self::DASAR . '/oli-mesin'));
        $oli = $this->tersimpan('oli-mesin');
        $this->assertSame('2.500 km', $oli['interval_penggantian']);
        $this->assertSame('2.000 km', $oli['interval_pilihan']);
        $this->assertSame('4.000 km', $oli['interval_manual']);

        // Pengosongan sengaja tidak kembali ke nilai interval lama.
        $this->kirim('oli-mesin', $this->isian('oli-mesin', ['interval_penggantian' => '']))
            ->assertRedirectTo(site_url(self::DASAR . '/oli-mesin'));
        $this->get(self::DASAR . '/oli-mesin')->assertSee('name="interval_penggantian" type="text" value=""', null);

        // 2. pencucian_penggunaan & servis_bengkel yang sudah tersimpan di Catatan Umum tidak terhapus saat menyimpan formulir baru.
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'catatan-umum',
            'nilai'     => json_encode([
                'nama_sebutan'         => 'GTR',
                'pencucian_penggunaan' => 'Catatan penggunaan lama tetap ada di JSON',
                'servis_bengkel'       => 'Bengkel lama tetap ada di JSON',
            ]),
        ]);
        $this->kirim('catatan-umum', $this->isian('catatan-umum', ['nama_sebutan' => 'GTR Baru']))
            ->assertRedirectTo(site_url(self::DASAR . '/catatan-umum'));
        $cu = $this->tersimpan('catatan-umum');
        $this->assertSame('GTR Baru', $cu['nama_sebutan']);
        $this->assertSame('Catatan penggunaan lama tetap ada di JSON', $cu['pencucian_penggunaan']);
        $this->assertSame('Bengkel lama tetap ada di JSON', $cu['servis_bengkel']);

        // 3. target_pemeriksaan yang sudah tersimpan di Lampu dan Kelistrikan tetap utuh di JSON.
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'lampu-kelistrikan',
            'nilai'     => json_encode([
                'pemeriksaan_terakhir' => 'Lampu aman',
                'target_pemeriksaan'   => 'Bulan depan',
            ]),
        ]);
        $this->kirim('lampu-kelistrikan', $this->isian('lampu-kelistrikan', ['pemeriksaan_terakhir' => 'Lampu cek ulang']))
            ->assertRedirectTo(site_url(self::DASAR . '/lampu-kelistrikan'));
        $lampu = $this->tersimpan('lampu-kelistrikan');
        $this->assertSame('Lampu cek ulang', $lampu['pemeriksaan_terakhir']);
        $this->assertSame('Bulan depan', $lampu['target_pemeriksaan']);

        // 4. rencana_berikutnya yang sudah tersimpan di Pemeriksaan Mekanik tetap utuh di JSON.
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'pemeriksaan-mekanik',
            'nilai'     => json_encode([
                'pemeriksaan_terakhir' => 'Cek klep',
                'rencana_berikutnya'   => 'Cek ulang tahun depan',
            ]),
        ]);
        $this->kirim('pemeriksaan-mekanik', $this->isian('pemeriksaan-mekanik', ['pemeriksaan_terakhir' => 'Cek klep selesai']))
            ->assertRedirectTo(site_url(self::DASAR . '/pemeriksaan-mekanik'));
        $mekanik = $this->tersimpan('pemeriksaan-mekanik');
        $this->assertSame('Cek klep selesai', $mekanik['pemeriksaan_terakhir']);
        $this->assertSame('Cek ulang tahun depan', $mekanik['rencana_berikutnya']);

        // 5. Fallback interval gabungan pada Perawatan Lanjutan (minyak-rem & filter-oli).
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'minyak-rem',
            'nilai'     => json_encode(['interval_periksa' => '4.000 km', 'interval_manual' => '8.000 km']),
        ]);
        $this->get(self::DASAR . '/minyak-rem')->assertSee('name="interval_pemeriksaan" type="text" value="4.000 km / 8.000 km"', null);

        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'filter-oli',
            'nilai'     => json_encode([
                'interval_pilihan' => '12.000 km',
                'interval_manual'  => '24.000 km',
                'catatan_proses'   => 'Proses lama tetap utuh',
            ]),
        ]);
        $this->get(self::DASAR . '/filter-oli')->assertSee('name="interval_pembersihan" type="text" value="12.000 km / 24.000 km"', null);
        $this->kirim('filter-oli', $this->isian('filter-oli', ['jenis' => 'Saringan kasa']))
            ->assertRedirectTo(site_url(self::DASAR . '/filter-oli'));
        $this->assertSame('Proses lama tetap utuh', $this->tersimpan('filter-oli')['catatan_proses']);

        // 6. Fallback gabungan kampas rem (depan + belakang) & pelestarian catatan_ces di Aki.
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'kampas-rem',
            'nilai'     => json_encode([
                'depan_terakhir'    => 'Depan 60.000 km',
                'belakang_terakhir' => 'Belakang 64.000 km',
            ]),
        ]);
        $this->get(self::DASAR . '/kampas-rem')->assertSee('name="terakhir" type="text" value="Depan 60.000 km / Belakang 64.000 km"', null);

        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'aki',
            'nilai'     => json_encode(['produk' => 'GS', 'catatan_ces' => 'Tegangan 12,7 V']),
        ]);
        $this->kirim('aki', $this->isian('aki', ['produk' => 'Yuasa']))
            ->assertRedirectTo(site_url(self::DASAR . '/aki'));
        $this->assertSame('Tegangan 12,7 V', $this->tersimpan('aki')['catatan_ces']);
    }

    public function testFallbackDataLamaKeFieldGabunganDanPrioritasKunciBaru(): void
    {
        // 1. Ringkasan: kedua field lama terisi.
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'ringkasan',
            'nilai'     => json_encode([
                'interval_servis'    => '4.000 km',
                'km_terakhir_servis' => '65.000 km',
                'tanggal_terakhir'   => 'Mei',
                'target_km'          => '73.000 km',
                'target_waktu'       => 'November',
                'bengkel_terakhir'   => 'Bengkel A',
            ]),
        ]);

        $badan = $this->get(self::DASAR)->getBody();
        $this->assertStringContainsString('name="terakhir_servis" type="text" value="65.000 km / Mei"', $badan);
        $this->assertStringContainsString('name="servis_berikutnya" type="text" value="73.000 km / November"', $badan);

        // 2. Hanya salah satu field lama terisi, dan keduanya kosong.
        $kasus = [
            'hanya km'        => [['km_terakhir' => '65.000 km', 'tanggal_terakhir' => '', 'target_km' => '', 'target_waktu' => 'November'], '65.000 km', 'November'],
            'hanya tanggal'   => [['km_terakhir' => '', 'tanggal_terakhir' => 'Mei', 'target_km' => '73.000 km', 'target_waktu' => ''], 'Mei', '73.000 km'],
            'keduanya kosong' => [['km_terakhir' => '', 'tanggal_terakhir' => '', 'target_km' => '', 'target_waktu' => ''], '', ''],
            'nilai nol'       => [['km_terakhir' => '0', 'tanggal_terakhir' => 'Mei', 'target_km' => '0', 'target_waktu' => ''], '0 / Mei', '0'],
            'nol kedua'       => [['km_terakhir' => '', 'tanggal_terakhir' => '0', 'target_km' => '73.000 km', 'target_waktu' => '0'], '0', '73.000 km / 0'],
        ];

        foreach ($kasus as $nama => [$dataLama, $harapTerakhir, $harapBerikutnya]) {
            $this->db->table('perawatan_nilai')->where('halaman', 'oli-mesin')->delete();
            $this->db->table('perawatan_nilai')->insert([
                'kendaraan' => 'supra-gtr-2019',
                'halaman'   => 'oli-mesin',
                'nilai'     => json_encode($dataLama + ['produk' => 'Oli X']),
            ]);

            $tampil = $this->get(self::DASAR . '/oli-mesin')->getBody();
            $this->assertStringContainsString('name="terakhir_servis" type="text" value="' . $harapTerakhir . '"', $tampil, $nama);
            $this->assertStringContainsString('name="servis_berikutnya" type="text" value="' . $harapBerikutnya . '"', $tampil, $nama);
        }

        // 3. Simpan nilai baru di Ringkasan: nilai baru tersimpan, kunci lama dan field lain tetap utuh.
        $this->kirim('ringkasan', $this->isian('ringkasan', [
            'interval_servis'   => '4.000 km',
            'terakhir_servis'   => '66.000 km / Juni',
            'servis_berikutnya' => '0',
            'bengkel_terakhir'  => 'Bengkel A',
        ]))->assertRedirectTo(site_url(self::DASAR));

        $tersimpan = $this->tersimpan('ringkasan');
        $this->assertSame('66.000 km / Juni', $tersimpan['terakhir_servis']);
        $this->assertSame('0', $tersimpan['servis_berikutnya']);
        $this->assertSame('65.000 km', $tersimpan['km_terakhir_servis']);
        $this->assertSame('Mei', $tersimpan['tanggal_terakhir']);
        $this->assertSame('73.000 km', $tersimpan['target_km']);
        $this->assertSame('November', $tersimpan['target_waktu']);
        $this->assertSame('Bengkel A', $tersimpan['bengkel_terakhir']);

        $ulang = $this->get(self::DASAR)->getBody();
        $this->assertStringContainsString('name="terakhir_servis" type="text" value="66.000 km / Juni"', $ulang);
        $this->assertStringContainsString('name="servis_berikutnya" type="text" value="0"', $ulang);

        // 4. Pengosongan sengaja pada field gabungan: tampil kosong (tidak kembali ke nilai lama).
        $this->kirim('ringkasan', $this->isian('ringkasan', [
            'terakhir_servis'   => '',
            'servis_berikutnya' => '',
        ]))->assertRedirectTo(site_url(self::DASAR));

        $kosong = $this->tersimpan('ringkasan');
        $this->assertSame('', $kosong['terakhir_servis']);
        $this->assertSame('', $kosong['servis_berikutnya']);
        $this->assertSame('65.000 km', $kosong['km_terakhir_servis']);
        $this->assertSame('November', $kosong['target_waktu']);

        $tampilKosong = $this->get(self::DASAR)->getBody();
        $this->assertStringContainsString('name="terakhir_servis" type="text" value=""', $tampilKosong);
        $this->assertStringContainsString('name="servis_berikutnya" type="text" value=""', $tampilKosong);

        // Halaman lain (oli-mesin) tetap utuh.
        $this->assertSame('Oli X', $this->tersimpan('oli-mesin')['produk']);
    }

    public function testNilaiGabunganPanjangDanTampilUlangSaatGalat(): void
    {
        $kmPanjang  = str_repeat('k', 500);
        $tglPanjang = str_repeat('t', 500);
        $gabungan   = $kmPanjang . ' / ' . $tglPanjang; // 1003 karakter

        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'busi',
            'nilai'     => json_encode([
                'km_terakhir'      => $kmPanjang,
                'tanggal_terakhir' => $tglPanjang,
                'harga'            => 'Rp 50rb',
            ]),
        ]);

        // Memuat, menyimpan, dan memuat ulang tanpa pemotongan.
        $this->get(self::DASAR . '/busi')->assertSee('value="' . $gabungan . '"', null);
        $this->kirim('busi', $this->isian('busi', ['terakhir_servis' => $gabungan, 'harga' => 'Rp 50rb']))
            ->assertRedirectTo(site_url(self::DASAR . '/busi'));
        $this->assertSame($gabungan, $this->tersimpan('busi')['terakhir_servis']);

        // Melebihi batas panjang gabungan ditolak dengan input pengguna tetap muncul.
        $lewat = str_repeat('x', config(Perawatan::class)->panjangGabung + 1);
        $hasil = $this->kirim('busi', $this->isian('busi', ['terakhir_servis' => $lewat]));
        $hasil->assertStatus(400);
        $hasil->assertSee('value="' . $lewat . '"', null);

        // Kiriman tidak lengkap pada data lama: field gabungan yang hilang tetap diisi fallback lama.
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'filter-udara',
            'nilai'     => json_encode([
                'km_terakhir'      => '65.000 km',
                'tanggal_terakhir' => 'Mei',
                'harga'            => 'Rp 75rb',
            ]),
        ]);
        $kurangGabung = $this->isian('filter-udara', ['produk' => 'Filter A']);
        unset($kurangGabung['terakhir_servis']);
        $res1 = $this->kirim('filter-udara', $kurangGabung);
        $res1->assertStatus(400);
        $res1->assertSee('name="terakhir_servis" type="text" value="65.000 km / Mei"', null);
        $res1->assertSee('name="produk" type="text" value="Filter A"', null);

        // Kiriman tidak lengkap di mana pengguna sengaja mengosongkan terakhir_servis: tetap kosong.
        $kurangHarga = $this->isian('filter-udara', ['terakhir_servis' => '']);
        unset($kurangHarga['harga']);
        $res2 = $this->kirim('filter-udara', $kurangHarga);
        $res2->assertStatus(400);
        $res2->assertSee('name="terakhir_servis" type="text" value=""', null);
        $res2->assertSee('name="harga" type="text" value="Rp 75rb"', null);

        // Tab lama yang masih mengirim kunci lama ditolak tanpa mengubah data.
        $tabLama = $this->isian('filter-udara', ['km_terakhir' => '99.000 km']);
        $this->kirim('filter-udara', $tabLama)->assertStatus(400);
        $this->assertSame('65.000 km', $this->tersimpan('filter-udara')['km_terakhir']);
    }

    public function testEksporPdfMemuatSeluruhHalamanFormatCourierDanEscape(): void
    {
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'ringkasan',
            'nilai'     => json_encode([
                'pekerjaan_selanjutnya' => "- tune up\n- ganti oli",
                'km_terakhir_servis'    => '68000km',
                'tanggal_terakhir'      => 'Mei',
                'bengkel_terakhir'      => 'Bengkel <A> & "B"',
            ]),
        ]);
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'catatan-umum',
            'nilai'     => json_encode([
                'nama_sebutan'    => 'Supra GTR',
                'terakhir_diedit' => '4 Desember 2026',
            ]),
        ]);
        $this->db->table('perawatan_nilai')->insert([
            'kendaraan' => 'supra-gtr-2019',
            'halaman'   => 'oli-mesin',
            'nilai'     => json_encode([
                'produk' => 'Oli X --> sintetis',
            ]),
        ]);

        $hasil = $this->get(self::DASAR . '/ekspor-pdf');
        $hasil->assertOK();
        $badan = (string) $hasil->response()->getBody();

        // Format cetak Courier New 12pt, line-height 1.5, tanpa spasi sebelum/sesudah paragraf.
        $this->assertStringContainsString('Courier New', $badan);
        $this->assertStringContainsString('font-size: 12pt', $badan);
        $this->assertStringContainsString('line-height: 1.5', $badan);
        $this->assertStringContainsString('margin: 0', $badan);

        // Judul dokumen diketengahkan di kepala dokumen maupun margin cetak @page.
        $this->assertStringContainsString('text-align: center', $badan);
        $this->assertStringContainsString('@top-center', $badan);
        $this->assertStringContainsString('<title>Perawatan Honda Supra GTR 2019 - SIDadu</title>', $badan);
        $this->assertMatchesRegularExpression('#<header class="dokumen-kepala">\s*<h1>Perawatan Honda Supra GTR 2019 - SIDadu</h1>#', $badan);

        // Jeda 1 baris antar bagian di dalam satu halaman dan garis pemisah (2 baris total) antar sidebar.
        $this->assertStringContainsString('.pemisah-sidebar', $badan);
        $this->assertStringContainsString('border-top: 1px solid #000', $badan);
        $this->assertMatchesRegularExpression('#- ganti oli</p>\s*<div class="jeda" aria-hidden="true"></div>\s*<p>Bengkel terakhir:#', $badan);
        $this->assertMatchesRegularExpression('#Bengkel &lt;A&gt; &amp; &quot;B&quot;</p>\s*<div class="jeda" aria-hidden="true"></div>\s*<p>Terakhir servis:#', $badan);
        $this->assertMatchesRegularExpression('#Terakhir servis: 68000km / Mei</p>\s*<hr class="pemisah-sidebar">\s*<h3>Catatan Umum:</h3>#', $badan);
        $this->assertMatchesRegularExpression('#Nama atau sebutan kendaraan: Supra GTR</p>\s*<hr class="pemisah-sidebar">\s*<h2>Perawatan Dasar:</h2>\s*<h3>Oli Mesin:</h3>#', $badan);
        // Tidak ada garis pemisah sebelum halaman pertama (Ringkasan); total pemisah = 16 untuk 17 halaman.
        $this->assertSame(16, substr_count($badan, '<hr class="pemisah-sidebar">'));

        // Struktur grup dan halaman lengkap serta fallback gabungan & escaping bekerja.
        $this->assertStringContainsString('Ringkasan:', $badan);
        $this->assertStringContainsString('Catatan Umum:', $badan);
        $this->assertStringContainsString('Perawatan Dasar:', $badan);
        $this->assertStringContainsString('Oli Mesin:', $badan);
        $this->assertStringContainsString('Perawatan Lanjutan:', $badan);
        $this->assertStringContainsString('Komponen dan Modifikasi:', $badan);
        $this->assertStringContainsString('Terakhir diedit: 4 Desember 2026', $badan);
        $this->assertStringContainsString('Terakhir servis: 68000km / Mei', $badan);
        $this->assertStringContainsString('Bengkel terakhir: Bengkel &lt;A&gt; &amp; &quot;B&quot;', $badan);
        $this->assertStringNotContainsString('Bengkel <A>', $badan);
        $this->assertStringContainsString('Produk yang digunakan: Oli X --&gt; sintetis', $badan);

        // Kendaraan tidak dikenal menghasilkan 404.
        try {
            $this->get('kendaraan/perawatan/tidak-ada/ekspor-pdf');
            $this->fail('ekspor-pdf untuk kendaraan tidak dikenal seharusnya 404.');
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }

        // Database gagal menghasilkan 503 tanpa menampilkan dokumen kosong palsu.
        Database::forge($this->db)->dropTable('perawatan_nilai');
        $gagal = $this->get(self::DASAR . '/ekspor-pdf');
        $gagal->assertStatus(503);
        $gagal->assertSee('tidak dapat dimuat');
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
