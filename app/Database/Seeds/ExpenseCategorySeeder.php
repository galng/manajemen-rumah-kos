<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    private array $categories = [
        'Listrik',
        'Air',
        'Internet',
        'Gaji dan upah',
        'Kebersihan',
        'Perbaikan dan perawatan',
        'Perlengkapan',
        'Pajak dan retribusi',
        'Lain-lain',
    ];

    public function run()
    {
        $now = date('Y-m-d H:i:s');

        foreach ($this->categories as $name) {
            $exists = $this->db->table('expense_categories')->where('name', $name)->get()->getRow();
            if ($exists) {
                continue;
            }
            $this->db->table('expense_categories')->insert([
                'name'       => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
