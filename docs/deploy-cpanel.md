# Deploy SIDadu ke cPanel NyanHosting (sidadu.my.id)

Panduan ini dijalankan oleh pemilik akun cPanel. Tidak ada password, OTP, kode akses, atau
password database yang perlu dikirim ke chat. Isi di dalam `< >` adalah nilai dari akun Anda.

Urutan aman: **paket → database → konfigurasi → kode akses → tabel → uji data fiktif →
lapisan Directory Privacy → impor data asli**. Data asli baru masuk setelah langkah 9 lulus.

## 0. Yang disiapkan di komputer

| File | Lokasi | Untuk |
|---|---|---|
| `sidadu-rilis-<versi>.zip` | `D:\Project Coding Daus\Web\Website SIDADU\rilis\` | Diunggah ke hosting |
| `impor-supra-gtr-2019.json` | `D:\Project Coding Daus\Web\Website SIDADU\privat-sidadu\` | Data asli, **baru** diunggah di langkah 10 |

Buat paket baru bila kode berubah: `php deploy/buat-rilis.php` (dari folder proyek).

Isi paket:
- `sidadu_app/`: app, vendor produksi (`composer install --no-dev`), writable kosong, spark. Folder ini berada di **luar** `public_html`.
- `public_html/`: isi folder publik saja (index.php, .htaccess, assets, favicon, robots.txt).
- `database/skema-sidadu.sql`: skema tabel untuk impor lewat phpMyAdmin bila tidak ada Terminal.

## 1. Periksa hosting (catat hasilnya)

1. **Domains**: lihat *Document Root* sidadu.my.id (biasanya `/home/<user>/public_html`). Aktifkan
   **Force HTTPS Redirect** untuk sidadu.my.id.
2. **SSL/TLS Status**: sidadu.my.id dan www.sidadu.my.id harus berstatus sertifikat valid (AutoSSL).
3. **MultiPHP Manager** atau **Select PHP Version**: pilih PHP **8.2, 8.3, atau 8.4** untuk sidadu.my.id.
   Pastikan ekstensi `intl`, `mbstring`, `mysqli`/`nd_mysqli`, `mysqlnd`, `ctype`, `json` aktif.
4. **Terminal** (menu Advanced): ada atau tidak. Bila ada, jalankan:
   ```
   php -v
   php -m | grep -E -i "intl|mbstring|mysqli|ctype"
   ```
   Versi PHP CLI bisa berbeda dari PHP web. Bila `php -v` di bawah 8.2, pakai jalur lengkap, misalnya
   `/opt/cpanel/ea-php83/root/usr/bin/php` atau `/opt/alt/php83/usr/bin/php`, sebagai pengganti `php`
   di semua perintah di bawah.

## 2. Cadangan sebelum perubahan

- File Manager → klik kanan `public_html` → **Compress** → Zip → unduh hasilnya, lalu hapus zip dari server.
- Bila database SIDadu sudah pernah dibuat: phpMyAdmin → pilih database → **Export** → simpan file di komputer.

## 3. Database khusus SIDadu

1. **MySQL Database Wizard**: nama database `sidadu` (cPanel menjadikannya `<user>_sidadu`).
2. Buat user `sidadu` (menjadi `<user>_sidadu`). Gunakan **Password Generator**, simpan di pengelola
   password. Hindari tanda petik tunggal `'` di password.
3. Hak akses: **ALL PRIVILEGES** hanya untuk database itu.
4. phpMyAdmin → pilih database → **Operations** → Collation `utf8mb4_unicode_ci`.

## 4. Unggah paket

1. File Manager → folder home `/home/<user>` → **Upload** zip rilis → klik kanan → **Extract** ke `/home/<user>`.
   Hasilnya `sidadu_app/`, `database/`, dan isi baru di `public_html/` (index.php, .htaccess, assets).
2. Aktifkan **Settings → Show Hidden Files** agar `.htaccess` dan `.env` terlihat.
3. Hapus file zip dari server.

Bila document root sidadu.my.id **bisa** diubah di menu Domains, alternatifnya: arahkan ke
`/home/<user>/sidadu_app/public` dan jangan pakai isi `public_html` dari paket. Jangan pernah mengarahkan
document root ke `sidadu_app` itu sendiri.

## 5. Konfigurasi privat `.env`

1. Di `sidadu_app/`, salin `.env.produksi.contoh` menjadi `.env`.
2. Edit `.env`: isi `database.default.database`, `username`, dan `password` dengan nilai dari langkah 3.
3. Klik kanan `.env` → **Change Permissions** → `600`.

## 6. Kode akses (hanya hash yang disimpan)

Dengan Terminal (kode diketik dua kali, tidak terlihat, tidak masuk riwayat):
```
cd ~/sidadu_app
php spark sidadu:kode-hash --env /home/<user>/sidadu_app/.env
```

Tanpa Terminal: di komputer (PowerShell, folder proyek) jalankan `php spark sidadu:kode-hash`. Ketik kode
di prompt tersamar, salin baris `akses.hash = '...'` yang dicetak, lalu ganti baris `akses.hash = ''`
di `.env` server lewat File Manager → Edit. Baris itu hanya berisi hash, bukan kode.

