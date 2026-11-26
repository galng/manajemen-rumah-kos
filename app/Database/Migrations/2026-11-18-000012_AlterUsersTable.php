<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlterUsersTable extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE `users`
            ADD COLUMN `reset_token` VARCHAR(64) NULL AFTER `last_login_at`,
            ADD COLUMN `reset_expires` DATETIME NULL AFTER `reset_token`,
            ADD COLUMN `must_change_password` TINYINT(1) NOT NULL DEFAULT 0 AFTER `reset_expires`');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `users`
            DROP COLUMN `reset_token`,
            DROP COLUMN `reset_expires`,
            DROP COLUMN `must_change_password`');
    }
}
