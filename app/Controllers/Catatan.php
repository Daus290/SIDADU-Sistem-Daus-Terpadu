<?php

namespace App\Controllers;

use App\Models\CatatanModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Dashboard Catatan kategori Kendaraan: Mode Baca, Edit Konten (?mode=konten), Edit Sidebar (?mode=sidebar).
 * Berbeda dari Perawatan: pengguna boleh menambah, mengganti nama, mengurutkan, dan menghapus menu.
 * Isi adalah teks biasa, selalu ditampilkan dengan escaping.
 *
 *   GET  /kendaraan/catatan            halaman pertama (atau keadaan kosong)
 *   GET  /kendaraan/catatan/{kunci}    satu halaman
 *   POST /kendaraan/catatan/{kunci}    simpan isi halaman
 *   POST /kendaraan/catatan            simpan susunan menu dan Terakhir diedit
 */
class Catatan extends BaseController
{
    private const BUKU = 'kendaraan';

    public const PANJANG_JUDUL = 100;
    public const PANJANG_ISI   = 200000;
    public const PANJANG_META  = 500;
    public const MAKS_MENU     = 200;

    public function index(): ResponseInterface|string
    {
        return $this->tampil(null);
    }

    public function halaman(string $kunci): ResponseInterface|string
    {
        $this->cekKunci($kunci);

        return $this->tampil($kunci);
    }

    public function eksporPdf(): ResponseInterface|string
    {
        $model = model(CatatanModel::class);

        try {
            $halaman = $model->ambilSemua(self::BUKU);
            $meta    = $model->terakhirDiedit(self::BUKU);
        } catch (Throwable $e) {
            $this->catat('mengekspor', $e);

            return $this->response->setStatusCode(503)->setBody(view('catatan/gagal', ['judul' => 'Catatan']));
        }

        return view('catatan/ekspor_pdf', [
            'judulDokumen'   => 'Catatan Kendaraan - SIDadu',
            'halaman'        => $halaman,
            'terakhirDiedit' => $meta,
            'kembaliUrl'     => site_url('kendaraan/catatan'),
        ]);
    }

    public function simpanIsi(string $kunci): RedirectResponse|ResponseInterface|string
    {
        $this->cekKunci($kunci);

        $kirim = $this->request->getPost() ?? [];
        unset($kirim[csrf_token()]);
        $isi  = $kirim['isi'] ?? null;
        $asal = $kirim['asal'] ?? null;

        if (array_keys($kirim) !== ['isi', 'asal'] && array_keys($kirim) !== ['asal', 'isi']) {
            return $this->tampil($kunci, ['mode' => 'konten', 'galat' => 'Belum tersimpan: permintaan tidak lengkap atau berisi isian yang tidak dikenali. Muat ulang halaman lalu coba lagi.', 'status' => 400, 'isiKirim' => is_string($isi) ? $isi : null, 'kunciForm' => true]);
        }

        if (! is_string($isi) || ! is_string($asal) || ! mb_check_encoding($isi, 'UTF-8')) {
            return $this->tampil($kunci, ['mode' => 'konten', 'galat' => 'Belum tersimpan: isian tidak sah.', 'status' => 400, 'kunciForm' => true]);
        }

        // Textarea browser mengirim CRLF (dan salinan teks lama bisa memuat CR); disimpan sebagai LF agar konsisten.
        $isi = str_replace(["\r\n", "\r"], "\n", $isi);

        if (mb_strlen($isi) > self::PANJANG_ISI) {
            return $this->tampil($kunci, ['mode' => 'konten', 'galat' => 'Belum tersimpan: isi melebihi ' . number_format(self::PANJANG_ISI, 0, ',', '.') . ' karakter.', 'status' => 400, 'isiKirim' => $isi, 'asalKirim' => $asal]);
        }

        try {
            $hasil = model(CatatanModel::class)->simpanIsi(self::BUKU, $kunci, $isi, $asal);
        } catch (Throwable $e) {
            $this->catat('menyimpan isi', $e);

            return $this->tampil($kunci, ['mode' => 'konten', 'galat' => 'Belum tersimpan karena database gagal. Tulisan Anda masih ada di bawah; coba Simpan lagi setelah database dapat diakses.', 'status' => 500, 'isiKirim' => $isi, 'asalKirim' => $asal]);
        }

        if ($hasil === 'tersimpan') {
            session()->setFlashdata('catatan_tersimpan', true);

            return redirect()->to($this->alamat($kunci));
        }

        $pesan = $hasil === 'bentrok'
            ? 'Belum tersimpan: isi halaman ini sudah berubah di tab atau perangkat lain sejak dibuka. Tulisan Anda ada di bawah untuk disalin; muat ulang halaman, lalu gabungkan perubahan.'
            : 'Belum tersimpan: menu ini sudah dihapus. Tulisan Anda ada di bawah untuk disalin.';

        return $this->tampil($hasil === 'bentrok' ? $kunci : null, ['mode' => 'konten', 'galat' => $pesan, 'status' => 409, 'isiKirim' => $isi, 'kunciForm' => true]);
    }

