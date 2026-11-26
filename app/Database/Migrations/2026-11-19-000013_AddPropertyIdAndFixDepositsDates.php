<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tambah kolom property_id ke tabel operasional yang belum memilikinya,
 * sehingga PropertyScopeFilter dan model dapat difilter langsung tanpa JOIN.
 *
 * Selain itu, ubah deposits.received_at dan refunded_at dari DATE ke DATETIME
 * agar audit trail mencatat jam (bukan hanya tanggal).
 */
class AddPropertyIdAndFixDepositsDates extends Migration
{
    public function up()
    {
        // payments
        $this->forge->addColumn('payments', [
            'property_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'tenant_id'],
        ]);
        $this->db->query('ALTER TABLE `payments`
            ADD CONSTRAINT `fk_payments_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT');
        $this->forge->addKey('property_id');

        // deposits
        $this->forge->addColumn('deposits', [
            'property_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'contract_id'],
        ]);
        $this->db->query('ALTER TABLE `deposits`
            ADD CONSTRAINT `fk_deposits_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT');
        $this->forge->addKey('property_id');

        // Ubah tipe received_at dan refunded_at dari DATE ke DATETIME
        $this->forge->modifyColumn('deposits', [
            'received_at' => ['type' => 'DATETIME', 'null' => true],
            'refunded_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        // invoice_items
        $this->forge->addColumn('invoice_items', [
            'property_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'invoice_id'],
        ]);
        $this->db->query('ALTER TABLE `invoice_items`
            ADD CONSTRAINT `fk_invoice_items_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT');
        $this->forge->addKey('property_id');

        // contract_services
        $this->forge->addColumn('contract_services', [
            'property_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'contract_id'],
        ]);
        $this->db->query('ALTER TABLE `contract_services`
            ADD CONSTRAINT `fk_contract_services_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT');
        $this->forge->addKey('property_id');

        // meter_readings
        $this->forge->addColumn('meter_readings', [
            'property_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'room_id'],
        ]);
        $this->db->query('ALTER TABLE `meter_readings`
            ADD CONSTRAINT `fk_meter_readings_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT');
        $this->forge->addKey('property_id');

        // complaint_updates
        $this->forge->addColumn('complaint_updates', [
            'property_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'complaint_id'],
        ]);
        $this->db->query('ALTER TABLE `complaint_updates`
            ADD CONSTRAINT `fk_complaint_updates_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT');
        $this->forge->addKey('property_id');

        // inventory_movements
        $this->forge->addColumn('inventory_movements', [
            'property_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'item_id'],
        ]);
        $this->db->query('ALTER TABLE `inventory_movements`
            ADD CONSTRAINT `fk_inventory_movements_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT');
        $this->forge->addKey('property_id');

        // notifications
        $this->forge->addColumn('notifications', [
            'property_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'user_id'],
        ]);
        $this->db->query('ALTER TABLE `notifications`
            ADD CONSTRAINT `fk_notifications_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT');
        $this->forge->addKey('property_id');
    }

    public function down()
    {
        // Drop foreign keys (nama constraint harus cocok dengan yang di-up)
        $this->db->query('ALTER TABLE `payments` DROP FOREIGN KEY `fk_payments_property`');
        $this->db->query('ALTER TABLE `deposits` DROP FOREIGN KEY `fk_deposits_property`');
        $this->db->query('ALTER TABLE `invoice_items` DROP FOREIGN KEY `fk_invoice_items_property`');
        $this->db->query('ALTER TABLE `contract_services` DROP FOREIGN KEY `fk_contract_services_property`');
        $this->db->query('ALTER TABLE `meter_readings` DROP FOREIGN KEY `fk_meter_readings_property`');
        $this->db->query('ALTER TABLE `complaint_updates` DROP FOREIGN KEY `fk_complaint_updates_property`');
        $this->db->query('ALTER TABLE `inventory_movements` DROP FOREIGN KEY `fk_inventory_movements_property`');
        $this->db->query('ALTER TABLE `notifications` DROP FOREIGN KEY `fk_notifications_property`');

        // Kembalikan tipe received_at / refunded_at ke DATE
        $this->forge->modifyColumn('deposits', [
            'received_at' => ['type' => 'DATE', 'null' => true],
            'refunded_at' => ['type' => 'DATE', 'null' => true],
        ]);

        // Drop kolom property_id
        $this->forge->dropColumn('payments', ['property_id']);
        $this->forge->dropColumn('deposits', ['property_id']);
        $this->forge->dropColumn('invoice_items', ['property_id']);
        $this->forge->dropColumn('contract_services', ['property_id']);
        $this->forge->dropColumn('meter_readings', ['property_id']);
        $this->forge->dropColumn('complaint_updates', ['property_id']);
        $this->forge->dropColumn('inventory_movements', ['property_id']);
        $this->forge->dropColumn('notifications', ['property_id']);
    }
}
