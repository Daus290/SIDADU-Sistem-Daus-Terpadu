<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Struktur dashboard Perawatan: urutan menu dan field tetap per halaman.
 * Pengguna hanya mengubah nilai field; struktur hanya diubah lewat file ini.
 * Nilai tersimpan di tabel `perawatan_nilai` dengan kunci field di bawah,
 * jadi jangan mengganti nama kunci yang sudah berisi data.
 *
 * Halaman:
 *   menu   label di sidebar
 *   judul  judul halaman (bawaan: sama dengan menu)
 *   grup   nama grup sidebar; halaman bergrup yang berurutan menjadi satu grup
 *   field  kunci => [
 *            label, contoh (placeholder),
 *            tipe   'teks' (bawaan, satu baris, dua kolom di desktop) atau 'area' (textarea selebar formulir),
 *            tinggi 'pendek' | 'luas' untuk area (bawaan sedang),
 *            bagian judul bagian yang ditampilkan sebelum field ini,
 *          ]
 */
class Perawatan extends BaseConfig
{
    /** Batas panjang isian, juga dipakai di atribut maxlength. */
    public int $panjangTeks = 500;

    public int $panjangArea = 50000;

    /** Keterangan bawah sidebar "Dibuat dari:", per kendaraan. */
    public array $sumber = [
        'supra-gtr-2019' => ['Google Keep', 'Agustus 2024'],
    ];

    /**
     * Lokasi nilai "Terakhir diedit" di sidebar: [halaman, kunci field] di tabel `perawatan_nilai`.
     * Nilainya teks bebas manual (tanpa format tanggal), diubah hanya lewat editor sidebar
     * (POST /kendaraan/perawatan/{kendaraan}/metadata/terakhir-diedit). Kunci ini sengaja tidak
     * ada di daftar field halaman tersebut, agar Simpan formulir utama tidak pernah menimpanya.
     */
    public array $terakhirDiedit = ['catatan-umum', 'terakhir_diedit'];

