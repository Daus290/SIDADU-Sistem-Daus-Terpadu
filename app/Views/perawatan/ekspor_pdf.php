<?php
/**
 * Tampilan Ekspor PDF Perawatan: Courier New 12pt, spasi baris 1,5, tanpa spasi sebelum/sesudah paragraf.
 * Memakai dialog cetak browser ("Save as PDF") agar ringan tanpa pustaka PDF pihak ketiga.
 */
$namaKendaraan = trim($kendaraan['merek'] . ' ' . $kendaraan['nama'] . ' ' . $kendaraan['tahun']);
$judulDokumen  = 'Perawatan ' . $namaKendaraan . ' - SIDadu';
$grupAktif     = null;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc($judulDokumen) ?></title>
    <style>
        @page {
            size: A4;
            margin: 2cm;
            @top-left {
                content: "";
            }
            @top-center {
                content: "<?= esc($judulDokumen, 'css') ?>";
                font-family: "Courier New", Courier, monospace;
                font-size: 9pt;
                color: #000;
            }
            @top-right {
                content: "";
            }
        }
        @page :first {
            @top-center {
                content: "";
            }
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            color: #000;
            background: #f3f4f6;
        }
        .alat-cetak {
            position: sticky;
            top: 0;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            font-size: 14px;
            background: #fff;
            border-bottom: 1px solid #d1d5db;
        }
        .alat-cetak button,
        .alat-cetak a {
            display: inline-flex;
            align-items: center;
            min-height: 36px;
            padding: 0 16px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .alat-cetak button {
            color: #fff;
            background: #dc2626;
            border: 0;
        }
        .alat-cetak button:hover {
            background: #b91c1c;
        }
        .alat-cetak a {
            color: #111;
            background: #fff;
            border: 1px solid #d1d5db;
        }
        .alat-cetak a:hover {
            background: #f3f4f6;
        }
        .dokumen {
            max-width: 21cm;
            margin: 24px auto;
            padding: 2cm;
            font-family: "Courier New", Courier, monospace;
            font-size: 12pt;
            line-height: 1.5;
            background: #fff;
        }
        .dokumen h1,
        .dokumen h2,
        .dokumen h3,
        .dokumen p {
            margin: 0;
            padding: 0;
            font-size: 12pt;
            line-height: 1.5;
        }
        .dokumen h1,
        .dokumen h2,
        .dokumen h3 {
            font-weight: 700;
        }
        .dokumen p {
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
        .dokumen-kepala {
            text-align: center;
        }
        .jeda {
            height: 1.5em;
        }
        .pemisah-sidebar {
            border: 0;
            border-top: 1px solid #000;
            margin: 1.5em 0;
        }
        @media print {
            body {
                background: #fff;
            }
            .alat-cetak {
                display: none;
            }
            .dokumen {
                max-width: none;
                margin: 0;
                padding: 0;
            }
        }
    </style>
</head>
<body>
<div class="alat-cetak">
    <button type="button" id="tombol-cetak">Simpan / Cetak PDF</button>
    <a href="<?= esc($kembaliUrl, 'attr') ?>">Kembali</a>
</div>

<article class="dokumen">
    <header class="dokumen-kepala">
        <h1><?= esc($judulDokumen) ?></h1>
        <?php if ($terakhirDiedit !== ''): ?>
            <p>Terakhir diedit: <?= esc($terakhirDiedit) ?></p>
        <?php endif ?>
    </header>

    <?php $pertama = true; ?>
    <?php foreach ($halaman as $h): ?>
        <?php if ($pertama): ?>
            <?php $pertama = false; ?>
            <div class="jeda" aria-hidden="true"></div>
        <?php else: ?>
            <hr class="pemisah-sidebar">
        <?php endif ?>
        <?php if ($h['grup'] !== null && $h['grup'] !== $grupAktif): ?>
            <?php $grupAktif = $h['grup']; ?>
            <h2><?= esc($h['grup']) ?>:</h2>
        <?php elseif ($h['grup'] === null): ?>
            <?php $grupAktif = null; ?>
        <?php endif ?>
        <h3><?= esc($h['judul']) ?>:</h3>
        <?php
        $berisi = [];
        foreach ($h['field'] as $kunciField => $f) {
            $isi = $h['nilai'][$kunciField] ?? '';
            if ($isi !== '') {
                $berisi[] = ['label' => $f['label'], 'tipe' => $f['tipe'] ?? 'teks', 'isi' => $isi];
            }
        }
        ?>
        <?php if ($berisi === []): ?>
            <p>-</p>
        <?php else: ?>
            <?php foreach ($berisi as $i => $item): ?>
                <?php if ($i > 0): ?>
                    <div class="jeda" aria-hidden="true"></div>
                <?php endif ?>
                <?php if ($item['tipe'] === 'area'): ?>
                    <p><?= esc($item['label']) ?>:</p>
                    <p><?= esc($item['isi']) ?></p>
                <?php else: ?>
                    <p><?= esc($item['label']) ?>: <?= esc($item['isi']) ?></p>
                <?php endif ?>
            <?php endforeach ?>
        <?php endif ?>
    <?php endforeach ?>
</article>

<script>
    document.getElementById('tombol-cetak').addEventListener('click', function () {
        window.print();
    });
    window.addEventListener('load', function () {
        window.print();
    });
</script>
</body>
</html>
