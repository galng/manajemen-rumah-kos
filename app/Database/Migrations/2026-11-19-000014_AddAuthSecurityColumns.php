<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tambah kolom keamanan authentication:
 * - locked_until: timestamp lockout akun setelah gagal login berulang
 * - failed_login_count: counter percobaan login gagal
 */
class AddAuthSecurityColumns extends Migration
{
    public function up()
    {
        // locked_until — kunci akun sementara
        if (! $this->db->fieldExists('locked_until', 'users')) {
            $this->forge->addColumn('users', [
                'locked_until' => [
                    'type'       => 'DATETIME',
                    'null'       => true,
                    'default'    => null,
                    'comment'    => 'Akun terkunci hingga waktu ini (setelah gagal login berulang)',
                ],
            ]);
        }

        // failed_login_count — counter percobaan gagal
        if (! $this->db->fieldExists('failed_login_count', 'users')) {
            $this->forge->addColumn('users', [
                'failed_login_count' => [
                    'type'       => 'INT',
                    'unsigned'   => true,
                    'null'       => false,
                    'default'    => 0,
                    'comment'    => 'Jumlah percobaan login gagal berturut-turut',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('locked_until', 'users')) {
            $this->forge->dropColumn('users', 'locked_until');
        }
        if ($this->db->fieldExists('failed_login_count', 'users')) {
            $this->forge->dropColumn('users', 'failed_login_count');
        }
    }
}
