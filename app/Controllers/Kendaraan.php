<?php

namespace App\Controllers;

use App\Models\PerawatanNilaiModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Perawatan;
use Throwable;

class Kendaraan extends BaseController
{
    /**
     * Daftar kendaraan ditentukan lewat kode, bukan lewat antarmuka.
     * Kunci array dipakai sebagai alamat: /kendaraan/perawatan/{kunci}
     */
    private const DAFTAR = [
        'supra-gtr-2019' => ['merek' => 'Honda', 'nama' => 'Supra GTR', 'tahun' => '2019', 'warna' => 'merah', 'ikon' => 'motor'],
        'beat-2023'      => ['merek' => 'Honda', 'nama' => 'Beat', 'tahun' => '2023', 'warna' => 'hitam', 'ikon' => 'motor'],
        'agya-2021'      => ['merek' => 'Toyota', 'nama' => 'Agya', 'tahun' => '2021', 'warna' => 'silver', 'ikon' => 'mobil'],
    ];

    public function index(): string
    {
        return view('kendaraan/kategori', ['judul' => 'Kendaraan']);
    }

    public function perawatan(): string
    {
        return view('kendaraan/pilih_kendaraan', [
            'judul'     => 'Perawatan',
            'kendaraan' => self::DAFTAR,
        ]);
    }

    /**
     * GET /kendaraan/perawatan/{kunci}           Ringkasan
     * GET /kendaraan/perawatan/{kunci}/{halaman} halaman lain
     */
    public function dashboard(string $kunci, ?string $halaman = null): ResponseInterface|string
    {
        $k = self::DAFTAR[$kunci] ?? throw PageNotFoundException::forPageNotFound();

        if (! isset(config(Perawatan::class)->halaman[$kunci])) {
            // Sementara: dashboard kendaraan ini belum dibuat.
            if ($halaman !== null) {
                throw PageNotFoundException::forPageNotFound();
            }

            return view('belum_tersedia', [
                'judul'       => "Perawatan {$k['nama']} {$k['tahun']}",
                'keterangan'  => 'Dashboard Perawatan akan dibuat pada tahap berikutnya.',
                'kembaliUrl'  => 'kendaraan/perawatan',
                'kembaliTeks' => 'Kembali ke Pilihan Kendaraan',
            ]);
        }

        $slug = $this->slugHalaman($kunci, $halaman);

        try {
            $nilai = model(PerawatanNilaiModel::class)->ambil($kunci, $slug);
        } catch (Throwable $e) {
            $this->catatGalat('membaca', $kunci, $slug, $e);

            // Formulir tidak ditampilkan, agar nilai kosong tidak sampai menimpa data tersimpan.
            return $this->tampil($kunci, $slug, null, 'Data halaman ini tidak dapat dimuat dari database. Formulir disembunyikan agar data yang tersimpan tidak tertimpa. Pastikan MariaDB berjalan, lalu muat ulang halaman.', 503);
        }

        return $this->tampil($kunci, $slug, $nilai);
    }

