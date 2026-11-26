<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class FacilitySeeder extends Seeder
{
    private array $facilities = [
        ['AC', 'kamar', 'snow'],
        ['Kipas angin', 'kamar', 'wind'],
        ['Kamar mandi dalam', 'kamar', 'home'],
        ['Kamar mandi luar', 'kamar', 'home'],
        ['Kasur', 'kamar', 'bed'],
        ['Lemari', 'kamar', 'archive'],
        ['Meja belajar', 'kamar', 'table'],
        ['WiFi', 'kamar', 'wifi'],
        ['Water heater', 'kamar', 'fire'],
        ['Dapur bersama', 'umum', 'cake'],
        ['Parkir motor', 'umum', 'truck'],
        ['Parkir mobil', 'umum', 'car'],
        ['CCTV', 'umum', 'eye'],
        ['Laundry', 'umum', 'refresh'],
    ];

    public function run()
    {
        $now = date('Y-m-d H:i:s');

        foreach ($this->facilities as $f) {
            $exists = $this->db->table('facilities')->where('name', $f[0])->get()->getRow();
            if ($exists) {
                continue;
            }
            $this->db->table('facilities')->insert([
                'name'       => $f[0],
                'category'   => $f[1],
                'icon'       => $f[2],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
