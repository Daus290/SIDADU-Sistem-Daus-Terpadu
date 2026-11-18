<?php

namespace Tests\Feature;

use App\Libraries\ImporData;
use App\Models\CatatanModel;
use App\Models\PerawatanNilaiModel;
use CodeIgniter\Test\CIUnitTestCase;
use InvalidArgumentException;
use Tests\Support\DatabaseUjiTrait;

/**
 * Impor JSON privat: hanya mengisi yang kosong, konflik dipertahankan, impor ulang tidak menggandakan.
 * Hanya memakai data fiktif dan database uji.
 *
 * @internal
 */
final class ImporTest extends CIUnitTestCase
{
    use DatabaseUjiTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        return json_decode((string) file_get_contents(SUPPORTPATH . 'impor-fiktif.json'), true, 16, JSON_THROW_ON_ERROR);
    }

    private function nilai(string $halaman): array
    {
        return model(PerawatanNilaiModel::class)->ambil('supra-gtr-2019', $halaman);
    }

    public function testImporKeDatabaseKosongLaluUlangTanpaDuplikat(): void
    {
        $impor = new ImporData($this->data());

        $pratinjau = $impor->rencana($this->db);
        $this->assertCount(2, $pratinjau['perawatan']['ringkasan']['diisi']);
        $this->seeNumRecords(0, 'perawatan_nilai', []); // pratinjau tidak menulis

        $impor->tulis($this->db);

        $this->assertSame("FIKTIF baris satu\nFIKTIF baris dua", $this->nilai('ringkasan')['pekerjaan_selanjutnya']);
        $this->assertArrayNotHasKey('interval_servis', $this->nilai('ringkasan')); // nilai kosong di sumber tidak ditulis
        $this->assertSame("FIKTIF “kutip” 🙂\n\nparagraf dua", $this->nilai('oli-mesin')['catatan_lengkap']);
        $this->assertSame(['kunci' => 'fiktif-pengalaman', 'judul' => 'Fiktif Pengalaman', 'isi' => "FIKTIF isi satu\n\nFIKTIF paragraf <b>dua</b>"], model(CatatanModel::class)->ambil('kendaraan', 'fiktif-pengalaman'));
        $this->assertSame(['fiktif-pengalaman', 'fiktif-forum'], array_column(model(CatatanModel::class)->daftar('kendaraan'), 'kunci'));
        $this->seeNumRecords(0, 'catatan_buku', []); // Terakhir diedit tidak diisi

        // Impor ulang: semuanya "sama", tidak ada baris baru.
        $ulang = $impor->tulis($this->db);
        $this->assertSame([], $ulang['perawatan']['oli-mesin']['diisi']);
        $this->assertSame(['buat', 'buat'], [$pratinjau['catatan']['fiktif-pengalaman']['aksi'], $pratinjau['catatan']['fiktif-forum']['aksi']]);
        $this->assertSame('sama', $ulang['catatan']['fiktif-forum']['aksi']);
        $this->seeNumRecords(2, 'perawatan_nilai', []);
        $this->seeNumRecords(2, 'catatan_halaman', []);
    }

    public function testNilaiPenggunaTidakDitimpa(): void
    {
        $nilai = model(PerawatanNilaiModel::class);
        $nilai->simpan('supra-gtr-2019', 'oli-mesin', ['kapasitas' => 'Isian pengguna', 'harga' => '', 'produk' => 'Lain']);

        $catatan = model(CatatanModel::class);
        $catatan->simpanMenu('kendaraan', [['kunci' => '', 'judul' => 'Judul pengguna'], ['kunci' => '', 'judul' => 'Fiktif Forum']], [], '', CatatanModel::sidikMenu([], ''));
        // Ganti kunci menu pertama menjadi kunci impor, isi diisi pengguna; menu kedua tetap kosong.
        $this->db->table('catatan_halaman')->where('kunci', 'judul-pengguna')->update(['kunci' => 'fiktif-pengalaman', 'isi' => 'Isi pengguna']);

        $rencana = (new ImporData($this->data()))->tulis($this->db);

        $this->assertSame(['kapasitas'], $rencana['perawatan']['oli-mesin']['konflik']);
        $this->assertSame(['harga', 'catatan_lengkap'], array_keys($rencana['perawatan']['oli-mesin']['diisi']));
        $this->assertSame('Isian pengguna', $this->nilai('oli-mesin')['kapasitas']);
        $this->assertSame('FIKTIF Rp 2', $this->nilai('oli-mesin')['harga']); // kosong -> diisi
        $this->assertSame('Lain', $this->nilai('oli-mesin')['produk']);       // field lain utuh

        $this->assertSame('konflik', $rencana['catatan']['fiktif-pengalaman']['aksi']);
        $this->assertSame(['kunci' => 'fiktif-pengalaman', 'judul' => 'Judul pengguna', 'isi' => 'Isi pengguna'], $catatan->ambil('kendaraan', 'fiktif-pengalaman'));
        $this->assertSame('isi', $rencana['catatan']['fiktif-forum']['aksi']);
        $this->assertSame('FIKTIF forum', $catatan->ambil('kendaraan', 'fiktif-forum')['isi']);
        $this->seeNumRecords(2, 'catatan_halaman', []);
    }

    public function testFileTidakSesuaiKonfigurasiDitolak(): void
    {
        $ubah = [
            static fn (array $d): array => ['versi' => 2] + $d,
            static fn (array $d): array => array_replace($d, ['kendaraan' => 'beat-2023']),
            static function (array $d): array { $d['perawatan']['tidak-ada'] = ['x' => 'y']; return $d; },
            static function (array $d): array { $d['perawatan']['oli-mesin']['asing'] = 'y'; return $d; },
            static function (array $d): array { $d['perawatan']['catatan-umum'] = ['terakhir_diedit' => 'Nov']; return $d; },
            static function (array $d): array { $d['perawatan']['oli-mesin']['harga'] = "dua\nbaris"; return $d; },
            static function (array $d): array { $d['perawatan']['oli-mesin']['harga'] = 5; return $d; },
            static function (array $d): array { $d['catatan']['halaman'][1]['kunci'] = 'fiktif-pengalaman'; return $d; },
            static function (array $d): array { $d['catatan']['halaman'][0]['kunci'] = 'Bukan Kunci'; return $d; },
            static function (array $d): array { $d['catatan']['halaman'][0]['judul'] = ' '; return $d; },
            static function (array $d): array { $d['catatan']['halaman'][0]['isi'] = "a\r\nb"; return $d; },
            static function (array $d): array { unset($d['tinjau']); return $d; },
        ];

        foreach ($ubah as $i => $f) {
            try {
                new ImporData($f($this->data()));
                $this->fail("Variasi #{$i} seharusnya ditolak.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
