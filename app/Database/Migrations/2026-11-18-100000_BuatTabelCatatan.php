<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Dashboard Catatan, terpisah dari Perawatan:
 * - catatan_halaman: satu baris per menu (judul dan isi teks biasa). `kunci` stabil dan dipakai
 *   di alamat, sehingga mengganti judul tidak mengubah alamat dan impor ulang tidak menggandakan.
 * - catatan_buku: metadata per buku, saat ini hanya "Terakhir diedit" yang diisi manual.
 */
class BuatTabelCatatan extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'buku'       => ['type' => 'VARCHAR', 'constraint' => 50],
            'kunci'      => ['type' => 'VARCHAR', 'constraint' => 64],
            'judul'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'isi'        => ['type' => 'MEDIUMTEXT'],
            'urutan'     => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['buku', 'kunci']);
        $this->forge->createTable('catatan_halaman', true, [
            'ENGINE'  => 'InnoDB',
            'COMMENT' => 'Menu dan isi Dashboard Catatan, teks biasa',
        ]);

        $this->forge->addField([
            'buku'            => ['type' => 'VARCHAR', 'constraint' => 50],
            'terakhir_diedit' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('buku');
        $this->forge->createTable('catatan_buku', true, [
            'ENGINE'  => 'InnoDB',
            'COMMENT' => 'Metadata Dashboard Catatan per buku',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('catatan_buku', true);
        $this->forge->dropTable('catatan_halaman', true);
    }
}
