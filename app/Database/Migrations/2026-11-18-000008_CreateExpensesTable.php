<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateExpensesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('name');
        $this->forge->createTable('expense_categories', true);

        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'property_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'category_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'expense_date' => ['type' => 'DATE'],
            'description'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'vendor'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'amount'       => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'receipt_file' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'recorded_by'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('property_id');
        $this->forge->addKey('category_id');
        $this->forge->addKey('expense_date');
        $this->forge->createTable('expenses', true);

        $this->db->query('ALTER TABLE `expenses`
            ADD CONSTRAINT `fk_expenses_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_expenses_category` FOREIGN KEY (`category_id`) REFERENCES `expense_categories` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_expenses_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `expenses` DROP FOREIGN KEY `fk_expenses_recorder`, DROP FOREIGN KEY `fk_expenses_category`, DROP FOREIGN KEY `fk_expenses_property`');
        $this->forge->dropTable('expenses', true);
        $this->forge->dropTable('expense_categories', true);
    }
}
