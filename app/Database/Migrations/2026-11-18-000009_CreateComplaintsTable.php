<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateComplaintsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'ticket_number' => ['type' => 'VARCHAR', 'constraint' => 30],
            'property_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'room_id'       => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'tenant_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'category'      => ['type' => 'ENUM', 'constraint' => ['fasilitas', 'kebersihan', 'keamanan', 'kebisingan', 'lainnya'], 'default' => 'lainnya'],
            'title'         => ['type' => 'VARCHAR', 'constraint' => 200],
            'description'   => ['type' => 'TEXT'],
            'photo'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'priority'      => ['type' => 'ENUM', 'constraint' => ['rendah', 'sedang', 'tinggi', 'darurat'], 'default' => 'sedang'],
            'status'        => ['type' => 'ENUM', 'constraint' => ['baru', 'diproses', 'selesai', 'ditolak', 'ditutup'], 'default' => 'baru'],
            'assigned_to'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'rating'        => ['type' => 'TINYINT', 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ticket_number');
        $this->forge->addKey('property_id');
        $this->forge->addKey('room_id');
        $this->forge->addKey('tenant_id');
        $this->forge->addKey('status');
        $this->forge->createTable('complaints', true);

        // complaint_updates
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'complaint_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'user_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'message'      => ['type' => 'TEXT'],
            'status_after' => ['type' => 'ENUM', 'constraint' => ['baru', 'diproses', 'selesai', 'ditolak', 'ditutup'], 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('complaint_id');
        $this->forge->createTable('complaint_updates', true);

        // maintenance_records
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'property_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'room_id'        => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'complaint_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'type'           => ['type' => 'ENUM', 'constraint' => ['korektif', 'preventif'], 'default' => 'korektif'],
            'title'          => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'scheduled_date' => ['type' => 'DATE'],
            'completed_date' => ['type' => 'DATE', 'null' => true],
            'technician'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'cost'           => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'expense_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'status'         => ['type' => 'ENUM', 'constraint' => ['terjadwal', 'dikerjakan', 'selesai', 'dibatalkan'], 'default' => 'terjadwal'],
            'notes'          => ['type' => 'TEXT', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('property_id');
        $this->forge->addKey('room_id');
        $this->forge->addKey('complaint_id');
        $this->forge->addKey('scheduled_date');
        $this->forge->createTable('maintenance_records', true);

        $this->db->query('ALTER TABLE `complaints`
            ADD CONSTRAINT `fk_complaints_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_complaints_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_complaints_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_complaints_assignee` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE RESTRICT');
        $this->db->query('ALTER TABLE `complaint_updates`
            ADD CONSTRAINT `fk_complaint_updates_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_complaint_updates_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT');
        $this->db->query('ALTER TABLE `maintenance_records`
            ADD CONSTRAINT `fk_maintenance_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_maintenance_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_maintenance_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE RESTRICT');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `maintenance_records` DROP FOREIGN KEY `fk_maintenance_complaint`, DROP FOREIGN KEY `fk_maintenance_room`, DROP FOREIGN KEY `fk_maintenance_property`');
        $this->db->query('ALTER TABLE `complaint_updates` DROP FOREIGN KEY `fk_complaint_updates_user`, DROP FOREIGN KEY `fk_complaint_updates_complaint`');
        $this->db->query('ALTER TABLE `complaints` DROP FOREIGN KEY `fk_complaints_assignee`, DROP FOREIGN KEY `fk_complaints_tenant`, DROP FOREIGN KEY `fk_complaints_room`, DROP FOREIGN KEY `fk_complaints_property`');
        $this->forge->dropTable('maintenance_records', true);
        $this->forge->dropTable('complaint_updates', true);
        $this->forge->dropTable('complaints', true);
    }
}
