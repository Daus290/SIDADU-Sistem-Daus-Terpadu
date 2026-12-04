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
 *   menu       label di sidebar
 *   judul      judul halaman (bawaan: sama dengan menu)
 *   grup       nama grup sidebar; halaman bergrup yang berurutan menjadi satu grup
 *   kunci_lama kunci => ['tipe' => 'teks'|'area'] yang sudah dikeluarkan dari formulir,
 *              tetap dikenali untuk kompatibilitas impor JSON lama
 *   field      kunci => [
 *                label,
 *                tipe       'teks' (bawaan, satu baris, dua kolom di desktop) atau 'area' (textarea selebar formulir),
 *                tinggi     'pendek' | 'luas' untuk area (bawaan sedang),
 *                bagian     judul bagian yang ditampilkan sebelum field ini,
 *                baris_baru true bila field teks harus memulai baris baru di kolom kiri grid desktop,
 *                gabungan   list<string> kunci teks lama yang ditampilkan tergabung bila kunci baru belum ada,
 *              ]
 */
class Perawatan extends BaseConfig
{
    /** Batas panjang isian, juga dipakai di atribut maxlength. */
    public int $panjangTeks = 500;

    /** Batas panjang field gabungan (menampung 2 × $panjangTeks + pemisah " / "). */
    public int $panjangGabung = 1050;

    public int $panjangArea = 50000;

    /** Pemisah tampilan saat menggabungkan dua field teks lama yang belum disimpan dalam format baru. */
    public const PEMISAH_GABUNGAN = ' / ';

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

