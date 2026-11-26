<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateContractsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'contract_number'     => ['type' => 'VARCHAR', 'constraint' => 40],
            'property_id'         => ['type' => 'BIGINT', 'unsigned' => true],
            'room_id'             => ['type' => 'BIGINT', 'unsigned' => true],
            'tenant_id'           => ['type' => 'BIGINT', 'unsigned' => true],
            'previous_contract_id'=> ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'type'                => ['type' => 'ENUM', 'constraint' => ['bulanan', 'tahunan'], 'default' => 'bulanan'],
            'start_date'          => ['type' => 'DATE'],
            'end_date'            => ['type' => 'DATE'],
            'rent_amount'         => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'billing_cycle'       => ['type' => 'ENUM', 'constraint' => ['bulanan', 'tahunan'], 'default' => 'bulanan'],
            'billing_day'         => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 5],
            'deposit_amount'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'auto_renew'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status'              => ['type' => 'ENUM', 'constraint' => ['draft', 'aktif', 'berakhir', 'dibatalkan'], 'default' => 'draft'],
            'terminated_at'       => ['type' => 'DATETIME', 'null' => true],
            'termination_reason'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'document_file'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('contract_number');
        $this->forge->addKey('property_id');
        $this->forge->addKey('room_id');
        $this->forge->addKey('tenant_id');
        $this->forge->addKey(['status', 'end_date']);
        $this->forge->createTable('contracts', true);

        // contract_services
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'contract_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'amount'       => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'is_recurring' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('contract_id');
        $this->forge->createTable('contract_services', true);

        // meter_readings
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'room_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'type'           => ['type' => 'ENUM', 'constraint' => ['listrik', 'air'], 'default' => 'listrik'],
            'period_month'   => ['type' => 'TINYINT', 'unsigned' => true],
            'period_year'    => ['type' => 'SMALLINT', 'unsigned' => true],
            'previous_value' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'current_value'  => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'rate'           => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'amount'         => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'invoice_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['room_id', 'type', 'period_month', 'period_year']);
        $this->forge->addKey('invoice_id');
        $this->forge->createTable('meter_readings', true);

        $this->db->query('ALTER TABLE `contracts`
            ADD CONSTRAINT `fk_contracts_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_contracts_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_contracts_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE RESTRICT');
        $this->db->query('ALTER TABLE `contract_services`
            ADD CONSTRAINT `fk_contract_services_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE RESTRICT');
        $this->db->query('ALTER TABLE `meter_readings`
            ADD CONSTRAINT `fk_meter_readings_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `meter_readings` DROP FOREIGN KEY `fk_meter_readings_room`');
        $this->db->query('ALTER TABLE `contract_services` DROP FOREIGN KEY `fk_contract_services_contract`');
        $this->db->query('ALTER TABLE `contracts` DROP FOREIGN KEY `fk_contracts_tenant`, DROP FOREIGN KEY `fk_contracts_room`, DROP FOREIGN KEY `fk_contracts_property`');
        $this->forge->dropTable('meter_readings', true);
        $this->forge->dropTable('contract_services', true);
        $this->forge->dropTable('contracts', true);
    }
}
