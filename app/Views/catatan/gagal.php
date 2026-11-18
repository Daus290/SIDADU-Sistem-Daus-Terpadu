<?= $this->extend('layouts/main') ?>

<?= $this->section('isi') ?>
<div class="belum-tersedia">
    <h1>Catatan</h1>
    <p role="alert">Catatan tidak dapat dimuat dari database. Tidak ada formulir yang ditampilkan agar data tersimpan tidak tertimpa. Muat ulang halaman setelah database dapat diakses.</p>
</div>

<a class="tautan-kembali" href="<?= site_url('kendaraan') ?>">Kembali ke Kategori</a>
<?= $this->endSection() ?>
