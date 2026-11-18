<?= $this->extend('layouts/main') ?>

<?= $this->section('isi') ?>
<div class="daftar-kartu">
    <a class="kartu garis-merah" href="<?= site_url('kendaraan/perawatan') ?>">
        <?= view('partials/ikon', ['nama' => 'kunci-pas']) ?>
        <span class="kartu-label">Perawatan</span>
    </a>
    <a class="kartu garis-jingga" href="<?= site_url('kendaraan/catatan') ?>">
        <?= view('partials/ikon', ['nama' => 'buku']) ?>
        <span class="kartu-label">Catatan</span>
    </a>
</div>

<a class="tautan-kembali" href="<?= site_url('/') ?>">Kembali ke Beranda</a>
<?= $this->endSection() ?>
