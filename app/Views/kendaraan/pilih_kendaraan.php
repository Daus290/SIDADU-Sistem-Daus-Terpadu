<?= $this->extend('layouts/main') ?>

<?= $this->section('isi') ?>
<div class="daftar-kartu">
    <?php foreach ($kendaraan as $kunci => $k): ?>
        <a class="kartu garis-<?= esc($k['warna'], 'attr') ?>" href="<?= site_url('kendaraan/perawatan/' . $kunci) ?>">
            <?= view('partials/ikon', ['nama' => $k['ikon']]) ?>
            <span class="kendaraan-merek"><?= esc($k['merek']) ?></span>
            <span class="kendaraan-nama"><?= esc($k['nama']) ?></span>
            <span class="kendaraan-tahun"><?= esc($k['tahun']) ?></span>
        </a>
    <?php endforeach ?>
</div>

<a class="tautan-kembali" href="<?= site_url('kendaraan') ?>">Kembali ke Kategori</a>
<?= $this->endSection() ?>
