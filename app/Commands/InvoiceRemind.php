<?php

namespace App\Commands;

use App\Services\BillingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark invoice:remind — pengingat H-3 & H+1, status jatuh_tempo + denda.
 * Jadwal: harian 08.00
 */
class InvoiceRemind extends BaseCommand
{
    protected $group       = 'KosKu';
    protected $name        = 'invoice:remind';
    protected $description = 'Pengingat jatuh tempo H-3/H+1, perbarui status jatuh_tempo, tambahkan denda.';

    public function run(array $params)
    {
        $today  = date('Y-m-d');
        $db     = db_connect();
        $service = new BillingService($db);

        // 1. Status jatuh tempo + denda
        $fine = $service->markOverdueAndFine();
        CLI::write(sprintf('%d invoice ditandai jatuh tempo, %d denda ditambahkan.', $fine['overdue'], $fine['fined']), 'yellow');

        // 2. Pengingat
        $dueList = $service->dueForReminder($today);
        $sent = 0;

        foreach ($dueList as $inv) {
            $isEarly = $inv['due_date'] === date('Y-m-d', strtotime($today . ' +3 days'));
            $title   = $isEarly ? 'Tagihan jatuh tempo H-3' : 'Tagihan jatuh tempo hari ini';

            // Cegah pengingat ganda
            $exists = $db->table('notifications')
                ->where('title', $title)
                ->where('link', '/tenant/invoices/' . $inv['id'])
                ->where('created_at >=', $today)
                ->countAllResults();

            if ($exists > 0) {
                continue;
            }

            $sisa = (float) $inv['total'] - (float) $inv['paid_amount'];

            // Notifikasi dalam aplikasi
            if ($inv['user_id']) {
                $db->table('notifications')->insert([
                    'user_id'    => (int) $inv['user_id'],
                    'title'      => $title,
                    'message'    => 'Tagihan ' . $inv['invoice_number'] . ' sebesar ' . rupiah($sisa)
                        . ' jatuh tempo pada ' . tanggal_id($inv['due_date']) . '.',
                    'link'       => '/tenant/invoices/' . $inv['id'],
                    'is_read'    => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            // Pengingat WhatsApp click-to-chat (opsional, tanpa API)
            if ($inv['phone'] && $isEarly) {
                $text   = rawurlencode(
                    'Halo ' . $inv['full_name'] . ', tagihan ' . $inv['invoice_number']
                    . ' sebesar ' . rupiah($sisa) . ' jatuh tempo ' . tanggal_id($inv['due_date'])
                    . '. Bayar ke: ' . ($inv['property_name'] ?? '')
                );
                $waLink = 'https://wa.me/' . preg_replace('/\D/', '', $inv['phone']) . '?text=' . $text;

                CLI::write('  WA: ' . $waLink, 'cyan');
            }

            // Email bila SMTP aktif (setting email_notifications = 1)
            $emailOn = $db->table('settings')->where('key', 'email_notifications')->where('property_id', null)->get()->getRow();
            if ($emailOn && $emailOn->value === '1' && $inv['email'] && function_exists('service')) {
                // v1.0: SMTP opsional — log saja bila belum dikonfigurasi.
                log_message('info', 'Email invoice reminder untuk {email}', ['email' => $inv['email']]);
            }

            $sent++;
        }

        CLI::write(sprintf('%d pengingat dikirim.', $sent), 'green');

        return 0;
    }
}
