<?php

use CodeIgniter\HTTP\ResponseInterface;

if (! function_exists('asset')) {
    /** URL aset publik: asset('assets/css/app.css') → /assets/css/app.css */
    function asset(string $path): string
    {
        return rtrim((string) config('App')->baseURL, '/') . '/' . ltrim($path, '/');
    }
}

if (! function_exists('api_success')) {
    /** Respons AJAX standar: { status, message, data, errors } */
    function api_success(?string $message = null, $data = null): array
    {
        return [
            'status'  => 'success',
            'message' => $message,
            'data'    => $data,
            'errors'  => null,
        ];
    }
}

if (! function_exists('api_error')) {
    function api_error(string $message, ?array $errors = null): array
    {
        return [
            'status'  => 'error',
            'message' => $message,
            'data'    => null,
            'errors'  => $errors,
        ];
    }
}

if (! function_exists('json_response')) {
    function json_response(array $payload, int $code = 200): ResponseInterface
    {
        return service('response')->setStatusCode($code)->setJSON($payload);
    }
}

if (! function_exists('rupiah')) {
    /** Format angka ke Rupiah: Rp1.500.000 */
    function rupiah($amount, bool $withSymbol = true): string
    {
        $n = (float) $amount;
        $formatted = number_format($n, 0, ',', '.');
        return $withSymbol ? 'Rp' . $formatted : $formatted;
    }
}

if (! function_exists('tanggal_id')) {
    /** Format tanggal ke bahasa Indonesia: 5 Nov 2026 */
    function tanggal_id(?string $date, bool $withTime = false): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        $months = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];

        $ts = strtotime($date);
        if ($ts === false) {
            return '-';
        }

        $out = date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);

        if ($withTime) {
            $out .= ', ' . date('H:i', $ts);
        }

        return $out;
    }
}

if (! function_exists('badge_class')) {
    /** Kelas Tailwind badge sesuai aturan warna status dokumen. */
    function badge_class(string $group, string $value): string
    {
        $map = [
            // invoice / keuangan
            'invoice' => [
                'draft'        => 'bg-slate-100 text-slate-600',
                'terbit'       => 'bg-blue-100 text-blue-700',
                'sebagian'     => 'bg-yellow-100 text-yellow-700',
                'lunas'        => 'bg-emerald-100 text-emerald-700',
                'jatuh_tempo'  => 'bg-red-100 text-red-700',
                'batal'        => 'bg-slate-200 text-slate-500',
            ],
            // pembayaran
            'payment' => [
                'menunggu'     => 'bg-yellow-100 text-yellow-700',
                'terverifikasi'=> 'bg-emerald-100 text-emerald-700',
                'ditolak'      => 'bg-red-100 text-red-700',
            ],
            // kamar
            'room' => [
                'tersedia'  => 'bg-emerald-100 text-emerald-700',
                'terisi'    => 'bg-blue-100 text-blue-700',
                'perawatan' => 'bg-yellow-100 text-yellow-700',
                'nonaktif'  => 'bg-slate-200 text-slate-600',
            ],
            // kontrak
            'contract' => [
                'draft'        => 'bg-slate-100 text-slate-600',
                'aktif'        => 'bg-emerald-100 text-emerald-700',
                'berakhir'     => 'bg-slate-200 text-slate-600',
                'dibatalkan'   => 'bg-red-100 text-red-700',
            ],
            // keluhan
            'complaint' => [
                'baru'     => 'bg-blue-100 text-blue-700',
                'diproses' => 'bg-yellow-100 text-yellow-700',
                'selesai'  => 'bg-emerald-100 text-emerald-700',
                'ditolak'  => 'bg-red-100 text-red-700',
                'ditutup'  => 'bg-slate-200 text-slate-600',
            ],
            'priority' => [
                'rendah'  => 'bg-slate-100 text-slate-600',
                'sedang'  => 'bg-blue-100 text-blue-700',
                'tinggi'  => 'bg-yellow-100 text-yellow-700',
                'darurat' => 'bg-red-100 text-red-700',
            ],
            // deposit
            'deposit' => [
                'belum_dibayar'          => 'bg-slate-100 text-slate-600',
                'ditahan'                => 'bg-blue-100 text-blue-700',
                'dikembalikan_sebagian'  => 'bg-yellow-100 text-yellow-700',
                'dikembalikan'           => 'bg-emerald-100 text-emerald-700',
                'disita'                 => 'bg-red-100 text-red-700',
            ],
            // penghuni
            'tenant' => [
                'calon'     => 'bg-slate-100 text-slate-600',
                'aktif'     => 'bg-emerald-100 text-emerald-700',
                'nonaktif'  => 'bg-slate-200 text-slate-600',
            ],
            // inventaris
            'condition' => [
                'baik'        => 'bg-emerald-100 text-emerald-700',
                'rusak_ringan'=> 'bg-yellow-100 text-yellow-700',
                'rusak_berat' => 'bg-red-100 text-red-700',
            ],
        ];

        $classes = $map[$group][$value] ?? 'bg-slate-100 text-slate-600';

        return 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ' . $classes;
    }
}

if (! function_exists('badge')) {
    function badge(string $group, string $value): string
    {
        $label = str_replace('_', ' ', $value);

        return '<span class="' . badge_class($group, $value) . '">' . esc(ucfirst($label)) . '</span>';
    }
}

if (! function_exists('terbilang_bulan')) {
    function terbilang_bulan(int $month): string
    {
        $names = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        return $names[$month] ?? (string) $month;
    }
}

if (! function_exists('nomor_dokumen')) {
    /**
     * Format nomor dokumen: INV/2026/11/0001, KTR/2026/11/0001, TKT-000123.
     */
    function nomor_dokumen(string $prefix, ?int $sequence = null): string
    {
        if ($prefix === 'TKT') {
            $seq = $sequence ?? (int) db_connect()->table('complaints')->countAllResults(false) + 1;

            return sprintf('TKT-%06d', $seq);
        }

        $seq    = $sequence ?? 1;
        $year   = date('Y');
        $month  = date('m');

        return sprintf('%s/%s/%s/%04d', $prefix, $year, $month, $seq);
    }
}

if (! function_exists('berikutnya_nomor')) {
    /** Ambil nomor urut berikutnya untuk format INV/KTR/{YYYY}/{MM}/{SEQ}. */
    function berikutnya_nomor(string $table, string $column, string $prefix): string
    {
        $db      = db_connect();
        $pattern = $prefix . '/' . date('Y') . '/' . date('m') . '/%';

        $like = $db->table($table)
            ->like($column, $pattern, 'after')
            ->orderBy($column, 'DESC')
            ->get()
            ->getRow();

        $seq = 1;
        if ($like) {
            $parts = explode('/', $like->{$column});
            $seq   = ((int) end($parts)) + 1;
        }

        return sprintf('%s/%s/%s/%04d', $prefix, date('Y'), date('m'), $seq);
    }
}
