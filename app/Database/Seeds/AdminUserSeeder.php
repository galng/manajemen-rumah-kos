<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run()
    {
        $exists = $this->db->table('users')->where('email', 'admin@kos.local')->get()->getRow();

        if ($exists) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('users')->insert([
            'name'          => 'Administrator',
            'email'         => 'admin@kos.local',
            'phone'         => '081200000000',
            'password_hash' => password_hash('password', PASSWORD_ARGON2ID),
            'role'          => 'admin',
            'is_active'     => 1,
            // Design doc §16: akun admin awal wajib ganti sandi saat login pertama
            'must_change_password' => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
    }
}
