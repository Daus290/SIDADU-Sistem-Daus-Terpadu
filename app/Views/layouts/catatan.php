<?php
/**
 * Kerangka Dashboard Catatan: sidebar jingga tua dan artikel di kanan.
 * Memakai gaya dashboard.css yang sama dengan Perawatan; warna diganti lewat .tema-catatan.
 *
 * Data: $judul, $menu (kunci, judul, url), $aktif, $mode ('baca'|'konten'|'sidebar'), $terakhirDiedit,
 *       untuk Edit Sidebar: $menuEdit, $judulAsli, $hapusEdit, $metaEdit, $asalMenu, $menuTerkunci, $galatMenu
 */
$alamatIni  = $aktif === null ? site_url('kendaraan/catatan') : site_url('kendaraan/catatan/' . $aktif);
$editSidebar = $mode === 'sidebar';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc($judul) ?> · Catatan Kendaraan · SIDadu</title>
    <link rel="preload" href="<?= base_url('assets/fonts/inter/inter-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= base_url('assets/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/sidadu.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/catatan.css') ?>">
</head>
<body class="tema-catatan">
<header class="dasbor-bar d-lg-none">
    <span class="dasbor-bar-nama">Catatan Kendaraan</span>
    <button class="dasbor-bar-tombol" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar">
        <?= view('partials/ikon_ui', ['nama' => 'menu']) ?>
        Menu
    </button>
</header>

