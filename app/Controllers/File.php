<?php

namespace App\Controllers;

/**
 * Penyajian berkas unggahan (bukti bayar, foto, KTP, nota).
 * Berkas TIDAK diekspos sebagai URL publik — hak akses diperiksa di sini.
 *
 * GET /files/{folder}/{filename}
 */
class File extends BaseController
{
    /** Folder yang diizinkan + pemilik berkas. */
    private const ALLOWED = ['payments', 'rooms', 'tenants', 'expenses', 'complaints', 'contracts', 'avatars'];

    public function show(string $folder, string $filename)
    {
        if (! in_array($folder, self::ALLOWED, true)) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        // Cegah path traversal.
        $filename = basename($filename);
        $path     = WRITEPATH . 'uploads/' . $folder . '/' . $filename;

        if (! is_file($path)) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        if (! $this->mayAccess($folder, $filename)) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $mime = mime_content_type($path) ?: 'application/octet-stream';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($path));
    }

    private function mayAccess(string $folder, string $filename): bool
    {
        $user = $this->user();
        if ($user === []) {
            return false;
        }

        // Admin bebas mengakses semua berkas.
        if ($user['role'] === 'admin') {
            return true;
        }

        $db = $this->db;

        switch ($folder) {
            case 'payments':
                // Penghuni: miliknya sendiri. Pengelola: propertinya.
                $payment = $db->table('payments')
                    ->where('proof_file', $filename)
                    ->get()->getRow();
                if (! $payment) {
                    return false;
                }
                if ($user['role'] === 'penghuni') {
                    $tenant = $db->table('tenants')->where('user_id', (int) $user['id'])->get()->getRow();

                    return $tenant !== null && (int) $tenant->id === (int) $payment->tenant_id;
                }
                if ($user['role'] === 'pengelola') {
                    $invoice = $db->table('invoices')->where('id', (int) $payment->invoice_id)->get()->getRow();

                    return $invoice !== null && $this->assertProperty(['property_id' => (int) $invoice->property_id]);
                }

                return false;

            case 'tenants':
                $tenant = $db->table('tenants')
                    ->where('id_card_photo', $filename)
                    ->get()->getRow();
                if (! $tenant) {
                    return false;
                }
                if ($user['role'] === 'penghuni') {
                    return (int) $tenant->user_id === (int) $user['id'];
                }

                return $this->assertProperty(['property_id' => (int) $tenant->property_id]);

            case 'rooms':
                $room = $db->table('rooms')->where('photo', $filename)->get()->getRow();

                return $room !== null && $this->assertProperty(['property_id' => (int) $room->property_id]);

            case 'expenses':
                $expense = $db->table('expenses')->where('receipt_file', $filename)->get()->getRow();

                return $expense !== null && $this->assertProperty(['property_id' => (int) $expense->property_id]);

            case 'complaints':
                $complaint = $db->table('complaints')->where('photo', $filename)->get()->getRow();
                if (! $complaint) {
                    return false;
                }
                if ($user['role'] === 'penghuni') {
                    $tenant = $db->table('tenants')->where('user_id', (int) $user['id'])->get()->getRow();

                    return $tenant !== null && (int) $tenant->id === (int) $complaint->tenant_id;
                }

                return $this->assertProperty(['property_id' => (int) $complaint->property_id]);

            case 'contracts':
                $contract = $db->table('contracts')->where('document_file', $filename)->get()->getRow();
                if (! $contract) {
                    return false;
                }
                if ($user['role'] === 'penghuni') {
                    return (int) $contract->tenant_id === (int) ($db->table('tenants')
                        ->where('user_id', (int) $user['id'])->get()->getRow()->id ?? 0);
                }

                return $this->assertProperty(['property_id' => (int) $contract->property_id]);

            default:
                return $user['role'] === 'pengelola' || $user['role'] === 'admin';
        }
    }
}
