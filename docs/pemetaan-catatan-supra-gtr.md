# Pemetaan catatan Supra GTR ke dashboard

Sumber: catatan Google Keep perawatan dan sparepart Supra GTR (TXT pribadi, tidak disimpan di Git).
Dokumen ini hanya mencatat **ke mana setiap bagian sumber akan diisi**. Isi, angka, nama,
dan harga tidak disalin ke sini. Data nyata diisi lewat `php spark sidadu:impor` dari file JSON
privat di luar repo, hanya ke database hosting yang terlindungi (`docs/deploy-cpanel.md`).

Urutan mengikuti TXT dari atas ke bawah. Bagian bertanda **Catatan** masuk Dashboard Catatan
(menu yang dibuat impor; namanya bisa diganti di Edit Sidebar).

| # | Bagian sumber | Tujuan |
|---|---|---|
| 1 | Daftar pengerjaan selanjutnya (paling atas) | Ringkasan: Pekerjaan selanjutnya |
| 2 | Nama kendaraan, jenis pemakaian, perawatan penting | Catatan Umum: tiga field pendek |
| 3 | Kebiasaan mencuci | Catatan Umum: Catatan pencucian dan penggunaan |
| 4 | Peringatan km berkala, tempat ganti oli, pilihan bengkel servis rutin, bengkel biasa, larangan sering servis | Catatan Umum: Catatan servis dan pemilihan bengkel |
| 5 | Ukuran kunci pas/ring/shock | Catatan Umum: Peralatan dan ukuran kunci |
| 6 | Keterangan "jadwal dari buku servis + google" | Catatan Umum: Keterangan sumber dan arti kode |
| 7 | Daftar variasi nama sebutan | Catatan Umum: Nama atau sebutan (variasi lain di Catatan lengkap lain) |
| 8 | Ringkasan Supra GTR: biaya servis lengkap, interval servis, jadwal terakhir dan berikutnya, bengkel terakhir | Ringkasan: Servis rutin |
| 8a | Acuan buku manual servis dan interval yang bertentangan | Ringkasan: Catatan tambahan (Figma Ringkasan hanya punya satu field interval) |
| 8b | Sisa stok oli dan tanggal pembaruan stok | **Catatan**: Persediaan Oli Supra GTR |
| 9 | Judul "Basic" | Grup Perawatan Dasar |
| 10 | Oli mesin: kapasitas, interval pilihan dan manual, jadwal, produk ori/aftermarket/dipilih, harga, kondisi oli, baut, ring, drat, perbaikan | Oli Mesin (field jadwal, produk, harga; sisanya Pilihan produk dan Catatan lengkap) |
| 11 | Air radiator, termasuk penambahan coolant terakhir | Air Radiator |
| 12 | Filter udara, termasuk cara pembersihan | Filter Udara |
| 13 | Busi, termasuk cop busi dan jadwal periksa | Busi |
| 14 | Daftar cek lampu dan kelistrikan | Lampu dan Kelistrikan: Bagian yang diperiksa |
| 15 | Judul "Misc" | Grup Perawatan Lanjutan |
| 16 | Minyak rem, termasuk DOT dan daftar produk | Minyak Rem |
| 17 | Kampas dan sistem rem, termasuk penggantian depan dan belakang | Kampas dan Sistem Rem |
| 18 | Kopling, termasuk jangka dan rentang harga | Kopling |
| 19 | Rantai dan gear: pelumasan, penyetelan, ketegangan, panjang, jangka, jadwal rantai dan gear terpisah, produk, kunci, tips rasio gear | Rantai dan Gear |
| 20 | Aki, termasuk cara cas dan rekomendasi jenis | Aki |
| 21 | Ban: ukuran depan dan belakang, jangka, jadwal, produk | Ban |
| 22 | Filter oli: interval, cara membersihkan, biaya bongkar | Filter Oli |
| 23 | Throttle Body dan TPS | Throttle Body dan TPS |
| 24 | Daftar "mekanik only" dari buku manual, beserta interval dan kode | Pemeriksaan Mekanik: Daftar pemeriksaan |
| 25 | Keterangan simbol panah dan kode G, B, L, P | Pemeriksaan Mekanik: Keterangan kode, dan Catatan Umum: Keterangan sumber |
| 26 | Pernyataan bahwa daftar mekanik sudah dicek | Pemeriksaan Mekanik: Catatan tambahan |
| 27 | Komponen ori lain dengan taksiran harga dan umur | Komponen dan Modifikasi: Komponen ori lain |
| 28 | Part modif | Komponen dan Modifikasi: Part modif |
| 29 | Keluhan yang sudah dilalui atau dialami | **Catatan**: Pengalaman Pribadi Supra GTR |
| 30 | Keluhan dari komentar forum | **Catatan**: Komentar Forum Supra GTR |
| 31 | Catatan lain soal bahan bakar | **Catatan**: Catatan Lain Supra GTR |
| 32 | Paragraf penutup tentang motor bebek | **Catatan**: Catatan Lain Supra GTR |
| 33 | Paragraf "jangan keseringan diservis" | Catatan Umum: Catatan servis dan pemilihan bengkel (dirujuk oleh peringatan di bagian 4) |
| 34 | Paragraf "jangan menggas penuh saat diam" | Catatan Umum: Catatan pencucian dan penggunaan |
| 35 | "Dibuat: Agustus 2024" | Sidebar: Dibuat dari (ditetapkan di `app/Config/Perawatan.php`) |

## Aturan saat mengisi data nanti

- Interval pilihan dan acuan buku manual diisi di field yang berbeda.
- Nilai yang tidak konsisten di sumber (misalnya 5 dan 6 bulan, rencana September dan
  November) tidak dipilih atau dikoreksi otomatis. Pemilik menentukan nilainya; keterangan
  yang bertentangan disimpan di catatan lengkap halaman terkait.
- Tanggal, target, dan harga diisi sebagai teks apa adanya (misalnya "2027-2028",
  "sampai aus", "Rp 30-50rb").
- Pengalaman dan komentar forum tetap catatan pengguna, bukan rekomendasi mekanik.

## Nilai yang sengaja dikosongkan saat impor

Impor tidak memilih di antara versi yang bertentangan. Field tunggal berikut dibiarkan kosong,
kedua versi disimpan di catatan halaman yang sama dengan awalan `[Tinjau]`:

- Ringkasan: Interval servis (5 dan 6 bulan) dan Target waktu berikutnya (September dan November).
- Air Radiator: Target kilometer berikutnya (jadwal penggantian dan "saat tune up").
- Busi: Tanggal terakhir dan Target waktu (tahun yang tidak cocok dengan bagian lain).
- Rantai dan Gear: Panjang rantai (panjang tertulis dan panjang rantai yang dipilih).

Terakhir diedit di kedua dashboard tidak diisi oleh impor.
