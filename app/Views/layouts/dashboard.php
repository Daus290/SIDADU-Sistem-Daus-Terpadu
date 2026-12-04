<?php
/**
 * Kerangka dashboard Perawatan: sidebar kiri dan konten kanan.
 * Halaman awal tetap memakai layouts/main.
 *
 * Data: $judul, $kendaraan, $menu (slug => label, grup, url), $aktif, $sumber,
 *       $terakhirDiedit (null bila gagal dibaca), $aksiDiedit, $panjangTeks,
 *       $grupTerbuka (nomor grup yang terbuka di halaman sebelumnya), $jalurGrup (path cookie grup)
 */
$namaKendaraan = $kendaraan['nama'] . ' ' . $kendaraan['tahun'];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc($judul) ?> · Perawatan <?= esc($namaKendaraan) ?> · SIDadu</title>
    <?php /* Inter diambil bersamaan dengan CSS agar frame pertama tidak memakai font pengganti. */ ?>
    <link rel="preload" href="<?= base_url('assets/fonts/inter/inter-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= base_url('assets/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/sidadu.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>">
    <?php /* Frame pertama menunggu sampai sidebar dan pemulih gulirnya selesai diurai (lihat skrip setelah </aside>). */ ?>
    <link rel="expect" href="#konten" blocking="render">
</head>
<body>
<header class="dasbor-bar d-lg-none">
    <span class="dasbor-bar-nama">Perawatan <?= esc($namaKendaraan) ?></span>
    <button class="dasbor-bar-tombol" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar">
        <?= view('partials/ikon_ui', ['nama' => 'menu']) ?>
        Menu
    </button>
</header>

