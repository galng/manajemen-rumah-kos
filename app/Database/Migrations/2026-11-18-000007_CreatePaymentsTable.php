<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePaymentsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'payment_number' => ['type' => 'VARCHAR', 'constraint' => 40],
            'invoice_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'tenant_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'amount'         => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'method'         => ['type' => 'ENUM', 'constraint' => ['tunai', 'transfer', 'ewallet', 'lainnya'], 'default' => 'transfer'],
            'paid_at'        => ['type' => 'DATETIME'],
            'proof_file'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'         => ['type' => 'ENUM', 'constraint' => ['menunggu', 'terverifikasi', 'ditolak'], 'default' => 'menunggu'],
            'verified_by'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'verified_at'    => ['type' => 'DATETIME', 'null' => true],
            'notes'          => ['type' => 'TEXT', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('payment_number');
        $this->forge->addKey('invoice_id');
        $this->forge->addKey('tenant_id');
        $this->forge->addKey(['invoice_id', 'status']);
        $this->forge->createTable('payments', true);

        // deposits
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'contract_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'amount'           => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'status'           => ['type' => 'ENUM', 'constraint' => ['belum_dibayar', 'ditahan', 'dikembalikan_sebagian', 'dikembalikan', 'disita'], 'default' => 'belum_dibayar'],
            'received_at'      => ['type' => 'DATE', 'null' => true],
            'deduction_amount' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'deduction_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'refund_amount'    => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'refunded_at'      => ['type' => 'DATE', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('contract_id');
        $this->forge->createTable('deposits', true);

        $this->db->query('ALTER TABLE `payments`
            ADD CONSTRAINT `fk_payments_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_payments_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_payments_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT');
        $this->db->query('ALTER TABLE `deposits`
            ADD CONSTRAINT `fk_deposits_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE RESTRICT');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `deposits` DROP FOREIGN KEY `fk_deposits_contract`');
        $this->db->query('ALTER TABLE `payments` DROP FOREIGN KEY `fk_payments_verifier`, DROP FOREIGN KEY `fk_payments_tenant`, DROP FOREIGN KEY `fk_payments_invoice`');
        $this->forge->dropTable('deposits', true);
        $this->forge->dropTable('payments', true);
    }
}
