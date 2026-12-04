<?php

namespace Tests\Feature;

use App\Models\CatatanModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Config\Database;
use Tests\Support\AksesUjiTrait;
use Tests\Support\DatabaseUjiTrait;

/**
 * Dashboard Catatan: Mode Baca, Edit Konten, Edit Sidebar, dan ketahanan datanya.
 *
 * @internal
 */
final class CatatanTest extends CIUnitTestCase
{
    use AksesUjiTrait;
    use DatabaseUjiTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bukaAksesUji();
    }

    private function model(): CatatanModel
    {
        return model(CatatanModel::class);
    }

    private function asalMenu(): string
    {
        return CatatanModel::sidikMenu($this->model()->daftar('kendaraan'), $this->model()->terakhirDiedit('kendaraan'));
    }

    /**
     * @param list<array{0: string, 1: string}> $susunan [kunci, judul]
     * @param list<string>                      $hapus
     */
    private function kirimMenu(array $susunan, array $hapus = [], string $meta = '', ?string $asal = null, string $kembali = ''): TestResponse
    {
        return $this->post('kendaraan/catatan', [
            'kunci'           => array_column($susunan, 0),
            'judul'           => array_column($susunan, 1),
            'hapus'           => $hapus,
            'terakhir_diedit' => $meta,
            'asal'            => $asal ?? $this->asalMenu(),
            'kembali'         => $kembali,
            csrf_token()      => csrf_hash(),
        ]);
    }

    private function kirimIsi(string $kunci, string $isi, ?string $asal = null): TestResponse
    {
        $asal ??= CatatanModel::sidikIsi($this->model()->ambil('kendaraan', $kunci)['isi'] ?? '');

        return $this->post('kendaraan/catatan/' . $kunci, ['isi' => $isi, 'asal' => $asal, csrf_token() => csrf_hash()]);
    }

    private function siapkanDua(): void
    {
        $hasil = $this->kirimMenu([['', 'Contoh Pengalaman'], ['', 'Contoh Forum']], [], 'Contoh November');
        $hasil->assertRedirectTo(site_url('kendaraan/catatan'));
        $hasil->assertSessionHas('catatan_tersimpan', true);
    }

    public function testKeadaanKosong(): void
    {
        $hasil = $this->get('kendaraan/catatan');

        $hasil->assertOK();
        $hasil->assertSee('KENDARAAN');
        $hasil->assertSee('Belum ada catatan');
        $hasil->assertSee('Kembali ke Kategori');
        $hasil->assertSee('Terakhir diedit: ...');
        $this->assertMatchesRegularExpression('#href="[^"]*/kendaraan/catatan\?mode=sidebar" aria-label="Edit sidebar"#', $hasil->getBody());
        $this->assertStringContainsString('class="tema-catatan"', $hasil->getBody());
    }

    public function testTambahMenuDanTerakhirDiedit(): void
    {
        $this->siapkanDua();

        $this->assertSame([
            ['kunci' => 'contoh-pengalaman', 'judul' => 'Contoh Pengalaman'],
            ['kunci' => 'contoh-forum', 'judul' => 'Contoh Forum'],
        ], $this->model()->daftar('kendaraan'));
        $this->assertSame('Contoh November', $this->model()->terakhirDiedit('kendaraan'));

        $hasil = $this->get('kendaraan/catatan');
        $hasil->assertSee('Terakhir diedit: Contoh November');
        $hasil->assertSee('Halaman ini masih kosong');
        $this->assertMatchesRegularExpression('#class="menu-tautan aktif" href="[^"]*/kendaraan/catatan/contoh-pengalaman" aria-current="page"#', $hasil->getBody());

        // Judul sama diberi akhiran agar kunci unik.
        $asal = $this->asalMenu();
        $this->kirimMenu([['contoh-pengalaman', 'Contoh Pengalaman'], ['contoh-forum', 'Contoh Forum'], ['', 'Contoh Forum']], [], 'Contoh November', $asal);
        $this->assertSame('contoh-forum-2', $this->model()->daftar('kendaraan')[2]['kunci']);
    }

    public function testEditKontenSimpanBacaDanEscape(): void
    {
        $this->siapkanDua();

        $form = $this->get('kendaraan/catatan/contoh-forum?mode=konten');
        $form->assertOK();
        $this->assertMatchesRegularExpression('#<textarea [^>]*id="isi" name="isi"#', $form->getBody());

        $isi = "Paragraf satu\r\nbaris dua <script>x()</script>\r\n\r\nParagraf \"dua\" 🙂\n\n  berindentasi";
        $this->kirimIsi('contoh-forum', $isi)->assertRedirectTo(site_url('kendaraan/catatan/contoh-forum'));

        $tersimpan = $this->model()->ambil('kendaraan', 'contoh-forum')['isi'];
        $this->assertSame(str_replace("\r\n", "\n", $isi), $tersimpan);

        $baca = $this->get('kendaraan/catatan/contoh-forum');
        $badan = (string) $baca->response()->getBody();
        $this->assertSame(3, substr_count($badan, 'class="artikel-blok" data-cari'));
        $this->assertStringNotContainsString('<script>x()', $badan);
        $this->assertStringContainsString('&lt;script&gt;x()&lt;/script&gt;', $badan);
        $this->assertStringContainsString('  berindentasi</p>', $badan);

        // Isi boleh dikosongkan.
        $this->kirimIsi('contoh-forum', '')->assertRedirectTo(site_url('kendaraan/catatan/contoh-forum'));
        $this->assertSame('', $this->model()->ambil('kendaraan', 'contoh-forum')['isi']);
        // Halaman lain tidak berubah.
        $this->assertSame('', $this->model()->ambil('kendaraan', 'contoh-pengalaman')['isi']);
    }

    public function testTanpaPlaceholderJumlahBarisKosongDanSimbolPanahUtuh(): void
    {
        $this->siapkanDua();

        // Tidak ada atribut placeholder di halaman Catatan (baca, konten, sidebar),
        // sementara kotak pencarian tetap punya aria-label.
        foreach (['kendaraan/catatan/contoh-forum', 'kendaraan/catatan/contoh-forum?mode=konten', 'kendaraan/catatan/contoh-forum?mode=sidebar'] as $url) {
            $badan = (string) $this->get($url)->response()->getBody();
            $this->assertStringNotContainsString('placeholder=', $badan, $url);
        }
        $badanBaca = (string) $this->get('kendaraan/catatan/contoh-forum')->response()->getBody();
        $this->assertStringContainsString('id="cari-menu" type="search" aria-label="Cari menu"', $badanBaca);
        $this->assertStringContainsString('id="cari-halaman" type="search" aria-label="Cari di halaman ini"', $badanBaca);

        // 1 baris kosong, 2 baris kosong, dan simbol panah/salinan Google Keep tersimpan & tampil utuh.
        $isi = "tes tes\ntes\n\ntes --> panah ==> ganda\n\n\ntes -> => <--> <==> → ⇒ • ✓ <= >= <>";
        $this->kirimIsi('contoh-forum', str_replace("\n", "\r\n", $isi))
            ->assertRedirectTo(site_url('kendaraan/catatan/contoh-forum'));

        $this->assertSame($isi, $this->model()->ambil('kendaraan', 'contoh-forum')['isi']);

        $tampil = (string) $this->get('kendaraan/catatan/contoh-forum')->response()->getBody();
        $this->assertSame(3, substr_count($tampil, 'class="artikel-blok" data-cari'));
        // 1 jeda setelah blok 1 + 2 jeda setelah blok 2 = total 3 .artikel-jeda.
        $this->assertSame(3, substr_count($tampil, '<div class="artikel-jeda" aria-hidden="true"></div>'));
        $this->assertStringContainsString('tes --&gt; panah ==&gt; ganda', $tampil);
        $this->assertStringContainsString('tes -&gt; =&gt; &lt;--&gt; &lt;==&gt; → ⇒ • ✓ &lt;= &gt;= &lt;&gt;', $tampil);
    }

    public function testIsiBentrokTidakMenimpa(): void
    {
        $this->siapkanDua();
        $asalLama = CatatanModel::sidikIsi('');
        $this->kirimIsi('contoh-forum', 'Versi tab lain');

        $hasil = $this->kirimIsi('contoh-forum', 'Tulisan tab lama', $asalLama);
        $hasil->assertStatus(409);
        $hasil->assertDontSee('Data tersimpan');
        $badan = (string) $hasil->response()->getBody();
        $this->assertStringContainsString('Tulisan tab lama</textarea>', $badan);
        $this->assertStringNotContainsString('name="isi"', $badan);
        $this->assertSame('Versi tab lain', $this->model()->ambil('kendaraan', 'contoh-forum')['isi']);
    }

    public function testGantiNamaUrutkanDanHapusSekaligus(): void
    {
        $this->siapkanDua();
        $this->kirimIsi('contoh-pengalaman', 'Isi pengalaman');
        $this->kirimIsi('contoh-forum', 'Isi forum');

        $this->kirimMenu([['contoh-forum', ' Forum Baru '], ['', 'Contoh Ketiga']], ['contoh-pengalaman'], 'Contoh Desember', null, 'contoh-pengalaman')
            ->assertRedirectTo(site_url('kendaraan/catatan'));

        $this->assertSame([
            ['kunci' => 'contoh-forum', 'judul' => 'Forum Baru'],
            ['kunci' => 'contoh-ketiga', 'judul' => 'Contoh Ketiga'],
        ], $this->model()->daftar('kendaraan'));
        // Kunci dan isi tetap walau nama diganti; yang dihapus hilang beserta isinya.
        $this->assertSame('Isi forum', $this->model()->ambil('kendaraan', 'contoh-forum')['isi']);
        $this->assertNull($this->model()->ambil('kendaraan', 'contoh-pengalaman'));
        $this->assertSame('Contoh Desember', $this->model()->terakhirDiedit('kendaraan'));
    }

    public function testMenuBasiAtauTidakKonsistenDitolak(): void
    {
        $this->siapkanDua();
        $asalLama = $this->asalMenu();
        $this->kirimMenu([['contoh-pengalaman', 'Diganti di tab lain'], ['contoh-forum', 'Contoh Forum']], [], 'Contoh November');
        $sebelum = $this->model()->daftar('kendaraan');

        // Sidik lama.
        $hasil = $this->kirimMenu([['contoh-pengalaman', 'Tab lama'], ['contoh-forum', 'Contoh Forum']], [], 'Contoh November', $asalLama);
        $hasil->assertStatus(409);
        $hasil->assertDontSee('Data tersimpan');
        $this->assertStringNotContainsString('class="diedit-simpan" type="submit"', (string) $hasil->response()->getBody());

        // Menu lama hilang tanpa ditandai hapus, kunci asing, atau kunci ganda.
        foreach ([
            [[['contoh-pengalaman', 'A']], []],
            [[['contoh-pengalaman', 'A'], ['contoh-forum', 'B'], ['tidak-ada', 'C']], []],
            [[['contoh-pengalaman', 'A'], ['contoh-pengalaman', 'B']], ['contoh-forum']],
            [[['contoh-pengalaman', 'A'], ['contoh-forum', 'B']], ['contoh-forum']],
        ] as [$susunan, $hapus]) {
            $this->kirimMenu($susunan, $hapus, 'Contoh November')->assertStatus(409);
        }

        $this->assertSame($sebelum, $this->model()->daftar('kendaraan'));
    }

    public function testValidasiMenu(): void
    {
        $this->siapkanDua();
        $sebelum = $this->model()->daftar('kendaraan');

        $hasil = $this->kirimMenu([['contoh-pengalaman', '   '], ['contoh-forum', 'Contoh Forum'], ['', 'Menu Baru Pengguna']]);
        $hasil->assertStatus(400);
        $hasil->assertSee('nama menu tidak boleh kosong');
        // Perubahan yang dikirim tetap tampil di formulir untuk diperbaiki.
        $hasil->assertSee('value="Menu Baru Pengguna"', null);

        $this->kirimMenu([['contoh-pengalaman', str_repeat('a', 101)], ['contoh-forum', 'B']])->assertStatus(400);
        $this->kirimMenu([['contoh-pengalaman', 'A'], ['contoh-forum', 'B']], [], str_repeat('x', 501))->assertStatus(400);
        $this->kirimMenu([['Bukan Kunci', 'A']])->assertStatus(400);

        $hasil = $this->post('kendaraan/catatan', ['kunci' => ['contoh-forum'], 'judul' => [], 'terakhir_diedit' => '', 'asal' => $this->asalMenu(), csrf_token() => csrf_hash()]);
        $hasil->assertStatus(400);
        $hasil = $this->post('kendaraan/catatan', ['kunci' => [], 'judul' => [], 'terakhir_diedit' => '', 'asal' => '', 'asing' => 'x', csrf_token() => csrf_hash()]);
        $hasil->assertStatus(400);

        $this->assertSame($sebelum, $this->model()->daftar('kendaraan'));
    }

    public function testValidasiIsi(): void
    {
        $this->siapkanDua();

        $this->post('kendaraan/catatan/contoh-forum', ['isi' => 'x', csrf_token() => csrf_hash()])->assertStatus(400);
        $this->post('kendaraan/catatan/contoh-forum', ['isi' => 'x', 'asal' => '', 'asing' => '1', csrf_token() => csrf_hash()])->assertStatus(400);
        $this->post('kendaraan/catatan/contoh-forum', ['isi' => ['x'], 'asal' => CatatanModel::sidikIsi(''), csrf_token() => csrf_hash()])->assertStatus(400);
        $this->kirimIsi('contoh-forum', "\xC3\x28")->assertStatus(400);
        $this->kirimIsi('contoh-forum', str_repeat('a', 200001))->assertStatus(400);

        $this->assertSame('', $this->model()->ambil('kendaraan', 'contoh-forum')['isi']);
    }

    public function testAlamatDanCsrf(): void
    {
        $this->siapkanDua();

        foreach (['kendaraan/catatan/tidak-ada', 'kendaraan/catatan/Huruf-Besar', 'kendaraan/catatan/a--b'] as $alamat) {
            try {
                $this->get($alamat);
                $this->fail($alamat . ' seharusnya 404');
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->expectException(SecurityException::class);
        $this->post('kendaraan/catatan/contoh-forum', ['isi' => 'x', 'asal' => CatatanModel::sidikIsi('')]);
    }

    public function testDatabaseGagalTidakMenampilkanFormulir(): void
    {
        Database::forge($this->db)->dropTable('catatan_halaman');

        $hasil = $this->get('kendaraan/catatan?mode=sidebar');
        $hasil->assertStatus(503);
        $hasil->assertSee('tidak dapat dimuat');
        $this->assertStringNotContainsString('<form class="menu-atur"', (string) $hasil->response()->getBody());
    }

    public function testCatatanTerpisahDariPerawatan(): void
    {
        $this->siapkanDua();
        $this->kirimIsi('contoh-forum', 'Isi forum');

        $this->seeNumRecords(0, 'perawatan_nilai', []);
        $this->get('kendaraan/perawatan/supra-gtr-2019')->assertOK();
    }

    public function testEksporPdfCatatanMemuatSeluruhHalamanFormatCourierDanEscape(): void
    {
        // Tombol Ekspor PDF tampil di sidebar mode baca, tidak di mode Edit Sidebar.
        $baca = $this->get('kendaraan/catatan');
        $baca->assertOK();
        $baca->assertSee('Ekspor PDF');
        $this->assertMatchesRegularExpression('#href="[^"]*/kendaraan/catatan/ekspor-pdf"#', (string) $baca->response()->getBody());
        $this->assertStringNotContainsString('/kendaraan/catatan/ekspor-pdf', (string) $this->get('kendaraan/catatan?mode=sidebar')->response()->getBody());

        // Keadaan kosong tetap bisa dibuka tanpa galat.
        $kosong = $this->get('kendaraan/catatan/ekspor-pdf');
        $kosong->assertOK();
        $kosong->assertSee('Belum ada catatan.');

        // Siapkan dua halaman catatan + menu bernama "Ekspor PDF" tidak boleh bentrok dengan rute ekspor-pdf.
        $this->siapkanDua();
        $this->kirimMenu(
            [['contoh-pengalaman', 'Contoh Pengalaman'], ['contoh-forum', 'Contoh Forum'], ['', 'Ekspor PDF']],
            [],
            '4 Desember 2026',
        )->assertRedirectTo(site_url('kendaraan/catatan'));
        $this->assertSame('ekspor-pdf-2', $this->model()->daftar('kendaraan')[2]['kunci']);

        $this->kirimIsi('contoh-pengalaman', "Baris satu --> panah\n\nBaris dua <script>x()</script> & \"kutip\"");
        // contoh-forum dibiarkan kosong agar teruji menampilkan "-".

        $hasil = $this->get('kendaraan/catatan/ekspor-pdf');
        $hasil->assertOK();
        $badan = (string) $hasil->response()->getBody();

        // Format cetak Courier New 12pt, line-height 1.5, margin 0, judul rata tengah memakai "-".
        $this->assertStringContainsString('Courier New', $badan);
        $this->assertStringContainsString('font-size: 12pt', $badan);
        $this->assertStringContainsString('line-height: 1.5', $badan);
        $this->assertStringContainsString('margin: 0', $badan);
        $this->assertStringContainsString('text-align: center', $badan);
        $this->assertStringContainsString('@top-center', $badan);
        $this->assertStringContainsString('<title>Catatan Kendaraan - SIDadu</title>', $badan);
        $this->assertMatchesRegularExpression('#<header class="dokumen-kepala">\s*<h1>Catatan Kendaraan - SIDadu</h1>\s*<p>Terakhir diedit: 4 Desember 2026</p>#', $badan);

        // Pemisah antar sidebar (2 garis pemisah untuk 3 halaman) dan escaping bekerja.
        $this->assertStringContainsString('border-top: 1px solid #000', $badan);
        $this->assertSame(2, substr_count($badan, '<hr class="pemisah-sidebar">'));
        $this->assertStringContainsString('<h2>Contoh Pengalaman:</h2>', $badan);
        $this->assertStringContainsString("Baris satu --&gt; panah\n\nBaris dua &lt;script&gt;x()&lt;/script&gt; &amp; &quot;kutip&quot;</p>", $badan);
        $this->assertStringNotContainsString('<script>x()', $badan);
        $this->assertMatchesRegularExpression('#<hr class="pemisah-sidebar">\s*<h2>Contoh Forum:</h2>\s*<p>-</p>#', $badan);

        // Database gagal menghasilkan 503 tanpa dokumen kosong palsu.
        Database::forge($this->db)->dropTable('catatan_halaman');
        $gagal = $this->get('kendaraan/catatan/ekspor-pdf');
        $gagal->assertStatus(503);
        $gagal->assertSee('tidak dapat dimuat');
    }
}