<div class="dasbor">
    <aside class="offcanvas-lg offcanvas-start sidebar" id="sidebar" tabindex="-1" aria-label="Navigasi Catatan">
        <div class="offcanvas-header d-lg-none">
            <button class="btn-close btn-close-white" type="button" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup menu"></button>
        </div>

        <div class="sidebar-isi">
            <div class="sidebar-kepala">
                <div class="sidebar-identitas">
                    <span class="sidebar-modul">KENDARAAN</span>
                    <span>Catatan</span>
                </div>
                <?php if (! $editSidebar): ?>
                    <a class="ikon-tombol" href="<?= esc($alamatIni . '?mode=sidebar', 'attr') ?>" aria-label="Edit sidebar" title="Edit sidebar">
                        <?= view('partials/ikon_ui', ['nama' => 'pensil']) ?>
                    </a>
                <?php endif ?>
            </div>

            <?php if (! $editSidebar): ?>
                <div class="kotak-cari sidebar-cari">
                    <?= view('partials/ikon_ui', ['nama' => 'cari']) ?>
                    <input class="form-control" id="cari-menu" type="search" aria-label="Cari menu" autocomplete="off">
                </div>

                <nav class="sidebar-menu" aria-label="Menu Catatan">
                    <ul class="menu" id="menu-catatan">
                        <?php foreach ($menu as $m): ?>
                            <li>
                                <a class="menu-tautan<?= $m['kunci'] === $aktif ? ' aktif' : '' ?>" href="<?= esc($m['url'], 'attr') ?>"<?= $m['kunci'] === $aktif ? ' aria-current="page"' : '' ?>>
                                    <span class="menu-label"><?= esc($m['judul']) ?></span>
                                </a>
                            </li>
                        <?php endforeach ?>
                    </ul>
                    <p class="menu-kosong" id="menu-kosong"<?= $menu === [] ? '' : ' hidden' ?>><?= $menu === [] ? 'Belum ada menu.' : 'Menu tidak ditemukan.' ?></p>
                </nav>

                <div class="sidebar-ekspor">
                    <a class="sidebar-ekspor-tombol" href="<?= site_url('kendaraan/catatan/ekspor-pdf') ?>" target="_blank" rel="noopener">Ekspor PDF</a>
                </div>
            <?php else: ?>
                <?php /* Edit Sidebar: perubahan baru berlaku setelah Simpan; Batal kembali tanpa menyimpan. */ ?>
                <form class="menu-atur" id="menu-atur" method="post" action="<?= site_url('kendaraan/catatan') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="asal" value="<?= esc($asalMenu, 'attr') ?>">
                    <input type="hidden" name="kembali" value="<?= esc($aktif ?? '', 'attr') ?>">
                    <p class="atur-judul-bagian" id="atur-keterangan">Atur menu</p>

                    <?php if ($galatMenu !== null): ?>
                        <p class="atur-pesan" role="alert"><?= esc($galatMenu) ?></p>
                    <?php endif ?>

                    <ul class="atur-daftar" id="atur-daftar" aria-describedby="atur-keterangan">
                        <?php foreach ($menuEdit as $i => $m): ?>
                            <?php $nama = $m['judul'] !== '' ? $m['judul'] : 'menu baru'; ?>
                            <li class="atur-baris" data-kunci="<?= esc($m['kunci'], 'attr') ?>">
                                <button class="atur-pegangan" type="button" aria-label="Pindahkan <?= esc($nama, 'attr') ?> (panah atas/bawah)" title="Seret untuk mengurutkan">
                                    <?= view('partials/ikon_ui', ['nama' => 'menu']) ?>
                                </button>
                                <input type="hidden" name="kunci[]" value="<?= esc($m['kunci'], 'attr') ?>">
                                <input class="atur-nama" name="judul[]" type="text" value="<?= esc($m['judul'], 'attr') ?>" maxlength="<?= $panjangJudul ?>" required aria-label="Nama menu <?= $i + 1 ?>" autocomplete="off">
                                <button class="atur-ganti" type="button" aria-label="Ganti nama <?= esc($nama, 'attr') ?>" title="Ganti nama">
                                    <?= view('partials/ikon_ui', ['nama' => 'pensil']) ?>
                                </button>
                                <button class="atur-hapus" type="button" aria-label="Hapus <?= esc($nama, 'attr') ?>" title="Hapus menu">
                                    <?= view('partials/ikon_ui', ['nama' => 'minus']) ?>
                                </button>
                            </li>
                        <?php endforeach ?>
                    </ul>
                    <div id="atur-hapus-daftar">
                        <?php foreach ($hapusEdit as $k): ?>
                            <input type="hidden" name="hapus[]" value="<?= esc($k, 'attr') ?>">
                        <?php endforeach ?>
                    </div>
                    <p class="atur-status" id="atur-status" aria-live="polite"></p>

                    <button class="atur-tambah" id="atur-tambah" type="button">
                        <?= view('partials/ikon_ui', ['nama' => 'plus']) ?>
                        Tambah menu
                    </button>

                    <label class="diedit-label" for="atur-meta">Terakhir diedit</label>
                    <input class="form-control diedit-input" id="atur-meta" name="terakhir_diedit" type="text" value="<?= esc($metaEdit, 'attr') ?>" maxlength="<?= $panjangMeta ?>" autocomplete="off">

                    <div class="diedit-aksi">
                        <?php if (! $menuTerkunci): ?>
                            <button class="diedit-simpan" type="submit">Simpan</button>
                        <?php endif ?>
                        <a class="diedit-batal" href="<?= esc($alamatIni, 'attr') ?>">Batal</a>
                    </div>

                    <template id="atur-templat">
                        <li class="atur-baris" data-kunci="">
                            <button class="atur-pegangan" type="button" aria-label="Pindahkan menu baru (panah atas/bawah)" title="Seret untuk mengurutkan">
                                <?= view('partials/ikon_ui', ['nama' => 'menu']) ?>
                            </button>
                            <input type="hidden" name="kunci[]" value="">
                            <input class="atur-nama" name="judul[]" type="text" value="" maxlength="<?= $panjangJudul ?>" required aria-label="Nama menu baru" autocomplete="off">
                            <button class="atur-ganti" type="button" aria-label="Ganti nama menu baru" title="Ganti nama">
                                <?= view('partials/ikon_ui', ['nama' => 'pensil']) ?>
                            </button>
                            <button class="atur-hapus" type="button" aria-label="Hapus menu baru" title="Hapus menu">
                                <?= view('partials/ikon_ui', ['nama' => 'minus']) ?>
                            </button>
                        </li>
                    </template>
                </form>
            <?php endif ?>

            <div class="sidebar-bawah">
                <a class="sidebar-kembali" href="<?= site_url('kendaraan') ?>">
                    <?= view('partials/ikon_ui', ['nama' => 'kiri']) ?>
                    Kembali ke Kategori
                </a>
                <?php if (! $editSidebar): ?>
                    <hr>
                    <p>Terakhir diedit: <?= $terakhirDiedit === '' ? '...' : esc($terakhirDiedit) ?></p>
                <?php endif ?>
            </div>
        </div>
    </aside>

    <main class="konten" id="konten">
        <?= $this->renderSection('isi') ?>
    </main>
</div>

<script src="<?= base_url('assets/bootstrap/bootstrap.bundle.min.js') ?>" defer></script>
<script src="<?= base_url('assets/js/catatan.js') ?>" defer></script>
<script src="<?= base_url('assets/js/transisi.js') ?>" defer></script>
</body>
</html>
