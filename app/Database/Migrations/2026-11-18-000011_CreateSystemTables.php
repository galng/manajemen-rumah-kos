<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSystemTables extends Migration
{
    public function up()
    {
        // notifications
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'title'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'message'    => ['type' => 'TEXT'],
            'link'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_read'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'read_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'is_read']);
        $this->forge->createTable('notifications', true);

        // activity_logs
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'property_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'module'      => ['type' => 'VARCHAR', 'constraint' => 50],
            'action'      => ['type' => 'VARCHAR', 'constraint' => 50],
            'record_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'old_values'  => ['type' => 'JSON', 'null' => true],
            'new_values'  => ['type' => 'JSON', 'null' => true],
            'ip_address'  => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey('property_id');
        $this->forge->addKey(['module', 'action']);
        $this->forge->createTable('activity_logs', true);

        // settings (property_id NULL = global)
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'property_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'key'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'value'       => ['type' => 'TEXT', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['property_id', 'key']);
        $this->forge->addKey('key');
        $this->forge->createTable('settings', true);

        $this->db->query('ALTER TABLE `notifications`
            ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT');
        $this->db->query('ALTER TABLE `activity_logs`
            ADD CONSTRAINT `fk_activity_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_activity_logs_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `activity_logs` DROP FOREIGN KEY `fk_activity_logs_property`, DROP FOREIGN KEY `fk_activity_logs_user`');
        $this->db->query('ALTER TABLE `notifications` DROP FOREIGN KEY `fk_notifications_user`');
        $this->forge->dropTable('settings', true);
        $this->forge->dropTable('activity_logs', true);
        $this->forge->dropTable('notifications', true);
    }
}
