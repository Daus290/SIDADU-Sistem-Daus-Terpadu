<?= $this->extend('layouts/main') ?>

<?= $this->section('isi') ?>
<div class="belum-tersedia">
    <h1><?= esc($judul) ?></h1>
    <p>Halaman ini belum tersedia.</p>
    <p class="text-secondary"><?= esc($keterangan) ?></p>
</div>

<a class="tautan-kembali" href="<?= site_url($kembaliUrl) ?>"><?= esc($kembaliTeks) ?></a>
<?= $this->endSection() ?>
