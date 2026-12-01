<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel lisensi aplikasi (license key) untuk distribusi berbayar.
 *
 * Kunci lisensi bersifat mandiri (memuat checksum + masa berlaku di dalamnya)
 * sehingga dapat diaktifkan di instalasi pembeli yang belum punya baris apa pun.
 * Tabel ini menyimpan riwayat penerbitan di sisi penerbit serta status
 * aktivasi di sisi pengguna (aktif / dicabut / kedaluwarsa).
 *
 * Status (enum aplikasi, teks Indonesia):
 *   diterbitkan — kunci dibuat, belum pernah diaktifkan
 *   aktif       — lisensi terpasang & berlaku
 *   dicabut     — dicabut penerbit (aplikasi terkunci kembali)
 */
class CreateLicensesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'bigint', 'unsigned' => true, 'auto_increment' => true],
            'license_key'   => ['type' => 'varchar', 'constraint' => 64, 'null' => false],
            'customer_name' => ['type' => 'varchar', 'constraint' => 120, 'null' => true],
            'customer_email'=> ['type' => 'varchar', 'constraint' => 160, 'null' => true],
            'status'        => ['type' => 'varchar', 'constraint' => 20, 'null' => false, 'default' => 'diterbitkan'],
            'expires_at'    => ['type' => 'datetime', 'null' => true],
            'activated_at'  => ['type' => 'datetime', 'null' => true],
            'revoked_at'    => ['type' => 'datetime', 'null' => true],
            'notes'         => ['type' => 'varchar', 'constraint' => 255, 'null' => true],
            'issued_by'     => ['type' => 'bigint', 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'datetime', 'null' => false],
            'updated_at'    => ['type' => 'datetime', 'null' => false],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('license_key');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('issued_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('licenses', true);
    }

    public function down()
    {
        $this->forge->dropTable('licenses', true);
    }
}