    /**
     * POST ke alamat yang sama dengan halamannya. CSRF diperiksa oleh filter global.
     */
    public function simpan(string $kunci, ?string $halaman = null): ResponseInterface|RedirectResponse|string
    {
        if (! isset(self::DAFTAR[$kunci], config(Perawatan::class)->halaman[$kunci])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $slug   = $this->slugHalaman($kunci, $halaman);
        $field  = config(Perawatan::class)->halaman[$kunci][$slug]['field'];
        $kirim  = $this->request->getPost() ?? [];
        unset($kirim[csrf_token()]);

        // Hanya nilai teks UTF-8 untuk field yang dikenali yang ikut ditampilkan kembali.
        $tampil = array_filter(
            array_intersect_key($kirim, $field),
            static fn ($v): bool => is_string($v) && mb_check_encoding($v, 'UTF-8'),
        );
        $galat  = $this->periksaKiriman($field, $kirim);

        if ($galat !== null) {
            // Semua field terkirim sebagai teks: formulir cukup diisi kiriman itu sendiri.
            if (array_diff_key($field, $tampil) === []) {
                return $this->tampil($kunci, $slug, $tampil, $galat, 400);
            }

            // Ada field yang tidak terkirim atau tidak sah: nilainya harus berasal dari data
            // tersimpan, bukan ditebak kosong.
            try {
                $tersimpan = model(PerawatanNilaiModel::class)->ambil($kunci, $slug);
            } catch (Throwable $e) {
                $this->catatGalat('membaca', $kunci, $slug, $e);

                // Tanpa formulir, Simpan berikutnya tidak bisa menimpa field yang hilang dengan kosong.
                // Tulisan yang terkirim tetap ditampilkan agar dapat disalin.
                return $this->tampil($kunci, $slug, null, $galat . ' Nilai tersimpan halaman ini juga tidak dapat dimuat, jadi formulir disembunyikan. Salin tulisan Anda di bawah, lalu muat ulang halaman setelah database dapat diakses.', 503, $tampil);
            }

            // Nilai kosong yang memang dikirim tetap dihormati; hanya field yang hilang diambil dari data tersimpan.
            return $this->tampil($kunci, $slug, array_replace($tersimpan, $tampil), $galat, 400);
        }

        try {
            model(PerawatanNilaiModel::class)->simpan($kunci, $slug, $tampil);
        } catch (Throwable $e) {
            $this->catatGalat('menyimpan', $kunci, $slug, $e);

            return $this->tampil($kunci, $slug, $tampil, 'Data belum tersimpan karena database gagal atau data tersimpan halaman ini tidak dapat dibaca. Isian Anda masih ada di formulir; pastikan MariaDB berjalan lalu tekan Simpan lagi.', 500);
        }

        session()->setFlashdata('tersimpan', true);

        return redirect()->to($this->alamat($kunci, $slug));
    }

    /**
     * POST /kendaraan/perawatan/{kunci}/metadata/terakhir-diedit, dikirim editor sidebar lewat fetch.
     * Hanya kunci "Terakhir diedit" yang ditimpa; field lain di halaman sumbernya dan halaman lain
     * tetap utuh (model menggabungkan dengan data tersimpan dalam satu transaksi).
     * Nilai teks bebas disimpan apa adanya: tidak di-trim, tidak diurai sebagai tanggal.
     * Respons selalu JSON dan memuat token CSRF baru untuk formulir lain di halaman.
     */
    public function simpanTerakhirDiedit(string $kunci): ResponseInterface
    {
        $cfg = config(Perawatan::class);

        if (! isset(self::DAFTAR[$kunci], $cfg->halaman[$kunci])) {
            throw PageNotFoundException::forPageNotFound();
        }

        [$halaman, $fieldKunci] = $cfg->terakhirDiedit;
        $kirim = $this->request->getPost() ?? [];
        unset($kirim[csrf_token()]);
        $nilai = $kirim[$fieldKunci] ?? null;

        if (array_keys($kirim) !== [$fieldKunci] || ! is_string($nilai) || ! mb_check_encoding($nilai, 'UTF-8')) {
            return $this->jawabMetadata(400, 'Belum tersimpan: permintaan tidak sah. Muat ulang halaman lalu coba lagi.');
        }

        if (mb_strlen($nilai) > $cfg->panjangTeks) {
            return $this->jawabMetadata(400, 'Belum tersimpan: maksimal ' . number_format($cfg->panjangTeks, 0, ',', '.') . ' karakter.');
        }

        try {
            model(PerawatanNilaiModel::class)->simpan($kunci, $halaman, [$fieldKunci => $nilai]);
        } catch (Throwable $e) {
            $this->catatGalat('menyimpan', $kunci, $halaman . ' (terakhir diedit)', $e);

            return $this->jawabMetadata(500, 'Belum tersimpan karena database gagal atau data Catatan Umum tidak dapat dibaca. Tulisan Anda masih ada; coba Simpan lagi setelah MariaDB berjalan.');
        }

        return $this->jawabMetadata(200, null, $nilai);
    }

    /**
     * Pesan galat tidak memuat isi catatan. Token CSRF sudah diganti saat request ini diverifikasi,
     * jadi token baru ikut dikirim agar formulir utama yang belum disimpan tetap bisa dikirim.
     */
    private function jawabMetadata(int $status, ?string $pesan, ?string $nilai = null): ResponseInterface
    {
        $data = $pesan === null ? ['ok' => true, 'nilai' => $nilai] : ['ok' => false, 'pesan' => $pesan];
        $data['csrf'] = ['nama' => csrf_token(), 'hash' => csrf_hash()];

        return $this->response->setStatusCode($status)->setJSON($data);
    }

    /**
     * Ringkasan hanya punya satu alamat: /kendaraan/perawatan/{kunci}.
     * Nama halaman hanya dicocokkan dengan kunci konfigurasi, tidak pernah dipakai sebagai path.
     */
    private function slugHalaman(string $kunci, ?string $halaman): string
    {
        if ($halaman === null) {
            return 'ringkasan';
        }

        if ($halaman === 'ringkasan' || ! isset(config(Perawatan::class)->halaman[$kunci][$halaman])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $halaman;
    }

    /**
     * Kiriman harus memuat tepat semua field halaman, masing-masing teks.
     * Nilai kosong dan "0" sah dan tetap disimpan apa adanya.
     *
     * @param array<string, array<string, string>> $field
     * @param array<array-key, mixed>              $kirim
     */
    private function periksaKiriman(array $field, array $kirim): ?string
    {
        $cfg = config(Perawatan::class);

        if (array_diff_key($kirim, $field) !== []) {
            return 'Data belum tersimpan: permintaan berisi isian yang tidak dikenali.';
        }

        if (array_diff_key($field, $kirim) !== []) {
            return 'Data belum tersimpan: permintaan tidak lengkap. Muat ulang halaman lalu coba lagi.';
        }

        foreach ($field as $kunciField => $f) {
            $nilai = $kirim[$kunciField];
            $batas = ($f['tipe'] ?? 'teks') === 'area' ? $cfg->panjangArea : $cfg->panjangTeks;

            if (! is_string($nilai) || ! mb_check_encoding($nilai, 'UTF-8')) {
                return "Data belum tersimpan: isian \"{$f['label']}\" tidak sah.";
            }

            if (mb_strlen($nilai) > $batas) {
                return "Data belum tersimpan: isian \"{$f['label']}\" melebihi " . number_format($batas, 0, ',', '.') . ' karakter.';
            }
        }

        return null;
    }

    /**
     * Log hanya memuat halaman dan jenis galat, tidak memuat isi catatan.
     */
    private function catatGalat(string $aksi, string $kunci, string $slug, Throwable $e): void
    {
        log_message('error', 'Gagal {aksi} nilai Perawatan {kunci}/{slug}: {kelas}: {pesan}', [
            'aksi'  => $aksi,
            'kunci' => $kunci,
            'slug'  => $slug,
            'kelas' => $e::class,
            'pesan' => $e->getMessage(),
        ]);
    }

    /**
     * @param array<string, string>|null $nilai     null: data gagal dimuat, formulir tidak ditampilkan.
     * @param array<string, string>      $tertahan  tulisan terkirim yang belum tersimpan, ditampilkan baca saja saat formulir disembunyikan.
     */
    private function tampil(string $kunci, string $slug, ?array $nilai, ?string $galat = null, int $status = 200, array $tertahan = []): ResponseInterface|string
    {
        $cfg     = config(Perawatan::class);
        $halaman = $cfg->halaman[$kunci];
        $k       = self::DAFTAR[$kunci];

        $menu = [];
        foreach ($halaman as $s => $h) {
            $menu[$s] = ['label' => $h['menu'], 'grup' => $h['grup'] ?? null, 'url' => $this->alamat($kunci, $s)];
        }

        // null: gagal dibaca. Sidebar lalu menampilkan keterangan tanpa editor, agar kegagalan baca
        // tidak terlihat sebagai nilai kosong yang kemudian disimpan.
        [$halamanDiedit, $fieldDiedit] = $cfg->terakhirDiedit;
        try {
            $terakhirDiedit = model(PerawatanNilaiModel::class)->ambil($kunci, $halamanDiedit)[$fieldDiedit] ?? '';
        } catch (Throwable $e) {
            $this->catatGalat('membaca', $kunci, $halamanDiedit . ' (terakhir diedit)', $e);
            $terakhirDiedit = null;
        }

        $html = view('perawatan/halaman', [
            'judul'          => $halaman[$slug]['judul'] ?? $halaman[$slug]['menu'],
            'grup'           => $halaman[$slug]['grup'] ?? null,
            'field'          => $halaman[$slug]['field'],
            'nilai'          => $nilai,
            'tertahan'       => array_filter($tertahan, static fn (string $v): bool => $v !== ''),
            'galat'          => $galat ?? (session()->getFlashdata('error') !== null
                ? 'Data belum tersimpan karena formulir kedaluwarsa atau tidak sah. Muat ulang halaman, isi kembali, lalu Simpan.'
                : null),
            'tersimpan'      => $galat === null && session()->getFlashdata('tersimpan') === true,
            'aksi'           => $this->alamat($kunci, $slug),
            'panjangTeks'    => $cfg->panjangTeks,
            'panjangArea'    => $cfg->panjangArea,
            'kendaraan'      => $k,
            'menu'           => $menu,
            'aktif'          => $slug,
            'sumber'         => $cfg->sumber[$kunci] ?? [],
            'terakhirDiedit' => $terakhirDiedit,
            'aksiDiedit'     => site_url('kendaraan/perawatan/' . $kunci . '/metadata/terakhir-diedit'),
            'grupTerbuka'    => $this->grupTerbuka(),
            'jalurGrup'      => parse_url($this->alamat($kunci, 'ringkasan'), PHP_URL_PATH),
        ]);

        return $status === 200 ? $html : $this->response->setStatusCode($status)->setBody($html);
    }

    /**
     * Grup sidebar yang terbuka di halaman sebelumnya (cookie sesi "sd_grup" dari dashboard.js,
     * misalnya "2.3"), agar sidebar halaman baru tidak melompat saat berpindah halaman.
     * Hanya memengaruhi tampilan; nilai selain nomor grup diabaikan.
     *
     * @return list<int>
     */
    private function grupTerbuka(): array
    {
        $nilai = $this->request->getCookie('sd_grup');

        if (! is_string($nilai) || preg_match('/^\d{1,2}(\.\d{1,2}){0,19}$/', $nilai) !== 1) {
            return [];
        }

        return array_map(intval(...), explode('.', $nilai));
    }

    private function alamat(string $kunci, string $slug): string
    {
        return site_url('kendaraan/perawatan/' . $kunci . ($slug === 'ringkasan' ? '' : '/' . $slug));
    }
}
