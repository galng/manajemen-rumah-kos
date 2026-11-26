<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SettingsSeeder extends Seeder
{
    private array $settings = [
        'invoice_due_day'        => '5',
        'late_fee_enabled'       => '0',
        'late_fee_type'          => 'none',
        'late_fee_value'         => '0',
        'doc_format_invoice'     => 'INV/{YYYY}/{MM}/{SEQ}',
        'doc_format_contract'    => 'KTR/{YYYY}/{MM}/{SEQ}',
        'doc_format_ticket'      => 'TKT-{SEQ}',
        'app_name'               => 'KosKu',
        'email_notifications'    => '0',
    ];

    public function run()
    {
        $now = date('Y-m-d H:i:s');

        foreach ($this->settings as $key => $value) {
            $exists = $this->db->table('settings')->where('property_id', null)->where('key', $key)->get()->getRow();
            if ($exists) {
                continue;
            }
            $this->db->table('settings')->insert([
                'property_id' => null,
                'key'         => $key,
                'value'       => $value,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
    }
}
