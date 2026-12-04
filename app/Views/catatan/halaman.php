<?= $this->extend('layouts/catatan') ?>

<?= $this->section('isi') ?>
<div class="konten-kepala">
    <div>
        <p class="konten-grup">Catatan</p>
        <h1 class="konten-judul" data-cari><?= esc($halaman['judul'] ?? 'Catatan') ?></h1>
    </div>
    <div class="konten-alat">
        <div class="konten-cari">
            <div class="kotak-cari">
                <?= view('partials/ikon_ui', ['nama' => 'cari']) ?>
                <input class="form-control" id="cari-halaman" type="search" aria-label="Cari di halaman ini" aria-describedby="cari-halaman-status" autocomplete="off">
            </div>
            <p class="cari-status" id="cari-halaman-status" aria-live="polite"></p>
        </div>
        <?php if ($halaman !== null && $mode !== 'konten'): ?>
            <a class="ikon-tombol ikon-tombol-konten" href="<?= esc($aksiKonten . '?mode=konten', 'attr') ?>" aria-label="Edit isi halaman" title="Edit isi halaman">
                <?= view('partials/ikon_ui', ['nama' => 'pensil']) ?>
            </a>
        <?php endif ?>
    </div>
</div>

<?php if ($galat !== null): ?>
    <div class="pesan-gagal" role="alert"><?= esc($galat) ?></div>
<?php elseif ($tersimpan): ?>
    <p class="pesan-berhasil" role="status">Data tersimpan</p>
<?php endif ?>

<?php if ($mode === 'konten' && $kunciForm): ?>
    <?php if ($tertahan !== null): ?>
        <section class="artikel" aria-labelledby="judul-tertahan">
            <h2 class="judul-bagian" id="judul-tertahan">Tulisan yang belum tersimpan</h2>
            <p class="tertahan-keterangan">Hanya untuk dibaca atau disalin. Bagian ini tidak bisa disimpan.</p>
            <textarea class="form-control area area-catatan" readonly aria-label="Tulisan yang belum tersimpan"><?= "\n" ?><?= esc($tertahan) ?></textarea>
        </section>
    <?php endif ?>
    <p><a class="tautan-kembali" href="<?= esc($aksiKonten ?? site_url('kendaraan/catatan'), 'attr') ?>">Muat versi terbaru</a></p>
<?php elseif ($mode === 'konten'): ?>
    <form class="formulir" id="formulir" method="post" action="<?= esc($aksiKonten, 'attr') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="asal" value="<?= esc($asalForm, 'attr') ?>">
        <div class="blok isian" data-cari>
            <label class="label-isian" for="isi">Isi catatan</label>
            <textarea class="form-control area area-catatan" id="isi" name="isi" maxlength="<?= $panjangIsi ?>"><?= "\n" /* dibuang parser HTML, menjaga baris kosong di awal */ ?><?= esc($isiForm) ?></textarea>
        </div>
        <div class="aksi-konten">
            <button class="tombol-simpan" type="submit">Simpan</button>
            <a class="tombol-batal" href="<?= esc($aksiKonten, 'attr') ?>">Batal</a>
        </div>
    </form>
<?php elseif ($halaman === null): ?>
    <p class="artikel-kosong">Belum ada catatan. Tambah menu lewat ikon pensil di sidebar.</p>
<?php elseif (trim($halaman['isi']) === ''): ?>
    <p class="artikel-kosong">Halaman ini masih kosong. Gunakan ikon pensil di kanan atas untuk menulis.</p>
<?php else: ?>
    <?php
    // Pertahankan jumlah baris kosong persis seperti yang diketik pengguna.
    $potongan = [];
    $paragraf = [];
    foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $halaman['isi'])) as $baris) {
        if (trim($baris) === '') {
            if ($paragraf !== []) {
                $potongan[] = ['jenis' => 'teks', 'isi' => implode("\n", $paragraf)];
                $paragraf = [];
            }
            $potongan[] = ['jenis' => 'jeda'];
        } else {
            $paragraf[] = $baris;
        }
    }
    if ($paragraf !== []) {
        $potongan[] = ['jenis' => 'teks', 'isi' => implode("\n", $paragraf)];
    }
    ?>
    <article class="artikel">
        <?php foreach ($potongan as $p): ?>
            <?php if ($p['jenis'] === 'teks'): ?>
                <p class="artikel-blok" data-cari><?= esc($p['isi']) ?></p>
            <?php else: ?>
                <div class="artikel-jeda" aria-hidden="true"></div>
            <?php endif ?>
        <?php endforeach ?>
    </article>
<?php endif ?>
<?= $this->endSection() ?>