    /** Kendaraan yang belum punya daftar halaman tetap memakai halaman "belum tersedia". */
    public array $halaman = [
        'supra-gtr-2019' => [
            'ringkasan' => [
                'menu'  => 'Ringkasan',
                'field' => [
                    'pekerjaan_selanjutnya' => ['label' => 'Pekerjaan selanjutnya', 'contoh' => 'Tulis pekerjaan yang perlu dilakukan, satu per baris...', 'tipe' => 'area'],
                    'interval_servis'       => ['label' => 'Interval servis', 'contoh' => 'Masukkan interval servis', 'bagian' => 'Servis rutin'],
                    'km_terakhir_servis'    => ['label' => 'Terakhir servis pada kilometer', 'contoh' => 'Masukkan kilometer terakhir servis'],
                    'tanggal_terakhir'      => ['label' => 'Tanggal terakhir servis', 'contoh' => 'Masukkan tanggal terakhir servis'],
                    'target_km'             => ['label' => 'Target kilometer berikutnya', 'contoh' => 'Masukkan target kilometer'],
                    'target_waktu'          => ['label' => 'Target waktu berikutnya', 'contoh' => 'Masukkan target waktu'],
                    'bengkel_terakhir'      => ['label' => 'Bengkel terakhir', 'contoh' => 'Masukkan nama bengkel'],
                    'biaya_servis'          => ['label' => 'Biaya servis', 'contoh' => 'Masukkan biaya servis'],
                    'catatan_tambahan'      => ['label' => 'Catatan tambahan', 'contoh' => 'Tulis catatan tambahan...', 'tipe' => 'area'],
                ],
            ],
            'catatan-umum' => [
                'menu'  => 'Catatan Umum',
                'field' => [
                    'nama_sebutan'           => ['label' => 'Nama atau sebutan kendaraan', 'contoh' => 'Masukkan nama atau sebutan'],
                    'jenis_pemakaian'        => ['label' => 'Jenis pemakaian', 'contoh' => 'Masukkan jenis pemakaian'],
                    'perawatan_penting'      => ['label' => 'Perawatan penting', 'contoh' => 'Masukkan perawatan penting'],
                    'pencucian_penggunaan'   => ['label' => 'Catatan pencucian dan penggunaan', 'contoh' => 'Tulis kebiasaan pencucian dan cara penggunaan...', 'tipe' => 'area'],
                    'servis_bengkel'         => ['label' => 'Catatan servis dan pemilihan bengkel', 'contoh' => 'Tulis catatan servis, tempat ganti oli, dan pilihan bengkel...', 'tipe' => 'area'],
                    'peralatan_kunci'        => ['label' => 'Peralatan dan ukuran kunci', 'contoh' => 'Tulis peralatan dan ukuran kunci, satu per baris...', 'tipe' => 'area'],
                    'keterangan_sumber_kode' => ['label' => 'Keterangan sumber dan arti kode G, B, L, P', 'contoh' => 'Tulis sumber jadwal dan arti kode tindakan...', 'tipe' => 'area'],
                    'catatan_lengkap'        => ['label' => 'Catatan lengkap lain', 'contoh' => 'Tulis catatan perawatan umum lainnya...', 'tipe' => 'area', 'tinggi' => 'luas'],
                ],
            ],

            // Perawatan Dasar
            'oli-mesin' => [
                'menu'  => 'Oli mesin',
                'judul' => 'Oli Mesin',
                'grup'  => 'Perawatan Dasar',
                'field' => [
                    'kapasitas'        => ['label' => 'Kapasitas oli', 'contoh' => 'Masukkan kapasitas oli'],
                    'interval_pilihan' => ['label' => 'Interval penggantian pilihan', 'contoh' => 'Masukkan interval pilihan'],
                    'interval_manual'  => ['label' => 'Interval menurut catatan buku manual', 'contoh' => 'Masukkan interval manual'],
                    'km_terakhir'      => ['label' => 'Kilometer penggantian terakhir', 'contoh' => 'Masukkan kilometer terakhir'],
                    'tanggal_terakhir' => ['label' => 'Tanggal penggantian terakhir', 'contoh' => 'Masukkan tanggal terakhir'],
                    'target_km'        => ['label' => 'Target kilometer berikutnya', 'contoh' => 'Masukkan target kilometer'],
                    'target_waktu'     => ['label' => 'Target waktu berikutnya', 'contoh' => 'Masukkan target waktu'],
                    'produk'           => ['label' => 'Produk yang digunakan', 'contoh' => 'Masukkan produk oli'],
                    'harga'            => ['label' => 'Harga', 'contoh' => 'Masukkan harga'],
                    'pilihan_produk'   => ['label' => 'Pilihan produk dan alternatif', 'contoh' => 'Tulis pilihan produk, alternatif, dan keterangan singkat...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'  => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis pengalaman pemakaian, kondisi baut dan ring, kebocoran, perbaikan, keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],
            'air-radiator' => [
                'menu'  => 'Air radiator',
                'judul' => 'Air Radiator',
                'grup'  => 'Perawatan Dasar',
                'field' => [
                    'interval_pilihan' => ['label' => 'Interval pemeriksaan dan penggantian', 'contoh' => 'Masukkan interval pilihan'],
                    'interval_manual'  => ['label' => 'Interval menurut catatan buku manual', 'contoh' => 'Masukkan interval manual'],
                    'km_terakhir'      => ['label' => 'Kilometer penggantian terakhir', 'contoh' => 'Masukkan kilometer terakhir'],
                    'tanggal_terakhir' => ['label' => 'Tanggal penggantian terakhir', 'contoh' => 'Masukkan tanggal terakhir'],
                    'target_km'        => ['label' => 'Target kilometer berikutnya', 'contoh' => 'Masukkan target kilometer'],
                    'target_waktu'     => ['label' => 'Target waktu berikutnya', 'contoh' => 'Masukkan target waktu'],
                    'tambah_terakhir'  => ['label' => 'Penambahan coolant terakhir', 'contoh' => 'Masukkan kilometer atau waktu penambahan'],
                    'produk'           => ['label' => 'Produk yang digunakan', 'contoh' => 'Masukkan produk coolant'],
                    'harga'            => ['label' => 'Harga', 'contoh' => 'Masukkan harga'],
                    'pilihan_produk'   => ['label' => 'Pilihan produk dan alternatif', 'contoh' => 'Tulis pilihan produk, alternatif, dan keterangan singkat...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'  => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis kondisi, kebocoran, perbaikan, keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],
            'filter-udara' => [
                'menu'  => 'Filter udara',
                'judul' => 'Filter Udara',
                'grup'  => 'Perawatan Dasar',
                'field' => [
                    'interval_pilihan'    => ['label' => 'Interval pembersihan atau pemeriksaan', 'contoh' => 'Masukkan interval pilihan'],
                    'interval_manual'     => ['label' => 'Interval menurut catatan buku manual', 'contoh' => 'Masukkan interval manual'],
                    'km_terakhir'         => ['label' => 'Kilometer terakhir dibersihkan atau diganti', 'contoh' => 'Masukkan kilometer terakhir'],
                    'tanggal_terakhir'    => ['label' => 'Tanggal terakhir dibersihkan atau diganti', 'contoh' => 'Masukkan tanggal terakhir'],
                    'target_km'           => ['label' => 'Target kilometer berikutnya', 'contoh' => 'Masukkan target kilometer'],
                    'target_waktu'        => ['label' => 'Target waktu berikutnya', 'contoh' => 'Masukkan target waktu'],
                    'produk'              => ['label' => 'Produk yang digunakan', 'contoh' => 'Masukkan produk filter udara'],
                    'harga'               => ['label' => 'Harga', 'contoh' => 'Masukkan harga'],
                    'catatan_pembersihan' => ['label' => 'Catatan pembersihan', 'contoh' => 'Tulis cara dan kondisi saat pembersihan...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'     => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis pengalaman pemakaian, perbaikan, keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],
            'busi' => [
                'menu'  => 'Busi',
                'grup'  => 'Perawatan Dasar',
                'field' => [
                    'interval_pilihan' => ['label' => 'Interval penggantian pilihan', 'contoh' => 'Masukkan interval pilihan'],
                    'interval_manual'  => ['label' => 'Interval menurut catatan buku manual', 'contoh' => 'Masukkan interval manual'],
                    'km_terakhir'      => ['label' => 'Kilometer penggantian terakhir', 'contoh' => 'Masukkan kilometer terakhir'],
                    'tanggal_terakhir' => ['label' => 'Tanggal penggantian terakhir', 'contoh' => 'Masukkan tanggal terakhir'],
                    'target_km'        => ['label' => 'Target kilometer berikutnya', 'contoh' => 'Masukkan target kilometer'],
                    'target_waktu'     => ['label' => 'Target waktu berikutnya', 'contoh' => 'Masukkan target waktu'],
                    'cop_terakhir'     => ['label' => 'Cop busi terakhir diganti', 'contoh' => 'Masukkan kilometer atau waktu penggantian cop'],
                    'produk'           => ['label' => 'Produk yang digunakan', 'contoh' => 'Masukkan produk busi'],
                    'harga'            => ['label' => 'Harga', 'contoh' => 'Masukkan harga'],
                    'pilihan_produk'   => ['label' => 'Pilihan ori dan aftermarket', 'contoh' => 'Tulis pilihan busi ori, aftermarket, dan jangka pakainya...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'  => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis jadwal pemeriksaan, pengalaman pemakaian, keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],
            'lampu-kelistrikan' => [
                'menu'  => 'Lampu dan kelistrikan',
                'judul' => 'Lampu dan Kelistrikan',
                'grup'  => 'Perawatan Dasar',
                'field' => [
                    'bagian_diperiksa'     => ['label' => 'Bagian yang diperiksa', 'contoh' => 'Tulis bagian yang diperiksa, satu per baris...', 'tipe' => 'area'],
                    'pemeriksaan_terakhir' => ['label' => 'Catatan pemeriksaan terakhir', 'contoh' => 'Tulis waktu dan hasil pemeriksaan terakhir...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'target_pemeriksaan'   => ['label' => 'Target pemeriksaan berikutnya', 'contoh' => 'Masukkan target pemeriksaan'],
                    'catatan_lengkap'      => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis penggantian lampu, perbaikan kelistrikan, keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],

            // Perawatan Lanjutan
            'minyak-rem' => [
                'menu'  => 'Minyak rem',
                'judul' => 'Minyak Rem',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_periksa' => ['label' => 'Interval pemeriksaan', 'contoh' => 'Masukkan interval pemeriksaan'],
                    'interval_manual'  => ['label' => 'Interval menurut catatan buku manual', 'contoh' => 'Masukkan interval manual'],
                    'interval_ganti'   => ['label' => 'Interval penggantian', 'contoh' => 'Masukkan interval penggantian'],
                    'spesifikasi'      => ['label' => 'Spesifikasi DOT', 'contoh' => 'Masukkan spesifikasi DOT'],
                    'terakhir'         => ['label' => 'Penggantian terakhir', 'contoh' => 'Masukkan kilometer atau waktu terakhir'],
                    'target'           => ['label' => 'Target penggantian berikutnya', 'contoh' => 'Masukkan kilometer atau waktu target'],
                    'produk'           => ['label' => 'Produk yang digunakan', 'contoh' => 'Masukkan produk minyak rem'],
                    'harga'            => ['label' => 'Harga atau rentang harga', 'contoh' => 'Masukkan harga'],
                    'pilihan_produk'   => ['label' => 'Pilihan produk dan alternatif', 'contoh' => 'Tulis pilihan produk, spesifikasi, dan keterangan singkat...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'  => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis kondisi, perbaikan, keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],
            'kampas-rem' => [
                'menu'  => 'Kampas dan sistem rem',
                'judul' => 'Kampas dan Sistem Rem',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_periksa'   => ['label' => 'Interval pemeriksaan', 'contoh' => 'Masukkan interval pemeriksaan'],
                    'interval_manual'    => ['label' => 'Interval menurut catatan buku manual', 'contoh' => 'Masukkan interval manual'],
                    'depan_terakhir'     => ['label' => 'Penggantian kampas depan terakhir', 'contoh' => 'Masukkan kilometer atau waktu terakhir'],
                    'belakang_terakhir'  => ['label' => 'Penggantian kampas belakang terakhir', 'contoh' => 'Masukkan kilometer atau waktu terakhir'],
                    'target'             => ['label' => 'Target penggantian berikutnya', 'contoh' => 'Masukkan kilometer atau waktu target'],
                    'produk'             => ['label' => 'Produk yang digunakan', 'contoh' => 'Masukkan produk kampas rem'],
                    'harga'              => ['label' => 'Harga', 'contoh' => 'Masukkan harga'],
                    'catatan_lengkap'    => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis kondisi kampas, bunyi, perbaikan, keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],
            'kopling' => [
                'menu'  => 'Kopling',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_periksa' => ['label' => 'Interval pemeriksaan', 'contoh' => 'Masukkan interval pemeriksaan'],
                    'interval_manual'  => ['label' => 'Interval menurut catatan buku manual', 'contoh' => 'Masukkan interval manual'],
                    'perkiraan_jangka' => ['label' => 'Perkiraan jangka penggantian', 'contoh' => 'Masukkan perkiraan jangka penggantian'],
                    'terakhir'         => ['label' => 'Penggantian terakhir', 'contoh' => 'Masukkan kilometer atau waktu terakhir'],
                    'target'           => ['label' => 'Target penggantian berikutnya', 'contoh' => 'Masukkan kilometer atau waktu target'],
                    'produk'           => ['label' => 'Produk yang digunakan', 'contoh' => 'Masukkan produk kopling'],
                    'harga'            => ['label' => 'Harga atau rentang harga', 'contoh' => 'Masukkan harga'],
                    'catatan_lengkap'  => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis cara pemakaian, kondisi, perbaikan, keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],
            'rantai-gear' => [
                'menu'  => 'Rantai dan gear',
                'judul' => 'Rantai dan Gear',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_periksa'   => ['label' => 'Interval pemeriksaan', 'contoh' => 'Masukkan interval pemeriksaan'],
                    'interval_manual'    => ['label' => 'Interval menurut catatan buku manual', 'contoh' => 'Masukkan interval manual'],
                    'interval_pelumasan' => ['label' => 'Interval pelumasan atau penyetelan', 'contoh' => 'Masukkan interval pelumasan'],
                    'perkiraan_jangka'   => ['label' => 'Perkiraan jangka pakai', 'contoh' => 'Masukkan perkiraan jangka pakai'],
                    'ketegangan'         => ['label' => 'Ketegangan rantai', 'contoh' => 'Masukkan ketegangan rantai'],
                    'panjang'            => ['label' => 'Panjang rantai', 'contoh' => 'Masukkan panjang rantai'],
                    'gear_depan'         => ['label' => 'Spesifikasi gear depan', 'contoh' => 'Masukkan spesifikasi gear depan'],
                    'gear_belakang'      => ['label' => 'Spesifikasi gear belakang', 'contoh' => 'Masukkan spesifikasi gear belakang'],
                    'rantai_terakhir'    => ['label' => 'Penggantian rantai terakhir', 'contoh' => 'Masukkan kilometer atau waktu terakhir', 'bagian' => 'Jadwal rantai dan gear'],
                    'rantai_target'      => ['label' => 'Target penggantian rantai', 'contoh' => 'Masukkan kilometer atau waktu target'],
                    'gear_terakhir'      => ['label' => 'Penggantian gear terakhir', 'contoh' => 'Masukkan kilometer atau waktu terakhir'],
                    'gear_target'        => ['label' => 'Target penggantian gear', 'contoh' => 'Masukkan kilometer atau waktu target'],
                    'produk'             => ['label' => 'Produk yang digunakan', 'contoh' => 'Masukkan produk rantai dan gear'],
                    'harga'              => ['label' => 'Harga', 'contoh' => 'Masukkan harga'],
                    'pilihan_produk'     => ['label' => 'Pilihan produk dan alternatif', 'contoh' => 'Tulis pilihan produk ori, aftermarket, dan keterangan singkat...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'peralatan'          => ['label' => 'Peralatan dan ukuran kunci', 'contoh' => 'Tulis peralatan dan ukuran kunci, satu per baris...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'    => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis pelumasan, penyetelan, pilihan rasio gear, keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],
            'aki' => [
                'menu'  => 'Aki',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_periksa' => ['label' => 'Interval pemeriksaan', 'contoh' => 'Masukkan interval pemeriksaan'],
                    'interval_manual'  => ['label' => 'Interval menurut catatan buku manual', 'contoh' => 'Kosongkan jika tidak ada'],
                    'perkiraan_umur'   => ['label' => 'Perkiraan umur pakai', 'contoh' => 'Masukkan perkiraan umur pakai'],
                    'terakhir'         => ['label' => 'Penggantian terakhir', 'contoh' => 'Masukkan kilometer atau waktu terakhir'],
                    'target'           => ['label' => 'Target penggantian berikutnya', 'contoh' => 'Masukkan kilometer atau waktu target'],
                    'produk'           => ['label' => 'Produk yang digunakan', 'contoh' => 'Masukkan produk aki'],
                    'spesifikasi'      => ['label' => 'Spesifikasi', 'contoh' => 'Masukkan jenis dan kapasitas aki'],
                    'harga'            => ['label' => 'Harga atau rentang harga', 'contoh' => 'Masukkan harga'],
                    'pilihan_produk'   => ['label' => 'Pilihan produk dan alternatif', 'contoh' => 'Tulis pilihan aki ori, aftermarket, dan keterangan singkat...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_ces'      => ['label' => 'Catatan pemeriksaan atau pengisian daya', 'contoh' => 'Tulis hasil cek tegangan, pengisian daya, dan biayanya...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'  => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis pengalaman pemakaian, keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],
            'ban' => [
                'menu'  => 'Ban',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'ukuran_depan'     => ['label' => 'Ukuran ban depan', 'contoh' => 'Masukkan ukuran ban depan'],
                    'ukuran_belakang'  => ['label' => 'Ukuran ban belakang', 'contoh' => 'Masukkan ukuran ban belakang'],
                    'interval_periksa' => ['label' => 'Interval pemeriksaan', 'contoh' => 'Masukkan interval pemeriksaan'],
                    'interval_manual'  => ['label' => 'Interval menurut catatan buku manual', 'contoh' => 'Masukkan interval manual'],
                    'perkiraan_umur'   => ['label' => 'Perkiraan umur pakai', 'contoh' => 'Masukkan perkiraan umur pakai'],
                    'terakhir'         => ['label' => 'Penggantian terakhir', 'contoh' => 'Masukkan kilometer atau waktu terakhir'],
                    'target'           => ['label' => 'Target penggantian berikutnya', 'contoh' => 'Masukkan kilometer atau waktu target'],
                    'produk'           => ['label' => 'Produk yang digunakan', 'contoh' => 'Masukkan produk ban'],
                    'harga'            => ['label' => 'Harga atau rentang harga', 'contoh' => 'Masukkan harga'],
                    'pilihan_produk'   => ['label' => 'Pilihan produk dan alternatif', 'contoh' => 'Tulis pilihan ban ori, aftermarket, dan keterangan singkat...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'  => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis tekanan angin, tambal, kondisi alur, keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],
            'filter-oli' => [
                'menu'  => 'Filter oli',
                'judul' => 'Filter Oli',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_pilihan' => ['label' => 'Interval pembersihan pilihan', 'contoh' => 'Masukkan interval pilihan'],
                    'interval_manual'  => ['label' => 'Interval menurut catatan buku manual', 'contoh' => 'Masukkan interval manual'],
                    'terakhir'         => ['label' => 'Pembersihan terakhir', 'contoh' => 'Masukkan kilometer atau waktu terakhir'],
                    'target'           => ['label' => 'Target pembersihan berikutnya', 'contoh' => 'Masukkan kilometer atau waktu target'],
                    'jenis'            => ['label' => 'Jenis filter', 'contoh' => 'Masukkan jenis filter oli'],
                    'biaya'            => ['label' => 'Biaya', 'contoh' => 'Masukkan biaya'],
                    'catatan_proses'   => ['label' => 'Catatan proses dan kondisi', 'contoh' => 'Tulis cara pembersihan, bagian yang ikut diganti, dan kondisi filter...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'  => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],
            'throttle-body-tps' => [
                'menu'  => 'Throttle Body dan TPS',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_pilihan' => ['label' => 'Interval pembersihan', 'contoh' => 'Masukkan interval pembersihan'],
                    'km_terakhir'      => ['label' => 'Kilometer pembersihan terakhir', 'contoh' => 'Masukkan kilometer terakhir'],
                    'tanggal_terakhir' => ['label' => 'Tanggal pembersihan terakhir', 'contoh' => 'Masukkan tanggal terakhir'],
                    'target_km'        => ['label' => 'Target kilometer berikutnya', 'contoh' => 'Masukkan target kilometer'],
                    'target_waktu'     => ['label' => 'Target waktu berikutnya', 'contoh' => 'Masukkan target waktu'],
                    'produk'           => ['label' => 'Produk atau komponen yang digunakan', 'contoh' => 'Masukkan produk atau komponen'],
                    'biaya'            => ['label' => 'Biaya', 'contoh' => 'Masukkan biaya'],
                    'catatan_lengkap'  => ['label' => 'Catatan lengkap', 'contoh' => 'Tulis gejala, pembersihan, penggantian, keterangan lainnya...', 'tipe' => 'area'],
                ],
            ],

            'pemeriksaan-mekanik' => [
                'menu'  => 'Pemeriksaan Mekanik',
                'field' => [
                    'daftar_pemeriksaan'   => ['label' => 'Daftar pemeriksaan', 'contoh' => 'Tulis item pemeriksaan, interval, dan kode tindakan, satu per baris...', 'tipe' => 'area', 'tinggi' => 'luas'],
                    'keterangan_kode'      => ['label' => 'Keterangan kode tindakan G, B, L, P', 'contoh' => 'Tulis arti setiap kode tindakan...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'pemeriksaan_terakhir' => ['label' => 'Catatan pemeriksaan terakhir', 'contoh' => 'Tulis waktu, tempat, dan hasil pemeriksaan terakhir...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'rencana_berikutnya'   => ['label' => 'Rencana pemeriksaan berikutnya', 'contoh' => 'Tulis rencana pemeriksaan berikutnya...', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_tambahan'     => ['label' => 'Catatan tambahan', 'contoh' => 'Tulis catatan tambahan...', 'tipe' => 'area'],
                ],
            ],
            'komponen-modifikasi' => [
                'menu'  => 'Komponen dan Modifikasi',
                'field' => [
                    'komponen_ori'     => ['label' => 'Komponen ori lain', 'contoh' => 'Tulis komponen, spesifikasi, perkiraan harga, dan umur pakai...', 'tipe' => 'area', 'tinggi' => 'luas'],
                    'part_modif'       => ['label' => 'Part modif', 'contoh' => 'Tulis part modifikasi yang terpasang, satu per baris...', 'tipe' => 'area'],
                    'catatan_tambahan' => ['label' => 'Catatan tambahan', 'contoh' => 'Tulis catatan tambahan...', 'tipe' => 'area'],
                ],
            ],
        ],
    ];
}
