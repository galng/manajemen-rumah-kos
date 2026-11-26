<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel session server-side (DatabaseHandler) + tabel MFA / CAPTCHA / login audit.
 *
 * Session: menyimpan session ID di server, browser hanya menyimpan cookie ID.
 * user_totp: rahasia TOTP per user untuk MFA.
 * user_backup_codes: kode pemulihan sekali pakai.
 * login_attempts: catatan percobaan login (berhasil/gagal) untuk audit + rate limit.
 * captcha_challenges: tantangan CAPTCHA sementara (Turnstile/hCaptcha verification).
 */
class CreateSecurityTables extends Migration
{
    public function up()
    {
        // ------------------------------------------------------------------
        // Tabel session (CodeIgniter DatabaseHandler)
        // ------------------------------------------------------------------
        $this->forge->addField([
            'id'         => ['type' => 'varchar', 'constraint' => 128, 'null' => false],
            'ip_address' => ['type' => 'varchar', 'constraint' => 45, 'null' => false],
            'timestamp'  => ['type' => 'int', 'unsigned' => true, 'null' => false, 'default' => 0],
            'data'       => ['type' => 'blob', 'null' => false],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('timestamp');
        $this->forge->createTable('ci_sessions', true);

        // ------------------------------------------------------------------
        // Tabel MFA TOTP per user
        // ------------------------------------------------------------------
        $this->forge->addField([
            'id'                => ['type' => 'bigint', 'unsigned' => true, 'auto_increment' => true],
            'user_id'           => ['type' => 'bigint', 'unsigned' => true, 'null' => false],
            'totp_secret'       => ['type' => 'varchar', 'constraint' => 255, 'null' => false],
            'totp_enabled'      => ['type' => 'tinyint', 'unsigned' => true, 'null' => false, 'default' => 0],
            'totp_verified_at'  => ['type' => 'datetime', 'null' => true],
            'created_at'        => ['type' => 'datetime', 'null' => false],
            'updated_at'        => ['type' => 'datetime', 'null' => false],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('user_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('user_totp', true);

        // ------------------------------------------------------------------
        // Tabel kode pemulihan (backup codes) sekali pakai
        // ------------------------------------------------------------------
        $this->forge->addField([
            'id'          => ['type' => 'bigint', 'unsigned' => true, 'auto_increment' => true],
            'user_id'     => ['type' => 'bigint', 'unsigned' => true, 'null' => false],
            'code_hash'   => ['type' => 'varchar', 'constraint' => 255, 'null' => false],
            'used_at'     => ['type' => 'datetime', 'null' => true],
            'created_at'  => ['type' => 'datetime', 'null' => false],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('user_backup_codes', true);

        // ------------------------------------------------------------------
        // Tabel catatan percobaan login (audit + rate limit tambahan)
        // ------------------------------------------------------------------
        $this->forge->addField([
            'id'           => ['type' => 'bigint', 'unsigned' => true, 'auto_increment' => true],
            'user_id'      => ['type' => 'bigint', 'unsigned' => true, 'null' => true],
            'email'        => ['type' => 'varchar', 'constraint' => 150, 'null' => false],
            'ip_address'   => ['type' => 'varchar', 'constraint' => 45, 'null' => false],
            'user_agent'   => ['type' => 'varchar', 'constraint' => 255, 'null' => true],
            'success'      => ['type' => 'tinyint', 'unsigned' => true, 'null' => false, 'default' => 0],
            'reason'       => ['type' => 'varchar', 'constraint' => 50, 'null' => true],
            'mfa_used'     => ['type' => 'tinyint', 'unsigned' => true, 'null' => false, 'default' => 0],
            'captcha_used' => ['type' => 'tinyint', 'unsigned' => true, 'null' => false, 'default' => 0],
            'created_at'   => ['type' => 'datetime', 'null' => false],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['ip_address', 'created_at']);
        $this->forge->addKey(['email', 'created_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'SET NULL');
        $this->forge->createTable('login_attempts', true);

        // ------------------------------------------------------------------
        // Tabel tantangan CAPTCHA sementara (verifikasi sisi server)
        // ------------------------------------------------------------------
        $this->forge->addField([
            'id'          => ['type' => 'bigint', 'unsigned' => true, 'auto_increment' => true],
            'token'       => ['type' => 'varchar', 'constraint' => 64, 'null' => false],
            'ip_address'  => ['type' => 'varchar', 'constraint' => 45, 'null' => false],
            'verified'    => ['type' => 'tinyint', 'unsigned' => true, 'null' => false, 'default' => 0],
            'expires_at'  => ['type' => 'datetime', 'null' => false],
            'created_at'  => ['type' => 'datetime', 'null' => false],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('token');
        $this->forge->addKey('expires_at');
        $this->forge->createTable('captcha_challenges', true);
    }

    public function down()
    {
        $this->forge->dropTable('captcha_challenges', true);
        $this->forge->dropTable('login_attempts', true);
        $this->forge->dropTable('user_backup_codes', true);
        $this->forge->dropTable('user_totp', true);
        $this->forge->dropTable('ci_sessions', true);
    }
}
