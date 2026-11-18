<?= $this->extend('layouts/main') ?>

<?= $this->section('isi') ?>
<?php /* Tidak memuat kartu atau data apa pun. Kolom kode tidak pernah diisi ulang. */ ?>
<form class="kotak-akses" method="post" action="<?= site_url('masuk') ?>">
    <?= csrf_field() ?>
    <label class="akses-label" for="kode">Masukkan kode</label>
    <input class="form-control akses-input<?= $pesan !== null ? ' is-invalid' : '' ?>" id="kode" name="kode" type="password" placeholder="Masukkan kode" autocomplete="current-password" spellcheck="false" autocapitalize="off" required<?= $pesan !== null ? ' aria-invalid="true" aria-describedby="akses-pesan"' : '' ?> autofocus>
    <?php if ($pesan !== null): ?>
        <p class="akses-pesan" id="akses-pesan" role="alert"><?= esc($pesan) ?></p>
    <?php endif ?>
    <button class="akses-tombol" type="submit">Buka akses</button>
</form>
<?= $this->endSection() ?>
