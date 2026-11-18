<?= $this->extend('layouts/main') ?>

<?= $this->section('isi') ?>
<div class="daftar-kartu">
    <a class="kartu kartu-penuh-merah" href="<?= site_url('kendaraan') ?>">
        <?= view('partials/ikon', ['nama' => 'mobil']) ?>
        <span class="kartu-label">Kendaraan</span>
    </a>
</div>
<?= $this->endSection() ?>