Selama `akses.hash` kosong atau tidak sah, situs tetap terkunci. Mengganti kode membuat semua sesi lama
tidak berlaku.

## 7. Tabel database

Dengan Terminal:
```
cd ~/sidadu_app
php spark migrate
```
Harus muncul tiga migration. Jangan jalankan `migrate:rollback`, `migrate:refresh`, `db:seed`, atau
`composer test` di server.

Tanpa Terminal: phpMyAdmin → pilih database `<user>_sidadu` → **Import** → file
`database/skema-sidadu.sql` dari paket di komputer. Setelah itu hapus folder `database/` dari server.

## 8. Uji dengan data fiktif

1. Dari Git Bash di folder proyek: `bash deploy/cek-produksi.sh` → semua harus OK.
2. Buka https://sidadu.my.id/ di jendela privat: hanya muncul "Masukkan kode". Coba kosong
   ("Masukkan kode untuk membuka akses."), lalu kode salah ("Kode tidak sesuai."), lalu kode benar.
3. Perawatan Supra GTR → **Busi** → Produk `UJI FIKTIF` → Simpan → muat ulang → nilai tetap.
   Kosongkan lagi → Simpan. Field yang kosong nanti diisi oleh impor.
4. Catatan → pensil sidebar → Tambah menu `Uji` → Simpan → pensil konten → tulis → Simpan.
   Lalu pensil sidebar → tombol minus pada `Uji` → konfirmasi → Simpan.
5. Coba di ponsel, lalu tombol **Keluar** di beranda.

## 9. Lapisan tambahan: Directory Privacy (wajib sebelum data asli)

Kode akses yang mudah ditebak hanya aman bila seluruh domain dilindungi lapisan lain.

1. Pastikan Force HTTPS Redirect (langkah 1) aktif.
2. **Files → Directory Privacy** → klik nama `public_html` → centang
   **Password protect this directory** → nama `SIDadu` → **Save**.
3. Buat user dengan username dan password kuat dari Password Generator (berbeda dari kode akses dan
   password cPanel). Simpan di pengelola password.
4. Uji: `bash deploy/cek-produksi.sh --privasi` (username dan password diminta tersembunyi).
   Tanpa kredensial lapisan, semua halaman dan endpoint harus 401.

Directory Privacy menulis baris `AuthType Basic` ke `public_html/.htaccess`. Saat memperbarui rilis,
jangan menimpa `.htaccess` begitu saja: salin isinya dulu, atau aktifkan ulang Directory Privacy lalu
uji lagi.

Bila ingin satu layar login tanpa lapisan ini, ganti dulu kode akses dengan kode panjang yang kuat
(langkah 6) **sebelum** data asli diimpor.

## 10. Impor data asli Supra GTR

Hanya setelah langkah 9 lulus.

1. phpMyAdmin → database `<user>_sidadu` → **Export** → simpan cadangan di komputer.
2. File Manager → buat folder `/home/<user>/sidadu_privat` (di luar public_html) → unggah
   `impor-supra-gtr-2019.json` → permissions `600`.
3. Pratinjau (tidak menulis):
   ```
   cd ~/sidadu_app
   php spark sidadu:impor /home/<user>/sidadu_privat/impor-supra-gtr-2019.json
   ```
   Harapan pada database yang baru: 17 halaman, 126 field diisi, 0 konflik, 4 catatan "dibuat".
   Konflik berarti field itu sudah berisi nilai lain dan **tidak** akan ditimpa.
4. Tulis (nama database harus sama persis dengan `.env`):
   ```
   php spark sidadu:impor /home/<user>/sidadu_privat/impor-supra-gtr-2019.json --tulis --db=<user>_sidadu
   ```
5. Jalankan pratinjau sekali lagi: semua harus "sudah sama" dan 0 diisi (bukti tidak ada duplikat).
6. Hapus `impor-supra-gtr-2019.json` dari server.

Tanpa Terminal: gunakan **Cron Jobs** sekali jalan (setiap menit), lalu hapus cron-nya setelah satu menit:
```
cd /home/<user>/sidadu_app && php spark sidadu:impor /home/<user>/sidadu_privat/impor-supra-gtr-2019.json > /home/<user>/sidadu_privat/hasil.txt 2>&1
```
Baca `hasil.txt` di File Manager. Untuk menulis, tambahkan `--tulis --db=<user>_sidadu`, ulangi, lalu
hapus cron, `hasil.txt`, dan file JSON. Impor aman bila terjalankan lebih dari sekali.

## 11. Memulihkan bila ada masalah

- **Kode**: ganti nama `sidadu_app` menjadi `sidadu_app_gagal`, ekstrak rilis sebelumnya sebagai
  `sidadu_app`, salin kembali `.env`. Pulihkan `public_html` dari zip cadangan langkah 2.
- **Database**: phpMyAdmin → database → **Import** file Export terakhir (langkah 2 atau 10.1).
- **Rilis berikutnya**: ekstrak ke folder sementara, tukar `sidadu_app` (bawa `.env` dan
  `writable/session`), perbarui isi `public_html` tanpa menghapus baris Directory Privacy, lalu
  `php spark migrate` dan `bash deploy/cek-produksi.sh --privasi`.
