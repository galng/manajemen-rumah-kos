<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInventoryTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'property_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'room_id'        => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'category'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'quantity'       => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'unit'           => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pcs'],
            'condition'      => ['type' => 'ENUM', 'constraint' => ['baik', 'rusak_ringan', 'rusak_berat'], 'default' => 'baik'],
            'purchase_date'  => ['type' => 'DATE', 'null' => true],
            'purchase_price' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true],
            'min_stock'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['property_id', 'code']);
        $this->forge->addKey('property_id');
        $this->forge->addKey('room_id');
        $this->forge->createTable('inventory_items', true);

        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'item_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'type'         => ['type' => 'ENUM', 'constraint' => ['masuk', 'keluar', 'pindah', 'rusak', 'hapus'], 'default' => 'masuk'],
            'qty'          => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'from_room_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'to_room_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'notes'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'user_id'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('item_id');
        $this->forge->createTable('inventory_movements', true);

        $this->db->query('ALTER TABLE `inventory_items`
            ADD CONSTRAINT `fk_inventory_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_inventory_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT');
        $this->db->query('ALTER TABLE `inventory_movements`
            ADD CONSTRAINT `fk_movements_item` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_movements_from_room` FOREIGN KEY (`from_room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_movements_to_room` FOREIGN KEY (`to_room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_movements_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `inventory_movements` DROP FOREIGN KEY `fk_movements_user`, DROP FOREIGN KEY `fk_movements_to_room`, DROP FOREIGN KEY `fk_movements_from_room`, DROP FOREIGN KEY `fk_movements_item`');
        $this->db->query('ALTER TABLE `inventory_items` DROP FOREIGN KEY `fk_inventory_room`, DROP FOREIGN KEY `fk_inventory_property`');
        $this->forge->dropTable('inventory_movements', true);
        $this->forge->dropTable('inventory_items', true);
    }
}
