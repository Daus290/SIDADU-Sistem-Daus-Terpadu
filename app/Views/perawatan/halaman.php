<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('isi') ?>
<?php
// Field pendek yang berurutan disusun dalam grid dua kolom; textarea memakai lebar penuh.
$blok = [];
foreach ($field as $kunci => $f) {
    $jenis = ($f['tipe'] ?? 'teks') === 'area' ? 'area' : 'grid';
    $akhir = array_key_last($blok);
    if (isset($f['bagian']) || $jenis === 'area' || $akhir === null || $blok[$akhir]['jenis'] !== 'grid') {
        $blok[] = ['jenis' => $jenis, 'bagian' => $f['bagian'] ?? null, 'field' => []];
    }
    $blok[array_key_last($blok)]['field'][$kunci] = $f;
}
?>
<div class="konten-kepala">
    <div>
        <?php if ($grup !== null): ?>
            <p class="konten-grup" data-cari><?= esc($grup) ?></p>
        <?php endif ?>
        <h1 class="konten-judul" data-cari><?= esc($judul) ?></h1>
    </div>
    <div class="konten-cari">
        <div class="kotak-cari">
            <?= view('partials/ikon_ui', ['nama' => 'cari']) ?>
            <input class="form-control" id="cari-halaman" type="search" placeholder="Cari di halaman ini..." aria-label="Cari di halaman ini" aria-describedby="cari-halaman-status" autocomplete="off">
        </div>
        <p class="cari-status" id="cari-halaman-status" aria-live="polite"></p>
    </div>
</div>

<?php if ($galat !== null): ?>
    <div class="pesan-gagal" role="alert"><?= esc($galat) ?></div>
<?php elseif ($tersimpan): ?>
    <p class="pesan-berhasil" role="status">Data tersimpan</p>
<?php endif ?>

<?php if ($nilai === null && $tertahan !== []): ?>
    <section class="formulir" aria-labelledby="judul-tertahan">
        <h2 class="judul-bagian" id="judul-tertahan">Tulisan yang belum tersimpan</h2>
        <p class="tertahan-keterangan">Hanya untuk dibaca atau disalin. Bagian ini tidak bisa disimpan.</p>
        <?php foreach ($field as $kunci => $f): ?>
            <?php if (isset($tertahan[$kunci])): ?>
                <div class="blok isian" data-cari>
                    <label class="label-isian" for="t-<?= esc($kunci, 'attr') ?>"><?= esc($f['label']) ?></label>
                    <textarea class="form-control area area-pendek" id="t-<?= esc($kunci, 'attr') ?>" readonly><?= "\n" ?><?= esc($tertahan[$kunci]) ?></textarea>
                </div>
            <?php endif ?>
        <?php endforeach ?>
    </section>
<?php endif ?>

<?php if ($nilai !== null): ?>
    <form class="formulir" id="formulir" method="post" action="<?= esc($aksi, 'attr') ?>">
        <?= csrf_field() ?>

        <?php foreach ($blok as $b): ?>
            <?php if ($b['jenis'] === 'area'): ?>
                <?php foreach ($b['field'] as $kunci => $f): ?>
                    <div class="blok isian" data-cari>
                        <label class="judul-bagian" for="f-<?= esc($kunci, 'attr') ?>"><?= esc($f['label']) ?></label>
                        <textarea class="form-control area<?= isset($f['tinggi']) ? ' area-' . esc($f['tinggi'], 'attr') : '' ?>" id="f-<?= esc($kunci, 'attr') ?>" name="<?= esc($kunci, 'attr') ?>" placeholder="<?= esc($f['contoh'], 'attr') ?>" maxlength="<?= $panjangArea ?>"><?= "\n" /* dibuang parser HTML, menjaga baris kosong di awal nilai */ ?><?= esc($nilai[$kunci] ?? '') ?></textarea>
                    </div>
                <?php endforeach ?>
            <?php else: ?>
                <div class="blok">
                    <?php if ($b['bagian'] !== null): ?>
                        <h2 class="judul-bagian" data-cari><?= esc($b['bagian']) ?></h2>
                    <?php endif ?>
                    <div class="grid-isian">
                        <?php foreach ($b['field'] as $kunci => $f): ?>
                            <div class="isian" data-cari>
                                <label class="label-isian" for="f-<?= esc($kunci, 'attr') ?>"><?= esc($f['label']) ?></label>
                                <input class="form-control" id="f-<?= esc($kunci, 'attr') ?>" name="<?= esc($kunci, 'attr') ?>" type="text" value="<?= esc($nilai[$kunci] ?? '', 'attr') ?>" placeholder="<?= esc($f['contoh'], 'attr') ?>" maxlength="<?= $panjangTeks ?>">
                            </div>
                        <?php endforeach ?>
                    </div>
                </div>
            <?php endif ?>
        <?php endforeach ?>

        <button class="tombol-simpan" type="submit">Simpan</button>
    </form>
<?php endif ?>
<?= $this->endSection() ?>
