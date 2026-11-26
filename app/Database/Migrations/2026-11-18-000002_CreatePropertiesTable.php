<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePropertiesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 20],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'address'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'city'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'province'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'phone'          => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'total_floors'   => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 1],
            'invoice_due_day'=> ['type' => 'TINYINT', 'unsigned' => true, 'default' => 5],
            'late_fee_type'  => ['type' => 'ENUM', 'constraint' => ['none', 'flat', 'percent'], 'default' => 'none'],
            'late_fee_value' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'bank_info'      => ['type' => 'TEXT', 'null' => true],
            'rules'          => ['type' => 'TEXT', 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('properties', true);

        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'property_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'user_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['property_id', 'user_id']);
        $this->forge->addKey('property_id');
        $this->forge->addKey('user_id');
        $this->forge->createTable('property_managers', true);

        $this->db->query('ALTER TABLE `property_managers`
            ADD CONSTRAINT `fk_property_managers_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_property_managers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `property_managers` DROP FOREIGN KEY `fk_property_managers_user`, DROP FOREIGN KEY `fk_property_managers_property`');
        $this->forge->dropTable('property_managers', true);
        $this->forge->dropTable('properties', true);
    }
}
