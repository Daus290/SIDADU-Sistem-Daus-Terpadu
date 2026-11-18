<?= $this->extend('layouts/main') ?>

<?= $this->section('isi') ?>
<div class="belum-tersedia">
    <h1>Akses berakhir</h1>
    <p role="alert"><?= esc($pesan) ?></p>
</div>

<a class="tautan-kembali" href="<?= site_url('/') ?>">Ke beranda</a>
<?= $this->endSection() ?>
