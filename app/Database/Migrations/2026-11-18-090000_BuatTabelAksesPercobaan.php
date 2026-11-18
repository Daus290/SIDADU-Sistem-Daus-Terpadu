<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Hitungan percobaan kode yang salah, per alamat IP (di-hash) dan satu baris global.
 * Disimpan di database agar pembatasan tetap berlaku walau cookie dibuang.
 */
class BuatTabelAksesPercobaan extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'kunci'        => ['type' => 'CHAR', 'constraint' => 64],
            'gagal'        => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'mulai'        => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'kunci_sampai' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
        ]);
        $this->forge->addPrimaryKey('kunci');

        $this->forge->createTable('akses_percobaan', true, [
            'ENGINE'  => 'InnoDB',
            'COMMENT' => 'Percobaan kode akses yang salah (IP di-hash), untuk pembatasan',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('akses_percobaan', true);
    }
}
