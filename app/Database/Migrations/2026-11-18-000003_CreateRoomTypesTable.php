<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRoomTypesTable extends Migration
{
    public function up()
    {
        // room_types
        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'property_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 100],
            'price_monthly'   => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'price_yearly'    => ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true],
            'size_m2'         => ['type' => 'DECIMAL', 'constraint' => '5,1', 'null' => true],
            'capacity'        => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 1],
            'deposit_default' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'description'     => ['type' => 'TEXT', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('property_id');
        $this->forge->createTable('room_types', true);

        // facilities
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'category'   => ['type' => 'ENUM', 'constraint' => ['kamar', 'umum'], 'default' => 'kamar'],
            'icon'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('facilities', true);

        // room_type_facilities
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'room_type_id'=> ['type' => 'BIGINT', 'unsigned' => true],
            'facility_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['room_type_id', 'facility_id']);
        $this->forge->createTable('room_type_facilities', true);

        // rooms
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'property_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'room_type_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'room_number'    => ['type' => 'VARCHAR', 'constraint' => 20],
            'floor'          => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 1],
            'price_override' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true],
            'status'         => ['type' => 'ENUM', 'constraint' => ['tersedia', 'terisi', 'perawatan', 'nonaktif'], 'default' => 'tersedia'],
            'photo'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'notes'          => ['type' => 'TEXT', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['property_id', 'room_number']);
        $this->forge->addKey(['property_id', 'status']);
        $this->forge->addKey('room_type_id');
        $this->forge->createTable('rooms', true);

        $this->db->query('ALTER TABLE `room_types`
            ADD CONSTRAINT `fk_room_types_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT');
        $this->db->query('ALTER TABLE `room_type_facilities`
            ADD CONSTRAINT `fk_rtf_room_type` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_rtf_facility` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE RESTRICT');
        $this->db->query('ALTER TABLE `rooms`
            ADD CONSTRAINT `fk_rooms_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_rooms_room_type` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`) ON DELETE RESTRICT');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `rooms` DROP FOREIGN KEY `fk_rooms_room_type`, DROP FOREIGN KEY `fk_rooms_property`');
        $this->db->query('ALTER TABLE `room_type_facilities` DROP FOREIGN KEY `fk_rtf_facility`, DROP FOREIGN KEY `fk_rtf_room_type`');
        $this->db->query('ALTER TABLE `room_types` DROP FOREIGN KEY `fk_room_types_property`');
        $this->forge->dropTable('rooms', true);
        $this->forge->dropTable('room_type_facilities', true);
        $this->forge->dropTable('facilities', true);
        $this->forge->dropTable('room_types', true);
    }
}
