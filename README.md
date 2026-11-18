# SIDadu

Sistem Daus Terpadu, website pribadi untuk merapikan catatan yang sebelumnya ada di Google Keep.
Fokus awal adalah kelompok **Kendaraan** (Perawatan dan Catatan), terutama Honda Supra GTR 2019.

> **Status: siap dideploy ke https://sidadu.my.id/ (cPanel), belum terdeploy.**
> Semua halaman dilindungi kode akses (hanya hash di `.env`). Data pribadi asli baru boleh
> diimpor setelah situs produksi juga dilindungi Directory Privacy atau kode yang kuat.
> Langkah lengkap: `docs/deploy-cpanel.md`.

## Kebutuhan

- PHP 8.2 atau lebih baru, dengan ekstensi `intl`, `mbstring`, dan `mysqli` (XAMPP sudah menyertakannya)
- Composer 2
- MariaDB (XAMPP) untuk menyimpan nilai dashboard Perawatan

Teknologi: CodeIgniter 4.7, Bootstrap 5.3 (file lokal), HTML, CSS, dan JavaScript biasa. Tidak ada proses build.

## Pemasangan

```bash
composer install
cp .env.example .env      # lalu isi nilainya
```

Buat database kosong (sekali saja):

```sql
CREATE DATABASE sidadu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Isi `database.default.*` di `.env` dengan user yang hanya punya hak atas database `sidadu`.
File `.env` berisi rahasia lokal dan tidak masuk Git.

Isi hash kode akses lokal (kode diketik tersembunyi, hanya hash yang ditulis ke `.env`):

```bash
php spark sidadu:kode-hash --env "D:/Project Coding Daus/Web/Website SIDADU/SIDADU/.env"
```

Tanpa `akses.hash` yang sah, semua halaman tetap terkunci.

Buat tabel (hanya menambah tabel baru, tidak menghapus apa pun):

```bash
php spark migrate
```

Jangan jalankan `migrate:rollback`, `migrate:refresh`, atau `db:seed` pada `sidadu`.

Catatan MariaDB XAMPP di komputer ini (Oktober 2026): teks log pernah tertulis ke file
tabel sistem sehingga tabelnya rusak. Penyebabnya diduga berkaitan dengan start lewat XAMPP Control Panel, tetapi belum terbukti.
Start yang sudah terbukti aman adalah `D:\Apps\xampp\mysql_start.bat`; biarkan jendelanya
tetap terbuka. Untuk menghentikan, jalankan `D:\Apps\xampp\mysql\bin\mysqladmin -u root shutdown`.
Jangan pakai `mysql_stop.bat`, karena skrip itu mematikan proses secara paksa.

## Menjalankan

```bash
php spark serve
```

Buka http://localhost:8080

Tes otomatis:

```bash
composer test
```

Tes memakai database terpisah `sidadu_test` dengan akun `sidadu_test` yang hanya berhak atas
database itu (isi `database.tests.*` di `.env`). Tes menghapus dan membuat ulang tabel di
`sidadu_test`. Tes database memakai `tests/_support/DatabaseUjiTrait.php`, yang memeriksa
konfigurasi (tanpa DSN, nama database `sidadu_test`) dan menjalankan `SELECT DATABASE()`
sebelum migration atau reset apa pun; bila tidak cocok, tes berhenti tanpa mengubah tabel.
Buat sekali saja:

```sql
CREATE DATABASE sidadu_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sidadu_test'@'localhost' IDENTIFIED BY '...';
GRANT ALL PRIVILEGES ON sidadu_test.* TO 'sidadu_test'@'localhost';
```

## Halaman yang tersedia

| Alamat | Isi |
|---|---|
| `/` | Layar "Masukkan kode"; setelah kode benar: beranda dengan kartu Kendaraan dan tombol Keluar |
| `POST /masuk`, `POST /keluar` | Buka dan tutup akses |
| `/kendaraan` | Kategori: Perawatan dan Catatan |
| `/kendaraan/perawatan` | Pilihan kendaraan: Supra GTR 2019, Beat 2023, Agya 2021 |
| `/kendaraan/perawatan/supra-gtr-2019` | Dashboard Perawatan Supra GTR: Ringkasan |
| `/kendaraan/perawatan/supra-gtr-2019/{halaman}` | 16 halaman lain, misalnya `oli-mesin`, `rantai-gear` |
| `/kendaraan/perawatan/beat-2023`, `agya-2021` | Halaman sementara "belum tersedia" |
| `/kendaraan/catatan` | Dashboard Catatan (halaman pertama) |
| `/kendaraan/catatan/{kunci}` | Satu halaman Catatan; `?mode=konten` Edit Konten, `?mode=sidebar` Edit Sidebar |

Daftar kendaraan ditulis di `app/Controllers/Kendaraan.php`.

## Dashboard Perawatan

- Menu dan field tiap halaman ditetapkan di `app/Config/Perawatan.php`. Pengguna hanya
  mengubah nilai; tidak ada tombol Tambah, Edit, atau Hapus.
- Nilai disimpan di tabel `perawatan_nilai`: satu baris per kendaraan dan halaman, isian
  dalam JSON di kolom `nilai`, indeks unik (`kendaraan`, `halaman`). Simpan menimpa baris
  yang sama dalam satu transaksi; nilai kosong dan `0` disimpan apa adanya.
- Isi `nilai` harus objek JSON berisi nama field => teks. Bentuk lain (daftar, angka, null,
  objek bertingkat) dianggap rusak: halaman menampilkan galat tanpa formulir, dan record
  tidak diubah agar bisa diperiksa.
- Simpan memakai POST ke alamat halaman, dengan CSRF bawaan CodeIgniter. Kiriman yang
  memuat field asing, tidak lengkap, atau bukan teks ditolak tanpa mengubah data. Bila
  kiriman tidak lengkap dan nilai tersimpan juga gagal dibaca, formulir tidak ditampilkan;
  tulisan yang terkirim hanya tampil untuk disalin.
- "Terakhir diedit" di bawah sidebar diubah lewat ikon pensil di sebelahnya: editor kecil
  (Simpan/Batal) terbuka di tempat yang sama, tanpa pindah halaman. Nilainya teks bebas manual
  (misalnya `17/10/2026`, `17 Okt`, `Oktober 2026`, atau kosong), disimpan apa adanya tanpa
  format tanggal, dan tidak berubah otomatis saat formulir lain disimpan. Lokasi penyimpanannya
  tetap kunci `terakhir_diedit` di halaman `catatan-umum` (`Config\Perawatan::$terakhirDiedit`),
  tetapi field itu tidak lagi ada di formulir Catatan Umum.
- Editor mengirim POST lewat `fetch` ke `/kendaraan/perawatan/{kendaraan}/metadata/terakhir-diedit`.
  Endpoint ini hanya mengubah kunci tersebut (digabung dalam transaksi), membalas JSON, dan
  menyertakan token CSRF baru yang dipasang ke formulir utama, sehingga isian formulir utama
  yang belum disimpan tidak hilang dan tetap bisa disimpan. Editor memerlukan JavaScript.
- Jangan mengganti nama kunci field yang sudah berisi data. Kunci lama di database tetap
  disimpan, tetapi tidak tampil lagi.
- Pemetaan bagian catatan TXT ke halaman: `docs/pemetaan-catatan-supra-gtr.md`.

## Akses

- Satu kolom kode (password, bisa ditempel). Pesan: kosong "Masukkan kode untuk membuka akses.",
  salah "Kode tidak sesuai.". Sebelum kode benar, kartu, dashboard, dan data tidak dikirim.
- Kode diperiksa di server dengan `password_verify()` terhadap `akses.hash` di `.env`
  (`Config\Akses`). Tidak ada kode bawaan; hash kosong berarti terkunci.
- Filter global `akses` (`app/Filters/AksesFilter.php`) melindungi semua route kecuali beranda dan
  `POST /masuk`, termasuk Simpan, editor Terakhir diedit, dan Catatan. GET dialihkan ke beranda;
  POST/fetch mendapat 401 tanpa menyimpan.
- Sesi CodeIgniter: ID diganti saat masuk, berlaku 30 hari dari saat masuk (diperiksa di server),
  otomatis batal bila kode diganti. Keluar lewat POST dengan CSRF.
- Percobaan salah dibatasi di database (`akses_percobaan`, IP disimpan sebagai hash): 5 per IP dan
  30 total per 15 menit, lalu terkunci 15 menit. Membuang cookie tidak mereset hitungan.
- Semua respons `Cache-Control: no-store, private` dan `X-LiteSpeed-Cache-Control: no-cache`.

## Dashboard Catatan

- Sidebar jingga tua, identitas KENDARAAN / Catatan, Cari menu, Cari di halaman ini, Kembali ke
  Kategori, dan Terakhir diedit (manual).
- **Mode Baca**: isi teks biasa, baris kosong memisahkan paragraf, selalu di-escape.
- **Edit Konten** (pensil kanan atas): textarea besar, Simpan dan Batal.
- **Edit Sidebar** (pensil sidebar): ganti nama (pensil), hapus beserta isi (minus, dengan konfirmasi),
  urutkan (seret pegangan tiga garis, atau panah atas/bawah), Tambah menu, dan Terakhir diedit.
  Perubahan berlaku setelah Simpan; Batal membuangnya.
- Tabel terpisah dari Perawatan: `catatan_halaman` (kunci stabil, judul, isi, urutan) dan
  `catatan_buku` (Terakhir diedit). Simpan dari tab lama yang sudah basi ditolak tanpa menimpa.

## Deploy dan impor data

- `php deploy/buat-rilis.php` membuat zip bersih di `../rilis/` (app dan vendor `--no-dev` di luar
  `public_html`, tanpa `.env`, sesi, log, tes, atau data).
- `deploy/env.produksi.contoh`, `deploy/skema-sidadu.sql` (skema untuk phpMyAdmin), dan
  `deploy/cek-produksi.sh` (cek HTTPS, file privat, dan halaman terkunci dari luar).
- `php spark sidadu:impor <file.json>` pratinjau impor; `--tulis --db=<nama>` hanya di
  `ENVIRONMENT=production`. Hanya mengisi field kosong, tidak menimpa, dan impor ulang tidak
  menggandakan. File data asli disimpan di luar repo dan tidak pernah masuk Git.
- Langkah lengkap: `docs/deploy-cpanel.md`.

## File penting

- `app/Config/Routes.php`: daftar alamat
- `app/Controllers/`: logika halaman
- `app/Views/layouts/main.php`: kerangka halaman awal (identitas, footer, CSS, dan JS)
- `app/Views/layouts/dashboard.php`: kerangka dashboard (sidebar dan konten)
- `app/Views/perawatan/halaman.php`: formulir halaman Perawatan
- `app/Models/PerawatanNilaiModel.php`: baca dan simpan nilai
- `app/Views/partials/ikon.php`: ikon SVG
- `public/assets/css/sidadu.css`: gaya SIDadu, warna di bagian `:root`
- `public/assets/css/dashboard.css` dan `public/assets/js/dashboard.js`: dashboard (menu, pencarian, editor Terakhir diedit)
- `public/assets/js/transisi.js`: klik selama perpindahan halaman

## Animasi

Durasi dan kurva diatur lewat variabel di `:root` pada `public/assets/css/sidadu.css`:
`--sd-durasi` (warna hover, 380 ms), `--sd-durasi-gerak` (kartu, submenu, panah, menu ponsel,
400 ms), `--sd-durasi-halaman` (perpindahan halaman, 550 ms), `--sd-kurva` (ease-in-out), dan
`--sd-angkat` (kartu naik 3 px).

- Perpindahan halaman memakai View Transition bawaan browser (Chrome/Edge 126+, Safari 18.2+):
  halaman lama memudar keluar lalu halaman baru memudar masuk, sementara identitas, sidebar
  desktop, bilah ponsel, dan footer tetap diam. Browser lain langsung menampilkan halaman baru.
  Refresh dan alamat yang diketik tidak dianimasikan.
- Teks tidak dianimasikan dengan opacity/transform (Chrome mengganti antialiasing selama animasi
  sehingga teks tampak menebal lalu menipis); kartu diangkat dengan `top` relatif.
- `assets/js/transisi.js` meneruskan klik biasa yang jatuh selama transisi halaman.
- Grup sidebar dibuka-tutup oleh CSS berdasarkan `aria-expanded`. Keadaan grup (cookie sesi
  `sd_grup`) dan posisi gulir sidebar (`sessionStorage`) dibawa ke halaman berikutnya agar
  sidebar tidak melompat.
- Bila perangkat/browser memilih *reduced motion*, gerakan dimatikan; fungsi tetap sama.

Font Inter di-preload pada kedua layout (`<link rel="preload" ... crossorigin>`), sehingga frame
pertama halaman baru sudah memakai Inter, bukan font pengganti.

Debug Toolbar CodeIgniter tidak disisipkan ke halaman biasa (`disableOnHeaders` di
`app/Config/Toolbar.php`), karena skripnya dimuat sebelum CSS dan membuat Chrome melewati transisi.
Mode development dan halaman galat tetap sama; data debug tetap direkam dan tautannya ada di
header respons `Debugbar-Link`. Hapus baris `Sec-Fetch-Dest` di sana untuk menampilkannya lagi.

## Aset pihak ketiga

Semua aset disimpan lokal di `public/assets/`, beserta lisensinya.

- Bootstrap 5.3.8 (MIT): `public/assets/bootstrap/`
- Inter, subset latin (SIL OFL 1.1): `public/assets/fonts/inter/`
- Tabler Icons 3.49.0 (MIT): disalin ke `app/Views/partials/ikon.php` dan `app/Views/partials/ikon_ui.php`

## Tahap berikutnya

1. ~~Perapian dan database~~ (selesai).
2. ~~Dashboard Perawatan Supra GTR~~ (selesai).
3. ~~Dashboard Catatan~~ (selesai, menunggu peninjauan).
4. ~~Akses kode dan autentikasi backend~~ (selesai, menunggu peninjauan).
5. **Deploy ke cPanel** (sidadu.my.id) dan lapisan Directory Privacy: paket dan panduan siap,
   dijalankan pemilik akun (`docs/deploy-cpanel.md`).
6. **Impor isi catatan TXT** ke database hosting yang terlindungi, lalu peninjauan nilai bertanda
   `[Tinjau]` oleh pemilik.
