<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Satu baris per kendaraan dan halaman Perawatan.
 * Struktur field ditentukan di app/Config/Perawatan.php; kolom `nilai`
 * hanya menyimpan isian halaman itu sebagai JSON.
 */
class BuatTabelPerawatanNilai extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kendaraan'  => ['type' => 'VARCHAR', 'constraint' => 50],
            'halaman'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'nilai'      => ['type' => 'MEDIUMTEXT'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['kendaraan', 'halaman']);

        // IF NOT EXISTS: tidak pernah menimpa tabel yang sudah ada.
        $this->forge->createTable('perawatan_nilai', true, [
            'ENGINE'  => 'InnoDB',
            'COMMENT' => 'Nilai formulir Perawatan, satu baris per kendaraan dan halaman',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('perawatan_nilai', true);
    }
}