<div class="dasbor">
    <aside class="offcanvas-lg offcanvas-start sidebar" id="sidebar" tabindex="-1" aria-label="Navigasi Perawatan">
        <div class="offcanvas-header d-lg-none">
            <button class="btn-close btn-close-white" type="button" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup menu"></button>
        </div>

        <div class="sidebar-isi">
            <div class="sidebar-identitas">
                <span class="sidebar-modul">KENDARAAN</span>
                <span>Perawatan</span>
                <span class="sidebar-nama"><?= esc($kendaraan['nama']) ?></span>
                <span class="sidebar-tahun"><?= esc($kendaraan['tahun']) ?></span>
            </div>

            <div class="kotak-cari sidebar-cari">
                <?= view('partials/ikon_ui', ['nama' => 'cari']) ?>
                <input class="form-control" id="cari-menu" type="search" aria-label="Cari menu" autocomplete="off">
            </div>

            <nav class="sidebar-menu" aria-label="Menu Perawatan" data-jalur-grup="<?= esc($jalurGrup, 'attr') ?>">
                <ul class="menu">
                    <?php
                    // Halaman bergrup yang berurutan dikumpulkan dalam satu grup buka-tutup.
                    $daftar = [];
                    foreach ($menu as $slug => $m) {
                        $akhir = array_key_last($daftar);
                        if ($m['grup'] !== null && $akhir !== null && ($daftar[$akhir]['grup'] ?? null) === $m['grup']) {
                            $daftar[$akhir]['anak'][$slug] = $m;
                        } elseif ($m['grup'] !== null) {
                            $daftar[] = ['grup' => $m['grup'], 'anak' => [$slug => $m]];
                        } else {
                            $daftar[] = ['slug' => $slug] + $m;
                        }
                    }
                    ?>
                    <?php foreach ($daftar as $i => $item): ?>
                        <?php if (isset($item['anak'])): ?>
                            <?php // Grup halaman aktif selalu terbuka; grup lain mengikuti halaman sebelumnya agar sidebar tidak melompat. ?>
                            <?php $buka = isset($item['anak'][$aktif]) || in_array($i, $grupTerbuka, true); ?>
                            <li class="menu-grup">
                                <button class="menu-tautan menu-grup-tombol" type="button" aria-expanded="<?= $buka ? 'true' : 'false' ?>" aria-controls="submenu-<?= $i ?>">
                                    <span class="menu-label"><?= esc($item['grup']) ?></span>
                                    <?= view('partials/ikon_ui', ['nama' => 'panah']) ?>
                                </button>
                                <?php /* Buka-tutup diatur CSS dari aria-expanded tombol di atas (lihat .submenu-bungkus di dashboard.css). */ ?>
                                <div class="submenu-bungkus">
                                    <ul class="submenu" id="submenu-<?= $i ?>">
                                        <?php foreach ($item['anak'] as $slug => $anak): ?>
                                            <li>
                                                <a class="menu-tautan<?= $slug === $aktif ? ' aktif' : '' ?>" href="<?= esc($anak['url'], 'attr') ?>"<?= $slug === $aktif ? ' aria-current="page"' : '' ?>>
                                                    <span class="menu-label"><?= esc($anak['label']) ?></span>
                                                </a>
                                            </li>
                                        <?php endforeach ?>
                                    </ul>
                                </div>
                            </li>
                        <?php else: ?>
                            <li>
                                <a class="menu-tautan<?= $item['slug'] === $aktif ? ' aktif' : '' ?>" href="<?= esc($item['url'], 'attr') ?>"<?= $item['slug'] === $aktif ? ' aria-current="page"' : '' ?>>
                                    <span class="menu-label"><?= esc($item['label']) ?></span>
                                </a>
                            </li>
                        <?php endif ?>
                    <?php endforeach ?>
                </ul>
                <p class="menu-kosong" id="menu-kosong" hidden>Menu tidak ditemukan.</p>
            </nav>

            <div class="sidebar-ekspor">
                <a class="sidebar-ekspor-tombol" href="<?= esc($aksiEkspor, 'attr') ?>" target="_blank" rel="noopener">Ekspor PDF</a>
            </div>

            <div class="sidebar-bawah">
                <a class="sidebar-kembali" href="<?= site_url('kendaraan/perawatan') ?>">
                    <?= view('partials/ikon_ui', ['nama' => 'kiri']) ?>
                    Jenis Kendaraan
                </a>
                <hr>
                <p>
                    Dibuat dari:<br>
                    <?php foreach ($sumber as $baris): ?>
                        <?= esc($baris) ?><br>
                    <?php endforeach ?>
                </p>
                <?php if ($terakhirDiedit === null): ?>
                    <p>Terakhir diedit: tidak dapat dimuat</p>
                <?php else: ?>
                    <?php /* Form terpisah dari formulir utama (bukan nested). Tombol pensil ditampilkan oleh dashboard.js. */ ?>
                    <div class="diedit">
                        <p class="diedit-baca" id="diedit-baca">
                            Terakhir diedit: <span class="diedit-nilai" id="diedit-nilai"><?= esc($terakhirDiedit) ?></span>
                            <button class="diedit-pensil" id="diedit-pensil" type="button" aria-label="Edit terakhir diedit" title="Edit terakhir diedit" hidden>
                                <?= view('partials/ikon_ui', ['nama' => 'pensil']) ?>
                            </button>
                        </p>
                        <form class="diedit-form" id="diedit-form" method="post" action="<?= esc($aksiDiedit, 'attr') ?>" hidden>
                            <?= csrf_field() ?>
                            <label class="diedit-label" for="diedit-input">Terakhir diedit</label>
                            <input class="form-control diedit-input" id="diedit-input" name="terakhir_diedit" type="text" value="<?= esc($terakhirDiedit, 'attr') ?>" maxlength="<?= $panjangTeks ?>" autocomplete="off" aria-describedby="diedit-pesan">
                            <div class="diedit-aksi">
                                <button class="diedit-simpan" id="diedit-simpan" type="submit">Simpan</button>
                                <button class="diedit-batal" id="diedit-batal" type="button">Batal</button>
                            </div>
                            <p class="diedit-pesan" id="diedit-pesan" role="alert"></p>
                        </form>
                    </div>
                <?php endif ?>
            </div>
        </div>
    </aside>
    <script>
        // Pulihkan posisi gulir sidebar dari halaman sebelumnya (disimpan dashboard.js saat menu diklik),
        // sebelum frame pertama, agar sidebar tidak melompat ke atas. Sekali pakai.
        try {
            var gulirSidebar = sessionStorage.getItem('sd_gulir_sidebar');
            sessionStorage.removeItem('sd_gulir_sidebar');
            if (gulirSidebar !== null) {
                document.getElementById('sidebar').scrollTop = Number(gulirSidebar) || 0;
            }
        } catch (e) {}
    </script>

    <main class="konten" id="konten">
        <?= $this->renderSection('isi') ?>
    </main>
</div>

<script src="<?= base_url('assets/bootstrap/bootstrap.bundle.min.js') ?>" defer></script>
<script src="<?= base_url('assets/js/dashboard.js') ?>" defer></script>
<script src="<?= base_url('assets/js/transisi.js') ?>" defer></script>
</body>
</html>