    public function simpanMenu(): RedirectResponse|ResponseInterface|string
    {
        $kirim = $this->request->getPost() ?? [];
        unset($kirim[csrf_token()]);

        $kunci   = $kirim['kunci'] ?? [];
        $judul   = $kirim['judul'] ?? [];
        $hapus   = $kirim['hapus'] ?? [];
        $meta    = $kirim['terakhir_diedit'] ?? null;
        $asal    = $kirim['asal'] ?? null;
        $kembali = $kirim['kembali'] ?? '';

        $sah = array_diff(array_keys($kirim), ['kunci', 'judul', 'hapus', 'terakhir_diedit', 'asal', 'kembali']) === []
            && is_array($kunci) && is_array($judul) && is_array($hapus)
            && array_is_list($kunci) && array_is_list($judul) && array_is_list($hapus)
            && count($kunci) === count($judul) && count($kunci) <= self::MAKS_MENU
            && is_string($meta) && is_string($asal) && is_string($kembali)
            && mb_check_encoding($meta, 'UTF-8');

        $susunan = [];
        if ($sah) {
            foreach ($kunci as $i => $k) {
                $j = $judul[$i];
                if (! is_string($k) || ! is_string($j) || ! mb_check_encoding($j, 'UTF-8') || ($k !== '' && preg_match(CatatanModel::POLA_KUNCI, $k) !== 1)) {
                    $sah = false;
                    break;
                }
                $susunan[] = ['kunci' => $k, 'judul' => trim($j)];
            }
            foreach ($hapus as $k) {
                $sah = $sah && is_string($k) && preg_match(CatatanModel::POLA_KUNCI, $k) === 1;
            }
        }

        if (! $sah) {
            return $this->tampil(null, ['mode' => 'sidebar', 'galatMenu' => 'Belum tersimpan: permintaan tidak sah. Muat ulang halaman lalu coba lagi.', 'status' => 400, 'menuTerkunci' => true]);
        }

        $ulang = ['mode' => 'sidebar', 'status' => 400, 'menuKirim' => $susunan, 'hapusKirim' => $hapus, 'metaKirim' => $meta, 'asalMenuKirim' => $asal];
        $kembali = preg_match(CatatanModel::POLA_KUNCI, $kembali) === 1 ? $kembali : null;

        foreach ($susunan as $m) {
            if ($m['judul'] === '') {
                return $this->tampil($kembali, $ulang + ['galatMenu' => 'Belum tersimpan: nama menu tidak boleh kosong.']);
            }
            if (mb_strlen($m['judul']) > self::PANJANG_JUDUL) {
                return $this->tampil($kembali, $ulang + ['galatMenu' => 'Belum tersimpan: nama menu maksimal ' . self::PANJANG_JUDUL . ' karakter.']);
            }
        }
        if (mb_strlen($meta) > self::PANJANG_META) {
            return $this->tampil($kembali, $ulang + ['galatMenu' => 'Belum tersimpan: Terakhir diedit maksimal ' . self::PANJANG_META . ' karakter.']);
        }

        try {
            $hasil = model(CatatanModel::class)->simpanMenu(self::BUKU, $susunan, $hapus, $meta, $asal);
        } catch (Throwable $e) {
            $this->catat('menyimpan menu', $e);

            return $this->tampil($kembali, ['status' => 500] + $ulang + ['galatMenu' => 'Belum tersimpan karena database gagal. Perubahan menu masih ada; coba Simpan lagi.']);
        }

        if ($hasil === 'bentrok') {
            return $this->tampil($kembali, ['status' => 409, 'menuTerkunci' => true] + $ulang + ['galatMenu' => 'Belum tersimpan: menu sudah berubah di tab atau perangkat lain. Muat ulang, lalu ulangi perubahan.']);
        }

        session()->setFlashdata('catatan_tersimpan', true);

        $tujuan = $kembali !== null && ! in_array($kembali, $hapus, true) ? $this->alamat($kembali) : site_url('kendaraan/catatan');

        return redirect()->to($tujuan);
    }

