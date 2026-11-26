<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data contoh untuk pengembangan & pengujian.
 * Aman dijalankan berulang: bila sudah ada properti, seeder batal.
 */
class DemoSeeder extends Seeder
{
    private string $now;

    public function run()
    {
        $this->now = date('Y-m-d H:i:s');

        if ($this->db->table('properties')->countAllResults() > 0) {
            echo "DemoSeeder: sudah ada data, dilewati.\n";

            return;
        }

        $adminId = (int) $this->db->table('users')->where('role', 'admin')->get()->getRow()->id;

        // ---------------------------------------------------------------
        // Properti + pengelola
        // ---------------------------------------------------------------
        $p1 = $this->insert('properties', [
            'code' => 'KOS-A', 'name' => 'Kos Melati Asri',
            'address' => 'Jl. Melati Raya No. 21', 'city' => 'Bandung', 'province' => 'Jawa Barat',
            'phone' => '081234567890', 'total_floors' => 3, 'invoice_due_day' => 5,
            'late_fee_type' => 'percent', 'late_fee_value' => 5,
            'bank_info' => 'Bank BCA 1234567890 a.n. Kos Melati Asri',
            'rules' => "1. Dilarang membawa tamu menginap.\n2. Jam kunjung maksimal 22.00.\n3. Dilarang merokok di dalam kamar.",
        ]);

        $p2 = $this->insert('properties', [
            'code' => 'KOS-B', 'name' => 'Kos Anggrek Putih',
            'address' => 'Jl. Anggrek No. 8', 'city' => 'Cimahi', 'province' => 'Jawa Barat',
            'phone' => '081298765432', 'total_floors' => 2, 'invoice_due_day' => 10,
            'late_fee_type' => 'flat', 'late_fee_value' => 50000,
            'bank_info' => 'Bank Mandiri 9876543210 a.n. Kos Anggrek Putih',
        ]);

        $managerId = $this->insert('users', [
            'name' => 'Budi Santoso', 'email' => 'pengelola@kos.local', 'phone' => '08111111111',
            'password_hash' => password_hash('password', PASSWORD_ARGON2ID),
            'role' => 'pengelola', 'is_active' => 1,
        ]);

        foreach ([$p1, $p2] as $pid) {
            $this->insert('property_managers', ['property_id' => $pid, 'user_id' => $managerId]);
        }

        // ---------------------------------------------------------------
        // Tipe kamar + fasilitas
        // ---------------------------------------------------------------
        $types = [];
        foreach ([
            [$p1, 'Standard', 850000, 12, 1, 500000],
            [$p1, 'Deluxe', 1250000, 16, 2, 750000],
            [$p1, 'Premium', 1750000, 20, 2, 1000000],
            [$p2, 'Standard', 750000, 12, 1, 400000],
            [$p2, 'Deluxe', 1100000, 15, 2, 650000],
        ] as [$pid, $name, $price, $size, $cap, $dep]) {
            $types[$pid][] = $this->insert('room_types', [
                'property_id' => $pid, 'name' => $name, 'price_monthly' => $price,
                'price_yearly' => $price * 11, 'size_m2' => $size, 'capacity' => $cap,
                'deposit_default' => $dep, 'description' => 'Kamar tipe ' . $name,
            ]);
        }

        // Fasilitas melekat pada tipe kamar
        $wifi = $this->db->table('facilities')->where('name', 'WiFi')->get()->getRow();
        $ac   = $this->db->table('facilities')->where('name', 'AC')->get()->getRow();
        $kmr  = $this->db->table('facilities')->where('name', 'Kamar Mandi Dalam')->get()->getRow();
        foreach ($types as $pid => $list) {
            foreach ($list as $tid) {
                foreach ([$wifi, $ac, $kmr] as $f) {
                    if ($f) {
                        $this->insert('room_type_facilities', ['room_type_id' => $tid, 'facility_id' => (int) $f->id]);
                    }
                }
            }
        }

        // ---------------------------------------------------------------
        // Kamar
        // ---------------------------------------------------------------
        $rooms = [];
        foreach ($types as $pid => $list) {
            $floorSize = (int) $this->db->table('properties')->where('id', $pid)->get()->getRow()->total_floors;
            $n = 0;
            for ($floor = 1; $floor <= $floorSize; $floor++) {
                for ($i = 1; $i <= 8; $i++) {
                    $n++;
                    $typeId = $list[($n - 1) % count($list)];
                    $status = $n % 5 === 0 ? 'perawatan' : ($n % 3 === 0 ? 'tersedia' : 'terisi');
                    $rooms[] = [
                        'id' => $this->insert('rooms', [
                            'property_id' => $pid, 'room_type_id' => $typeId,
                            'room_number' => sprintf('%d%02d', $floor, $i), 'floor' => $floor,
                            'status' => $status, 'notes' => $n % 7 === 0 ? 'Kamar pojok, jendela menghadap timur.' : null,
                        ]),
                        'property_id' => $pid, 'status' => $status,
                    ];
                }
            }
        }

        // ---------------------------------------------------------------
        // Penghuni + akun portal
        // ---------------------------------------------------------------
        $names = [
            ['Ahmad Fauzi', 'laki-laki', '1234567890123456', '081311111111', 'Mahasiswa', 'UI'],
            ['Siti Rahma', 'perempuan', '2345678901234567', '081322222222', 'Karyawan', 'PT Maju'],
            ['Rudi Hartono', 'laki-laki', '3456789012345678', '081333333333', 'Mahasiswa', 'ITB'],
            ['Dewi Lestari', 'perempuan', '4567890123456789', '081344444444', 'Freelancer', '-'],
            ['Joko Susilo', 'laki-laki', '5678901234567890', '081355555555', 'Karyawan', 'Bank BRI'],
            ['Rina Marlina', 'perempuan', '6789012345678901', '081366666666', 'Mahasiswa', 'UNPAD'],
            ['Andi Wijaya', 'laki-laki', '7890123456789012', '081377777777', 'Karyawan', 'Telkom'],
            ['Maya Putri', 'perempuan', '8901234567890123', '081388888888', 'Mahasiswa', 'UI'],
        ];

        $tenants = [];
        foreach ($names as $i => [$name, $gender, $nik, $phone, $job, $inst]) {
            $pid = $i < 5 ? $p1 : $p2;
            $email = 'penghuni' . ($i + 1) . '@kos.local';
            $userId = $this->insert('users', [
                'name' => $name, 'email' => $email, 'phone' => $phone,
                'password_hash' => password_hash('password', PASSWORD_ARGON2ID),
                'role' => 'penghuni', 'is_active' => 1,
            ]);

            $tenants[] = [
                'id' => $this->insert('tenants', [
                    'user_id' => $userId, 'property_id' => $pid, 'full_name' => $name, 'nik' => $nik,
                    'gender' => $gender, 'birth_date' => date('Y-m-d', strtotime('-' . (20 + $i) . ' years')),
                    'phone' => $phone, 'email' => $email, 'occupation' => $job, 'institution' => $inst,
                    'origin_address' => 'Jl. Contoh No. ' . ($i + 1) . ', Kota Asal',
                    'emergency_name' => 'Orang Tua ' . $name, 'emergency_phone' => '08190000000' . $i,
                    'emergency_relation' => 'Orang tua',
                    'status' => 'aktif',
                ]),
                'property_id' => $pid, 'user_id' => $userId, 'name' => $name,
            ];
        }

        // ---------------------------------------------------------------
        // Kontrak aktif (sebagian kamar terisi) + deposit
        // ---------------------------------------------------------------
        $occupied = array_values(array_filter($rooms, static fn ($r) => $r['status'] === 'terisi'));
        $contracts = [];
        $start = date('Y-m-01', strtotime('-6 months'));
        $end   = date('Y-m-t', strtotime('+6 months'));

        foreach ($tenants as $i => $t) {
            if (! isset($occupied[$i])) {
                continue;
            }
            $room = $occupied[$i];
            $typeId = (int) $this->db->table('rooms')->where('id', $room['id'])->get()->getRow()->room_type_id;
            $type = $this->db->table('room_types')->where('id', $typeId)->get()->getRow();

            $cid = $this->insert('contracts', [
                'contract_number' => sprintf('KTR/%s/%s/%04d', date('Y'), date('m'), $i + 1),
                'property_id' => $room['property_id'], 'room_id' => $room['id'], 'tenant_id' => $t['id'],
                'type' => $i % 3 === 0 ? 'tahunan' : 'bulanan',
                'start_date' => $start, 'end_date' => $end,
                'rent_amount' => $type->price_monthly, 'billing_cycle' => 'bulanan',
                'billing_day' => 5, 'deposit_amount' => $type->deposit_default,
                'status' => 'aktif',
            ]);
            $contracts[] = ['id' => $cid, 'property_id' => $room['property_id'], 'tenant_id' => $t['id'], 'rent' => (float) $type->price_monthly];

            $this->insert('deposits', [
                'contract_id' => $cid, 'amount' => $type->deposit_default,
                'status' => $i % 4 === 0 ? 'belum_dibayar' : 'ditahan',
                'received_at' => $i % 4 === 0 ? null : date('Y-m-d', strtotime($start . ' +3 days')),
            ]);

            $this->insert('contract_services', [
                'contract_id' => $cid, 'name' => 'Kebersihan & sampah', 'amount' => 50000, 'is_recurring' => 1,
            ]);
        }

        // ---------------------------------------------------------------
        // Tagihan 3 bulan terakhir + pembayaran
        // ---------------------------------------------------------------
        $invoiceSeq = 0;
        foreach ($contracts as $c) {
            for ($back = 3; $back >= 0; $back--) {
                $m = (int) date('n', strtotime("-{$back} months"));
                $y = (int) date('Y', strtotime("-{$back} months"));
                $issue = sprintf('%04d-%02d-01', $y, $m);
                $due   = sprintf('%04d-%02d-%02d', $y, $m, 5);

                $invoiceSeq++;
                $total = $c['rent'] + 50000;
                $paid  = $back === 0 ? 0 : $total;
                $status = $back === 0 ? 'terbit' : 'lunas';
                if ($back === 0) {
                    $duePast = strtotime($due) < time();
                    if ($duePast) {
                        $status = 'jatuh_tempo';
                    }
                }

                $invId = $this->insert('invoices', [
                    'invoice_number' => sprintf('INV/%s/%s/%04d', $y, sprintf('%02d', $m), $invoiceSeq),
                    'property_id' => $c['property_id'], 'contract_id' => $c['id'], 'tenant_id' => $c['tenant_id'],
                    'period_month' => $m, 'period_year' => $y, 'issue_date' => $issue, 'due_date' => $due,
                    'subtotal' => $c['rent'], 'discount' => 0, 'late_fee' => 0,
                    'total' => $total, 'paid_amount' => $paid, 'status' => $status,
                    'source' => 'otomatis',
                    'dedupe_key' => $c['id'] . '-' . $m . '-' . $y,
                ]);

                $this->insert('invoice_items', [
                    'invoice_id' => $invId, 'item_type' => 'sewa', 'description' => 'Sewa kamar',
                    'qty' => 1, 'unit_price' => $c['rent'], 'amount' => $c['rent'],
                ]);
                $this->insert('invoice_items', [
                    'invoice_id' => $invId, 'item_type' => 'lainnya', 'description' => 'Kebersihan & sampah',
                    'qty' => 1, 'unit_price' => 50000, 'amount' => 50000,
                ]);

                if ($paid > 0) {
                    $method = ['transfer', 'tunai', 'ewallet'][$invoiceSeq % 3];
                    $this->insert('payments', [
                        'payment_number' => sprintf('BYR/%s/%s/%04d', $y, sprintf('%02d', $m), $invoiceSeq),
                        'invoice_id' => $invId, 'tenant_id' => $c['tenant_id'], 'amount' => $paid,
                        'method' => $method, 'paid_at' => $due . ' 10:00:00',
                        'status' => 'terverifikasi', 'verified_by' => $adminId, 'verified_at' => $due . ' 10:05:00',
                    ]);
                } elseif ($back === 0 && $invoiceSeq % 5 === 0) {
                    // Sebagian pembayaran menunggu verifikasi
                    $this->insert('payments', [
                        'payment_number' => sprintf('BYR/%s/%s/%04d', $y, sprintf('%02d', $m), $invoiceSeq),
                        'invoice_id' => $invId, 'tenant_id' => $c['tenant_id'], 'amount' => round($total / 2, -3),
                        'method' => 'transfer', 'paid_at' => $this->now, 'status' => 'menunggu',
                        'notes' => 'Transfer setengah, sisanya menyusul.',
                    ]);
                }
            }
        }

        // ---------------------------------------------------------------
        // Pengeluaran
        // ---------------------------------------------------------------
        $cats = $this->db->table('expense_categories')->get()->getResultArray();
        $vendors = ['CV Bersih Jaya', 'PLN', 'PDAM', 'Toko Bangunan', 'Teknisi Pak Darto', 'Internet Indihome'];
        foreach (range(1, 18) as $i) {
            $cat = $cats[$i % count($cats)];
            $this->insert('expenses', [
                'property_id' => $i % 4 === 0 ? $p2 : $p1,
                'category_id' => $cat['id'],
                'expense_date' => date('Y-m-d', strtotime('-' . ($i * 4) . ' days')),
                'description' => $cat['name'] . ' periode ' . date('M Y', strtotime("-{$i} days")),
                'vendor' => $vendors[$i % count($vendors)],
                'amount' => (25 + ($i * 7) % 90) * 10000,
                'recorded_by' => $adminId,
            ]);
        }

        // ---------------------------------------------------------------
        // Meteran listrik & air
        // ---------------------------------------------------------------
        foreach (array_slice($occupied, 0, 6) as $i => $room) {
            $prev = 1000 + $i * 150;
            $cur  = $prev + 45 + $i * 5;
            $this->insert('meter_readings', [
                'room_id' => $room['id'], 'type' => 'listrik',
                'period_month' => (int) date('n'), 'period_year' => (int) date('Y'),
                'previous_value' => $prev, 'current_value' => $cur,
                'rate' => 1444.40, 'amount' => round(($cur - $prev) * 1444.40, -2),
            ]);
        }

        // ---------------------------------------------------------------
        // Keluhan + update + perawatan
        // ---------------------------------------------------------------
        $complaints = [
            ['AC bocor menetes', 'fasilitas', 'tinggi', 'diproses', 'Air menetes dari AC dan menggenangi lantai.'],
            ['Lampu koridor mati', 'fasilitas', 'sedang', 'baru', 'Lantai 2 lampu koridor tidak menyala sejak kemarin.'],
            ['Kamar mandi tersumbat', 'kebersihan', 'darurat', 'diproses', 'Air tidak turun, sudah dicoba dikuras tetap penuh.'],
            ['Tidak ada WiFi', 'lainnya', 'sedang', 'selesai', 'WiFi lama tidak bisa konek sejak pemadaman listrik.'],
            ['Suara berisik tetangga', 'kebisingan', 'rendah', 'baru', 'Malam hari ada suara karaoke dari kamar sebelah.'],
            ['Paket hilang', 'keamanan', 'tinggi', 'baru', 'Paket yang dikirim tidak ada di tempat penerimaan.'],
        ];
        foreach ($complaints as $i => [$title, $cat, $prio, $status, $desc]) {
            $t = $tenants[$i % count($tenants)];
            $room = $occupied[$i % count($occupied)] ?? null;
            $cid = $this->insert('complaints', [
                'ticket_number' => sprintf('TKT-%06d', $i + 1),
                'property_id' => $t['property_id'],
                'room_id' => $room['id'] ?? null, 'tenant_id' => $t['id'],
                'category' => $cat, 'title' => $title, 'description' => $desc,
                'priority' => $prio, 'status' => $status,
                'assigned_to' => $status !== 'baru' ? $managerId : null,
                'rating' => $status === 'selesai' ? 4 : null,
                'created_at' => date('Y-m-d H:i:s', strtotime('-' . ($i + 2) . ' days')),
                'updated_at' => date('Y-m-d H:i:s', strtotime('-' . $i . ' days')),
            ]);

            if ($status !== 'baru') {
                $this->insert('complaint_updates', [
                    'complaint_id' => $cid, 'user_id' => $managerId,
                    'message' => 'Laporan diterima, teknisi akan datang hari ini.',
                    'status_after' => 'diproses',
                    'created_at' => date('Y-m-d H:i:s', strtotime('-' . ($i + 1) . ' days')),
                ]);
            }
            if ($status === 'selesai') {
                $this->insert('complaint_updates', [
                    'complaint_id' => $cid, 'user_id' => $managerId,
                    'message' => 'Perbaikan selesai, silakan dicek kembali.',
                    'status_after' => 'selesai',
                ]);
            }

            if ($i < 3) {
                $this->insert('maintenance_records', [
                    'property_id' => $t['property_id'], 'room_id' => $room['id'] ?? null,
                    'complaint_id' => $cid, 'type' => 'korektif', 'title' => 'Perbaikan: ' . $title,
                    'scheduled_date' => date('Y-m-d', strtotime('-1 day')),
                    'completed_date' => $status === 'selesai' ? date('Y-m-d') : null,
                    'technician' => 'Pak Darto', 'cost' => $status === 'selesai' ? 150000 : 0,
                    'status' => $status === 'selesai' ? 'selesai' : 'dikerjakan',
                ]);
            }
        }

        // Perawatan preventif terjadwal
        $this->insert('maintenance_records', [
            'property_id' => $p1, 'type' => 'preventif', 'title' => 'Cek instalasi listrik bulanan',
            'scheduled_date' => date('Y-m-d', strtotime('+7 days')), 'technician' => 'Pak Darto',
            'cost' => 200000, 'status' => 'terjadwal',
        ]);

        // ---------------------------------------------------------------
        // Inventaris
        // ---------------------------------------------------------------
        $items = [
            ['INV-001', 'Kipas angin', 'Elektronik', 12, 'pcs', 'baik', 350000],
            ['INV-002', 'Tempat sampah', 'Perlengkapan', 24, 'pcs', 'baik', 50000],
            ['INV-003', 'Gantungan baju', 'Perlengkapan', 60, 'pcs', 'baik', 5000],
            ['INV-004', 'Lampu LED 10W', 'Elektronik', 30, 'pcs', 'baik', 25000],
            ['INV-005', 'Ember & pel', 'Kebersihan', 8, 'set', 'rusak_ringan', 75000],
            ['INV-006', 'CCTV kamar depan', 'Keamanan', 4, 'pcs', 'baik', 850000],
            ['INV-007', 'Kasur lantai', 'Furnitur', 3, 'pcs', 'rusak_berat', 300000],
            ['INV-008', 'Meja belajar', 'Furnitur', 16, 'pcs', 'baik', 450000],
        ];
        foreach ($items as $i => [$code, $name, $cat, $qty, $unit, $cond, $price]) {
            $pid = $i % 3 === 0 ? $p2 : $p1;
            $room = $occupied[$i % max(1, count($occupied))] ?? null;
            $itemId = $this->insert('inventory_items', [
                'property_id' => $pid, 'room_id' => $i % 4 === 0 ? null : ($room['id'] ?? null),
                'code' => $code, 'name' => $name, 'category' => $cat,
                'quantity' => $qty, 'unit' => $unit, 'condition' => $cond,
                'purchase_date' => date('Y-m-d', strtotime('-90 days')),
                'purchase_price' => $price, 'min_stock' => 5,
            ]);

            $this->insert('inventory_movements', [
                'item_id' => $itemId, 'type' => 'masuk', 'qty' => $qty,
                'notes' => 'Pembelian awal', 'user_id' => $adminId,
            ]);
        }

        echo "DemoSeeder: data contoh dibuat (2 properti, " . count($rooms) . " kamar, "
            . count($tenants) . " penghuni, " . count($contracts) . " kontrak).\n";
    }

    private function insert(string $table, array $data): int
    {
        $data['created_at'] = $data['created_at'] ?? $this->now;
        $data['updated_at'] = $data['updated_at'] ?? $this->now;

        $this->db->table($table)->insert($data);

        return (int) $this->db->insertID();
    }
}
