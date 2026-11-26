<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInvoicesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'invoice_number' => ['type' => 'VARCHAR', 'constraint' => 40],
            'property_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'contract_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'tenant_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'period_month'   => ['type' => 'TINYINT', 'unsigned' => true],
            'period_year'    => ['type' => 'SMALLINT', 'unsigned' => true],
            'issue_date'     => ['type' => 'DATE'],
            'due_date'       => ['type' => 'DATE'],
            'subtotal'       => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'discount'       => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'late_fee'       => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'total'          => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'paid_amount'    => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'status'         => ['type' => 'ENUM', 'constraint' => ['draft', 'terbit', 'sebagian', 'lunas', 'jatuh_tempo', 'batal'], 'default' => 'draft'],
            'source'         => ['type' => 'ENUM', 'constraint' => ['otomatis', 'manual'], 'default' => 'manual'],
            // Diisi hanya untuk tagihan otomatis ("{contract_id}:{month}:{year}"),
            // NULL untuk manual — kunci unik di sini mencegah tagihan otomatis ganda.
            'dedupe_key'     => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('invoice_number');
        $this->forge->addUniqueKey('dedupe_key');
        $this->forge->addKey('property_id');
        $this->forge->addKey('tenant_id');
        $this->forge->addKey(['status', 'due_date']);
        $this->forge->createTable('invoices', true);

        // invoice_items
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'invoice_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'item_type'   => ['type' => 'ENUM', 'constraint' => ['sewa', 'listrik', 'air', 'denda', 'lainnya'], 'default' => 'lainnya'],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255],
            'qty'         => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '1.00'],
            'unit_price'  => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'amount'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('invoice_id');
        $this->forge->createTable('invoice_items', true);

        $this->db->query('ALTER TABLE `invoices`
            ADD CONSTRAINT `fk_invoices_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_invoices_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_invoices_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE RESTRICT');
        $this->db->query('ALTER TABLE `invoice_items`
            ADD CONSTRAINT `fk_invoice_items_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE RESTRICT');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `invoice_items` DROP FOREIGN KEY `fk_invoice_items_invoice`');
        $this->db->query('ALTER TABLE `invoices` DROP FOREIGN KEY `fk_invoices_tenant`, DROP FOREIGN KEY `fk_invoices_contract`, DROP FOREIGN KEY `fk_invoices_property`');
        $this->forge->dropTable('invoice_items', true);
        $this->forge->dropTable('invoices', true);
    }
}
