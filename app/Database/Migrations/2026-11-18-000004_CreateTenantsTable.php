<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTenantsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'property_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'full_name'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'nik'              => ['type' => 'VARCHAR', 'constraint' => 20],
            'gender'           => ['type' => 'ENUM', 'constraint' => ['laki-laki', 'perempuan'], 'default' => 'laki-laki'],
            'birth_date'       => ['type' => 'DATE', 'null' => true],
            'phone'            => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'email'            => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'occupation'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'institution'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'origin_address'   => ['type' => 'TEXT', 'null' => true],
            'emergency_name'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'emergency_phone'  => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'emergency_relation' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'id_card_photo'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'           => ['type' => 'ENUM', 'constraint' => ['calon', 'aktif', 'nonaktif'], 'default' => 'calon'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['property_id', 'nik']);
        $this->forge->addKey('property_id');
        $this->forge->addKey('user_id');
        $this->forge->addKey('status');
        $this->forge->createTable('tenants', true);

        $this->db->query('ALTER TABLE `tenants`
            ADD CONSTRAINT `fk_tenants_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE RESTRICT,
            ADD CONSTRAINT `fk_tenants_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `tenants` DROP FOREIGN KEY `fk_tenants_user`, DROP FOREIGN KEY `fk_tenants_property`');
        $this->forge->dropTable('tenants', true);
    }
}
