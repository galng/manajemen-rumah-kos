<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Settings extends BaseController
{
    public function index()
    {
        $rows = $this->db->table('settings')->where('property_id', null)->get()->getResultArray();

        $settings = [];
        foreach ($rows as $r) {
            $settings[$r['key']] = $r['value'];
        }

        return view('admin/settings', [
            'title'    => 'Pengaturan Sistem',
            'settings' => $settings,
        ]);
    }

    public function save()
    {
        $post = $this->request->getPost();
        $now  = date('Y-m-d H:i:s');

        $allowed = [
            'app_name', 'invoice_due_day', 'late_fee_enabled', 'late_fee_type',
            'late_fee_value', 'doc_format_invoice', 'doc_format_contract',
            'doc_format_ticket', 'email_notifications',
        ];

        $old = [];
        foreach ($allowed as $key) {
            if (! array_key_exists($key, $post)) {
                continue;
            }

            $value = (string) $post[$key];

            if ($key === 'invoice_due_day') {
                $value = (string) min(28, max(1, (int) $value));
            }
            if (in_array($key, ['late_fee_enabled', 'email_notifications'], true)) {
                $value = ! empty($post[$key]) ? '1' : '0';
            }
            if ($key === 'late_fee_value') {
                $value = (string) max(0, (float) $value);
            }
            if ($key === 'late_fee_type' && ! in_array($value, ['none', 'flat', 'percent'], true)) {
                $value = 'none';
            }

            $existing = $this->db->table('settings')->where('property_id', null)->where('key', $key)->get()->getRow();
            $old[$key] = $existing->value ?? null;

            if ($existing) {
                $this->db->table('settings')->where('id', (int) $existing->id)->update([
                    'value'      => $value,
                    'updated_at' => $now,
                ]);
            } else {
                $this->db->table('settings')->insert([
                    'property_id' => null,
                    'key'         => $key,
                    'value'       => $value,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }

        $this->logActivity('pengaturan', 'pengaturan_diubah', null, $old, array_intersect_key($post, array_flip($allowed)));

        return $this->success('Pengaturan disimpan.');
    }
}