    /**
     * @param array<string, mixed> $opsi mode, galat, galatMenu, status, isiKirim, asalKirim, kunciForm,
     *                                   menuKirim, hapusKirim, metaKirim, asalMenuKirim, menuTerkunci
     */
    private function tampil(?string $kunci, array $opsi = []): ResponseInterface|string
    {
        $model = model(CatatanModel::class);

        try {
            $daftar = $model->daftar(self::BUKU);
            $meta   = $model->terakhirDiedit(self::BUKU);
            $aktif  = $kunci ?? ($daftar[0]['kunci'] ?? null);
            $hal    = $aktif === null ? null : $model->ambil(self::BUKU, $aktif);
        } catch (Throwable $e) {
            $this->catat('membaca', $e);

            return $this->response->setStatusCode(503)->setBody(view('catatan/gagal', ['judul' => 'Catatan']));
        }

        if ($kunci !== null && $hal === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mode = $opsi['mode'] ?? $this->request->getGet('mode');
        $mode = in_array($mode, ['konten', 'sidebar'], true) ? $mode : 'baca';
        if ($mode === 'konten' && $hal === null && ! isset($opsi['isiKirim'])) {
            $mode = 'baca';
        }

        $menu = array_map(fn (array $m): array => $m + ['url' => $this->alamat($m['kunci'])], $daftar);

        $html = view('catatan/halaman', [
            'judul'          => $hal['judul'] ?? 'Catatan',
            'halaman'        => $hal,
            'mode'           => $mode,
            'menu'           => $menu,
            'aktif'          => $hal['kunci'] ?? null,
            'aksiKonten'     => $hal === null ? null : $this->alamat($hal['kunci']),
            'isiForm'        => $opsi['isiKirim'] ?? ($hal['isi'] ?? ''),
            'asalForm'       => $opsi['asalKirim'] ?? CatatanModel::sidikIsi($hal['isi'] ?? ''),
            // Formulir isi disembunyikan (permintaan rusak, bentrok, menu terhapus); tulisan terkirim hanya untuk disalin.
            'kunciForm'      => $opsi['kunciForm'] ?? false,
            'tertahan'       => ($opsi['kunciForm'] ?? false) ? ($opsi['isiKirim'] ?? null) : null,
            // Di produksi, token CSRF kedaluwarsa dialihkan kembali ke sini dengan flash "error".
            'galat'          => $opsi['galat'] ?? (session()->getFlashdata('error') !== null
                ? 'Belum tersimpan karena halaman sudah terlalu lama dibuka atau tidak sah. Salin tulisan bila perlu, muat ulang, lalu ulangi.'
                : null),
            'tersimpan'      => ! isset($opsi['status']) && session()->getFlashdata('catatan_tersimpan') === true,
            // Edit Sidebar
            'menuEdit'       => $opsi['menuKirim'] ?? $daftar,
            'hapusEdit'      => $opsi['hapusKirim'] ?? [],
            'metaEdit'       => $opsi['metaKirim'] ?? $meta,
            'asalMenu'       => $opsi['asalMenuKirim'] ?? CatatanModel::sidikMenu($daftar, $meta),
            'menuTerkunci'   => $opsi['menuTerkunci'] ?? false,
            'galatMenu'      => $opsi['galatMenu'] ?? null,
            'terakhirDiedit' => $meta,
            'panjangJudul'   => self::PANJANG_JUDUL,
            'panjangIsi'     => self::PANJANG_ISI,
            'panjangMeta'    => self::PANJANG_META,
        ]);

        $status = $opsi['status'] ?? 200;

        return $status === 200 ? $html : $this->response->setStatusCode($status)->setBody($html);
    }

    private function cekKunci(string $kunci): void
    {
        if (strlen($kunci) > 64 || preg_match(CatatanModel::POLA_KUNCI, $kunci) !== 1) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    private function alamat(string $kunci): string
    {
        return site_url('kendaraan/catatan/' . $kunci);
    }

    /**
     * Log tanpa isi catatan.
     */
    private function catat(string $aksi, Throwable $e): void
    {
        log_message('error', 'Catatan: gagal {aksi}: {kelas}: {pesan}', ['aksi' => $aksi, 'kelas' => $e::class, 'pesan' => $e->getMessage()]);
    }
}
