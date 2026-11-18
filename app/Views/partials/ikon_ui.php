<?php
/**
 * Ikon kecil untuk navigasi dashboard (16-20 px). Pakai: <?= view('partials/ikon_ui', ['nama' => 'cari']) ?>
 * Garis lebih tebal dari ikon kartu (partials/ikon.php, 0.8) agar tetap terbaca pada ukuran kecil.
 *
 * Sumber: Tabler Icons 3.49.0 (outline), https://tabler.io/icons
 * MIT License, Copyright (c) 2020-2026 Paweł Kuna
 */
$jalur = [
    'cari'   => '<path d="M3 10a7 7 0 1 0 14 0a7 7 0 1 0 -14 0"/><path d="M21 21l-6 -6"/>',
    'panah'  => '<path d="M9 6l6 6l-6 6"/>',
    'kiri'   => '<path d="M5 12l14 0"/><path d="M5 12l6 6"/><path d="M5 12l6 -6"/>',
    'menu'   => '<path d="M4 6l16 0"/><path d="M4 12l16 0"/><path d="M4 18l16 0"/>',
    'pensil' => '<path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4"/><path d="M13.5 6.5l4 4"/>',
    'minus'  => '<path d="M5 12l14 0"/>',
    'plus'   => '<path d="M12 5l0 14"/><path d="M5 12l14 0"/>',
];
?>
<svg class="ikon-ui ikon-<?= esc($nama, 'attr') ?>" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $jalur[$nama] ?></svg>
