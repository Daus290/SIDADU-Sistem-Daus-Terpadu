<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc($judul ?? 'SIDadu') ?><?= ($judul ?? 'SIDadu') === 'SIDadu' ? '' : ' · SIDadu' ?></title>
    <?php /* Inter diambil bersamaan dengan CSS agar frame pertama tidak memakai font pengganti. */ ?>
    <link rel="preload" href="<?= base_url('assets/fonts/inter/inter-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= base_url('assets/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/sidadu.css') ?>">
</head>
<body>
<header class="identitas">
    <a href="<?= site_url('/') ?>">
        <span class="identitas-nama">SIDADU</span>
        <span class="identitas-sub">Sistem Daus Terpadu</span>
    </a>
</header>

<main class="isi">
    <?= $this->renderSection('isi') ?>
</main>

<footer class="kaki">
    Dibuat oleh Daus<br>
    2026
    <?php if (\App\Libraries\SesiAkses::aktif()): ?>
        <form class="kaki-keluar" method="post" action="<?= site_url('keluar') ?>">
            <?= csrf_field() ?>
            <button type="submit">Keluar</button>
        </form>
    <?php endif ?>
</footer>

<script src="<?= base_url('assets/js/transisi.js') ?>" defer></script>
</body>
</html>