    public array $halaman = [
        'supra-gtr-2019' => [
            'ringkasan' => [
                'menu'  => 'Ringkasan',
                'field' => [
                    'pekerjaan_selanjutnya' => ['label' => 'Pekerjaan selanjutnya', 'tipe' => 'area'],
                    'interval_servis'       => ['label' => 'Interval servis', 'bagian' => 'Servis rutin'],
                    'bengkel_terakhir'      => ['label' => 'Bengkel terakhir'],
                    'biaya_servis'          => ['label' => 'Biaya servis'],
                    'terakhir_servis'       => ['label' => 'Terakhir servis', 'baris_baru' => true, 'gabungan' => ['km_terakhir_servis', 'tanggal_terakhir']],
                    'servis_berikutnya'     => ['label' => 'Servis berikutnya', 'gabungan' => ['target_km', 'target_waktu']],
                    'catatan_tambahan'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'catatan-umum' => [
                'menu'       => 'Catatan Umum',
                'kunci_lama' => [
                    'pencucian_penggunaan' => ['tipe' => 'area'],
                    'servis_bengkel'       => ['tipe' => 'area'],
                ],
                'field' => [
                    'nama_sebutan'           => ['label' => 'Nama atau sebutan kendaraan'],
                    'jenis_pemakaian'        => ['label' => 'Jenis pemakaian'],
                    'perawatan_penting'      => ['label' => 'Perawatan penting'],
                    'peralatan_kunci'        => ['label' => 'Peralatan dan ukuran kunci', 'tipe' => 'area'],
                    'keterangan_sumber_kode' => ['label' => 'Keterangan sumber dan arti kode', 'tipe' => 'area'],
                    'catatan_lengkap'        => ['label' => 'Catatan tambahan', 'tipe' => 'area', 'tinggi' => 'luas'],
                ],
            ],

            // Perawatan Dasar
            'oli-mesin' => [
                'menu'  => 'Oli mesin',
                'judul' => 'Oli Mesin',
                'grup'  => 'Perawatan Dasar',
                'field' => [
                    'interval_penggantian' => ['label' => 'Interval penggantian', 'gabungan' => ['interval_pilihan', 'interval_manual']],
                    'kapasitas'            => ['label' => 'Kapasitas oli'],
                    'produk'               => ['label' => 'Produk yang digunakan'],
                    'harga'                => ['label' => 'Harga'],
                    'terakhir_servis'      => ['label' => 'Terakhir ganti oli', 'gabungan' => ['km_terakhir', 'tanggal_terakhir']],
                    'servis_berikutnya'    => ['label' => 'Ganti oli berikutnya', 'gabungan' => ['target_km', 'target_waktu']],
                    'pilihan_produk'       => ['label' => 'Pilihan produk dan alternatif', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'air-radiator' => [
                'menu'  => 'Air radiator',
                'judul' => 'Air Radiator',
                'grup'  => 'Perawatan Dasar',
                'field' => [
                    'interval_penggantian' => ['label' => 'Interval penggantian', 'gabungan' => ['interval_pilihan', 'interval_manual']],
                    'tambah_terakhir'      => ['label' => 'Penambahan air radiator terakhir'],
                    'produk'               => ['label' => 'Produk yang digunakan'],
                    'harga'                => ['label' => 'Harga'],
                    'terakhir_servis'      => ['label' => 'Terakhir ganti air radiator', 'gabungan' => ['km_terakhir', 'tanggal_terakhir']],
                    'servis_berikutnya'    => ['label' => 'Ganti air radiator berikutnya', 'gabungan' => ['target_km', 'target_waktu']],
                    'pilihan_produk'       => ['label' => 'Pilihan produk dan alternatif', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'filter-udara' => [
                'menu'  => 'Filter udara',
                'judul' => 'Filter Udara',
                'grup'  => 'Perawatan Dasar',
                'field' => [
                    'interval_penggantian' => ['label' => 'Interval penggantian', 'gabungan' => ['interval_pilihan', 'interval_manual']],
                    'produk'               => ['label' => 'Produk yang digunakan', 'baris_baru' => true],
                    'harga'                => ['label' => 'Harga'],
                    'terakhir_servis'      => ['label' => 'Terakhir ganti filter udara', 'gabungan' => ['km_terakhir', 'tanggal_terakhir']],
                    'servis_berikutnya'    => ['label' => 'Ganti filter udara berikutnya', 'gabungan' => ['target_km', 'target_waktu']],
                    'catatan_pembersihan'  => ['label' => 'Pilihan produk dan alternatif', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'busi' => [
                'menu'  => 'Busi',
                'grup'  => 'Perawatan Dasar',
                'field' => [
                    'interval_penggantian' => ['label' => 'Interval penggantian', 'gabungan' => ['interval_pilihan', 'interval_manual']],
                    'cop_terakhir'         => ['label' => 'Cop busi terakhir diganti'],
                    'produk'               => ['label' => 'Produk yang digunakan'],
                    'harga'                => ['label' => 'Harga'],
                    'terakhir_servis'      => ['label' => 'Terakhir ganti busi', 'gabungan' => ['km_terakhir', 'tanggal_terakhir']],
                    'servis_berikutnya'    => ['label' => 'Ganti busi berikutnya', 'gabungan' => ['target_km', 'target_waktu']],
                    'pilihan_produk'       => ['label' => 'Pilihan produk dan alternatif', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'lampu-kelistrikan' => [
                'menu'       => 'Lampu dan kelistrikan',
                'judul'      => 'Lampu dan Kelistrikan',
                'grup'       => 'Perawatan Dasar',
                'kunci_lama' => [
                    'target_pemeriksaan' => ['tipe' => 'teks'],
                ],
                'field' => [
                    'bagian_diperiksa'     => ['label' => 'Bagian yang diperiksa', 'tipe' => 'area'],
                    'pemeriksaan_terakhir' => ['label' => 'Catatan pemeriksaan terakhir', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],

            // Perawatan Lanjutan
            'minyak-rem' => [
                'menu'  => 'Minyak rem',
                'judul' => 'Minyak Rem',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_pemeriksaan' => ['label' => 'Interval pemeriksaan', 'gabungan' => ['interval_periksa', 'interval_manual']],
                    'interval_ganti'       => ['label' => 'Perkiraan umur pakai'],
                    'spesifikasi'          => ['label' => 'Spesifikasi DOT'],
                    'produk'               => ['label' => 'Produk yang digunakan', 'baris_baru' => true],
                    'harga'                => ['label' => 'Harga'],
                    'terakhir'             => ['label' => 'Terakhir ganti minyak rem'],
                    'target'               => ['label' => 'Ganti minyak rem berikutnya'],
                    'pilihan_produk'       => ['label' => 'Pilihan produk dan alternatif', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'kampas-rem' => [
                'menu'  => 'Kampas rem',
                'judul' => 'Kampas Rem',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_pemeriksaan' => ['label' => 'Interval pemeriksaan', 'gabungan' => ['interval_periksa', 'interval_manual']],
                    'perkiraan_umur'       => ['label' => 'Perkiraan umur pakai'],
                    'produk'               => ['label' => 'Produk yang digunakan'],
                    'harga'                => ['label' => 'Harga'],
                    'terakhir'             => ['label' => 'Terakhir ganti kampas rem', 'gabungan' => ['depan_terakhir', 'belakang_terakhir']],
                    'target'               => ['label' => 'Ganti kampas rem berikutnya'],
                    'pilihan_produk'       => ['label' => 'Pilihan produk dan alternatif', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'kopling' => [
                'menu'  => 'Kopling',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_pemeriksaan' => ['label' => 'Interval pemeriksaan', 'gabungan' => ['interval_periksa', 'interval_manual']],
                    'perkiraan_jangka'     => ['label' => 'Perkiraan umur pakai'],
                    'produk'               => ['label' => 'Produk yang digunakan'],
                    'harga'                => ['label' => 'Harga'],
                    'terakhir'             => ['label' => 'Terakhir ganti kopling'],
                    'target'               => ['label' => 'Ganti kopling berikutnya'],
                    'pilihan_produk'       => ['label' => 'Pilihan produk dan alternatif', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'rantai-gear' => [
                'menu'  => 'Rantai dan gear',
                'judul' => 'Rantai dan Gear',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_pemeriksaan' => ['label' => 'Interval pemeriksaan', 'gabungan' => ['interval_periksa', 'interval_manual']],
                    'interval_pelumasan'   => ['label' => 'Interval pelumasan atau penyetelan'],
                    'perkiraan_jangka'     => ['label' => 'Perkiraan umur pakai'],
                    'ketegangan'           => ['label' => 'Ketegangan rantai'],
                    'panjang'              => ['label' => 'Panjang rantai'],
                    'gear_depan'           => ['label' => 'Spesifikasi gear depan', 'baris_baru' => true],
                    'gear_belakang'        => ['label' => 'Spesifikasi gear belakang'],
                    'produk'               => ['label' => 'Produk yang digunakan', 'bagian' => 'Jadwal rantai dan gear'],
                    'harga'                => ['label' => 'Harga'],
                    'rantai_terakhir'      => ['label' => 'Terakhir ganti rantai'],
                    'rantai_target'        => ['label' => 'Ganti rantai berikutnya'],
                    'gear_terakhir'        => ['label' => 'Terakhir ganti gear'],
                    'gear_target'          => ['label' => 'Ganti gear berikutnya'],
                    'pilihan_produk'       => ['label' => 'Pilihan produk dan alternatif', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'peralatan'            => ['label' => 'Peralatan dan ukuran kunci', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'aki' => [
                'menu'       => 'Aki',
                'grup'       => 'Perawatan Lanjutan',
                'kunci_lama' => [
                    'catatan_ces' => ['tipe' => 'area'],
                ],
                'field' => [
                    'interval_pemeriksaan' => ['label' => 'Interval pemeriksaan', 'gabungan' => ['interval_periksa', 'interval_manual']],
                    'perkiraan_umur'       => ['label' => 'Perkiraan umur pakai'],
                    'spesifikasi'          => ['label' => 'Spesifikasi'],
                    'produk'               => ['label' => 'Produk yang digunakan', 'baris_baru' => true],
                    'harga'                => ['label' => 'Harga'],
                    'terakhir'             => ['label' => 'Terakhir ganti aki'],
                    'target'               => ['label' => 'Ganti aki berikutnya'],
                    'pilihan_produk'       => ['label' => 'Pilihan produk dan alternatif', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'ban' => [
                'menu'  => 'Ban',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_pemeriksaan' => ['label' => 'Interval pemeriksaan', 'gabungan' => ['interval_periksa', 'interval_manual']],
                    'perkiraan_umur'       => ['label' => 'Perkiraan umur pakai'],
                    'ukuran_depan'         => ['label' => 'Ukuran ban depan'],
                    'ukuran_belakang'      => ['label' => 'Ukuran ban belakang'],
                    'produk'               => ['label' => 'Produk yang digunakan'],
                    'harga'                => ['label' => 'Harga'],
                    'terakhir'             => ['label' => 'Terakhir ganti ban'],
                    'target'               => ['label' => 'Ganti ban berikutnya'],
                    'pilihan_produk'       => ['label' => 'Pilihan produk dan alternatif', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'filter-oli' => [
                'menu'       => 'Filter oli',
                'judul'      => 'Filter Oli',
                'grup'       => 'Perawatan Lanjutan',
                'kunci_lama' => [
                    'catatan_proses' => ['tipe' => 'area'],
                ],
                'field' => [
                    'interval_pembersihan' => ['label' => 'Interval pemeriksaan', 'gabungan' => ['interval_pilihan', 'interval_manual']],
                    'jenis'                => ['label' => 'Produk yang digunakan', 'baris_baru' => true],
                    'biaya'                => ['label' => 'Harga'],
                    'terakhir'             => ['label' => 'Terakhir bersihkan filter oli'],
                    'target'               => ['label' => 'Bersihkan filter oli berikutnya'],
                    'pilihan_produk'       => ['label' => 'Pilihan produk dan alternatif', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'      => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'throttle-body-tps' => [
                'menu'  => 'Throttle Body dan TPS',
                'grup'  => 'Perawatan Lanjutan',
                'field' => [
                    'interval_pilihan'  => ['label' => 'Interval pemeriksaan'],
                    'produk'            => ['label' => 'Produk yang digunakan', 'baris_baru' => true],
                    'biaya'             => ['label' => 'Harga'],
                    'terakhir_servis'   => ['label' => 'Terakhir servis Throttle Body dan TPS', 'gabungan' => ['km_terakhir', 'tanggal_terakhir']],
                    'servis_berikutnya' => ['label' => 'Servis Throttle Body dan TPS berikutnya', 'gabungan' => ['target_km', 'target_waktu']],
                    'pilihan_produk'    => ['label' => 'Pilihan produk dan alternatif', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_lengkap'   => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],

            'pemeriksaan-mekanik' => [
                'menu'       => 'Pemeriksaan Mekanik',
                'kunci_lama' => [
                    'rencana_berikutnya' => ['tipe' => 'area'],
                ],
                'field' => [
                    'daftar_pemeriksaan'   => ['label' => 'Daftar pemeriksaan', 'tipe' => 'area', 'tinggi' => 'luas'],
                    'keterangan_kode'      => ['label' => 'Keterangan kode', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'pemeriksaan_terakhir' => ['label' => 'Catatan pemeriksaan terakhir', 'tipe' => 'area', 'tinggi' => 'pendek'],
                    'catatan_tambahan'     => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
            'komponen-modifikasi' => [
                'menu'  => 'Komponen dan Modifikasi',
                'field' => [
                    'komponen_ori'     => ['label' => 'Komponen ori lain', 'tipe' => 'area', 'tinggi' => 'luas'],
                    'part_modif'       => ['label' => 'Part modif', 'tipe' => 'area'],
                    'catatan_tambahan' => ['label' => 'Catatan tambahan', 'tipe' => 'area'],
                ],
            ],
        ],
    ];

    /**
     * Batas panjang karakter satu field sesuai tipenya.
     *
     * @param array<string, mixed> $field
     */
    public function batas(array $field): int
    {
        if (($field['tipe'] ?? 'teks') === 'area') {
            return $this->panjangArea;
        }

        return isset($field['gabungan']) ? $this->panjangGabung : $this->panjangTeks;
    }

    /**
     * Daftar kunci lama yang pernah dipakai halaman ini sebelum digabungkan atau dikeluarkan
     * dari formulir, beserta definisi tipenya untuk validasi impor JSON lama.
     *
     * @return array<string, array{tipe?: string}>
     */
    public function kunciLama(string $kendaraan, string $slug): array
    {
        $halaman = $this->halaman[$kendaraan][$slug] ?? [];
        $daftar  = $halaman['kunci_lama'] ?? [];

        foreach ($halaman['field'] ?? [] as $field) {
            foreach ($field['gabungan'] ?? [] as $kunciLama) {
                $daftar[$kunciLama] = ['tipe' => 'teks'];
            }
        }

        return $daftar;
    }

    /**
     * Mengisi nilai tampilan untuk field gabungan dari kunci lama bila kunci baru belum ada.
     * Bila kunci baru sudah ada (termasuk kosong ""), nilainya dipakai sebagai sumber utama.
     *
     * @param array<string, string> $nilai
     *
     * @return array<string, string>
     */
    public function isiGabungan(string $kendaraan, string $slug, array $nilai): array
    {
        foreach ($this->halaman[$kendaraan][$slug]['field'] ?? [] as $kunci => $field) {
            if (! isset($field['gabungan']) || array_key_exists($kunci, $nilai)) {
                continue;
            }

            $bagian = [];
            foreach ($field['gabungan'] as $kunciLama) {
                $isi = $nilai[$kunciLama] ?? '';
                if ($isi !== '') {
                    $bagian[] = $isi;
                }
            }

            $nilai[$kunci] = implode(self::PEMISAH_GABUNGAN, $bagian);
        }

        return $nilai;
    }
}
