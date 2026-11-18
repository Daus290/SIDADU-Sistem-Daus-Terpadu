<?php
/**
 * Membuat paket rilis produksi SIDadu yang bersih untuk cPanel.
 *
 *   php deploy/buat-rilis.php
 *
 * Hasil di ../rilis/ (di luar repo):
 *   sidadu-rilis-<waktu>.zip
 *     sidadu_app/     -> /home/<user>/sidadu_app   (di LUAR public_html: app, vendor --no-dev, writable kosong, spark)
 *     public_html/    -> isi folder /home/<user>/public_html (index.php sudah menunjuk ../sidadu_app)
 *     database/skema-sidadu.sql  -> hanya untuk impor phpMyAdmin bila tidak ada Terminal; jangan diunggah ke public_html
 *
 * Tidak ada .env, sesi, log, debugbar, tes, data catatan, atau file privat di dalam paket.
 * vendor dibuat di folder rilis dengan `composer install --no-dev`; vendor lokal tidak disentuh.
 */

date_default_timezone_set('Asia/Makassar');

$akar   = dirname(__DIR__);
$versi  = date('Ymd-Hi');
$rilis  = dirname($akar) . DIRECTORY_SEPARATOR . 'rilis';
$kerja  = $rilis . DIRECTORY_SEPARATOR . 'sidadu-' . $versi;
$app    = $kerja . '/sidadu_app';
$publik = $kerja . '/public_html';

function berhenti(string $pesan): never
{
    fwrite(STDERR, "GAGAL: {$pesan}\n");
    exit(1);
}

function salin(string $dari, string $ke, array $abaikan = []): void
{
    if (is_file($dari)) {
        @mkdir(dirname($ke), 0755, true);
        copy($dari, $ke) || berhenti("salin {$dari}");

        return;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dari, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($dari) + 1));
        foreach ($abaikan as $pola) {
            if (fnmatch($pola, $rel)) {
                continue 2;
            }
        }
        $tujuan = $ke . '/' . $rel;
        $f->isDir() ? @mkdir($tujuan, 0755, true) : salin($f->getPathname(), $tujuan);
    }
}

if (is_dir($kerja)) {
    berhenti("folder {$kerja} sudah ada");
}
@mkdir($app, 0755, true);
@mkdir($publik, 0755, true);
@mkdir($kerja . '/database', 0755, true);

// ---------- sidadu_app ----------
salin("{$akar}/app", "{$app}/app");
salin("{$akar}/public", "{$app}/public"); // dipakai bila document root bisa diarahkan ke sidadu_app/public
foreach (['spark', 'composer.json', 'composer.lock', 'LICENSE'] as $f) {
    salin("{$akar}/{$f}", "{$app}/{$f}");
}
salin("{$akar}/deploy/env.produksi.contoh", "{$app}/.env.produksi.contoh");

// writable kosong: hanya struktur folder dan pelindungnya
foreach (['', '/cache', '/logs', '/session', '/uploads', '/debugbar'] as $sub) {
    @mkdir("{$app}/writable{$sub}", 0755, true);
    salin("{$akar}/writable/index.html", "{$app}/writable{$sub}/index.html");
}
salin("{$akar}/writable/.htaccess", "{$app}/writable/.htaccess");

// vendor produksi; pemeriksaan platform PHP dan ekstensi tetap aktif
$composer = json_decode(file_get_contents("{$app}/composer.json"), true, 32, JSON_THROW_ON_ERROR);
$composer['config']['platform-check'] = true; // tidak memengaruhi content-hash composer.lock
file_put_contents("{$app}/composer.json", json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

$perintah = 'composer install --no-dev --optimize-autoloader --no-interaction --no-progress --working-dir=' . escapeshellarg($app) . ' 2>&1';
passthru($perintah, $kode);
if ($kode !== 0) {
    berhenti('composer install --no-dev');
}

// ---------- public_html ----------
salin("{$akar}/public", $publik);
$index = file_get_contents("{$publik}/index.php");
$baru  = str_replace("require FCPATH . '../app/Config/Paths.php';", "require FCPATH . '../sidadu_app/app/Config/Paths.php';", $index, $n);
if ($n !== 1) {
    berhenti('baris require Paths.php di index.php tidak ditemukan');
}
file_put_contents("{$publik}/index.php", $baru);

salin("{$akar}/deploy/skema-sidadu.sql", "{$kerja}/database/skema-sidadu.sql");

// ---------- Pemeriksaan isi ----------
$terlarang = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($kerja, FilesystemIterator::SKIP_DOTS));
$jumlah = 0;
foreach ($it as $f) {
    $jumlah++;
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($kerja) + 1));
    $nama = $f->getFilename();
    if ($nama === '.env' || str_contains($rel, '/.git/') || str_starts_with($rel, 'public_html/') && preg_match('/\.(sql|zip|json|env|log)$/', $nama)
        || preg_match('#^sidadu_app/writable/(session|logs|debugbar|cache|uploads)/(?!index\.html$)#', $rel)
        || str_contains($rel, 'impor-supra') || str_starts_with($rel, 'sidadu_app/tests/') || str_starts_with($rel, 'sidadu_app/vendor/phpunit/')) {
        $terlarang[] = $rel;
    }
}
if ($terlarang !== []) {
    berhenti("file terlarang ikut terkemas:\n  " . implode("\n  ", $terlarang));
}

// ---------- ZIP ----------
$zip  = new ZipArchive();
$file = "{$rilis}/sidadu-rilis-{$versi}.zip";
$zip->open($file, ZipArchive::CREATE | ZipArchive::EXCL) === true || berhenti('membuat zip');
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($kerja, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
foreach ($it as $f) {
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($kerja) + 1));
    $f->isDir() ? $zip->addEmptyDir($rel) : $zip->addFile($f->getPathname(), $rel);
}
$zip->close();

echo "\nPaket: {$file}\n";
echo "Isi: {$jumlah} file\n";
echo 'SHA256: ' . hash_file('sha256', $file) . "\n";
