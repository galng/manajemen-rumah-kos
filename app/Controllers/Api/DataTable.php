<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

/**
 * Endpoint data tabel generik (DataTables server-side).
 *
 * GET /api/datatable/{resource}?draw=&start=&length=&search[value]=&order[0][column]=...
 * Filter kustom: status, property_id, month, year, from, to, q, dll (lihat $filters).
 *
 * Konfigurasi per resource ada di self::resources().
 */
class DataTable extends BaseController
{
    public function handle(string $resource)
    {
        $config = $this->resources()[$resource] ?? null;

        if ($config === null) {
            return $this->error('Resource tidak dikenal.', null, 404);
        }

        $db    = $this->db;
        $get   = $this->request->getGet();
        $draw  = (int) ($get['draw'] ?? 1);
        $start = max(0, (int) ($get['start'] ?? 0));
        $len   = (int) ($get['length'] ?? 10);
        if (! in_array($len, [10, 25, 50, 100], true)) {
            $len = 10;
        }

        $query = $db->table($config['table'] . ' AS ' . $config['alias']);

        // Cakupan peran untuk resource sensitif (lintas properti)
        $sensitiveAdmin   = ['managers', 'logs'];
        $sensitiveMgr     = ['expense_categories', 'facilities'];
        if (in_array($resource, $sensitiveAdmin, true) && $this->role() !== 'admin') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }
        if (in_array($resource, $sensitiveMgr, true) && ! in_array($this->role(), ['admin', 'pengelola'], true)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        // Join wajib
        foreach ($config['joins'] ?? [] as $join) {
            $query->join($join[0], $join[1], $join[2] ?? 'left');
        }

        // Kolom select
        if (! empty($config['select'])) {
            $query->select($config['select']);
        }

        // Cakupan properti (lorus kedua otorisasi).
        // $propertyColumn: 'property_id' (tabel operasional) atau 'id' (tabel properties).
        $propertyColumn = $config['property_column'] ?? 'property_id';
        if (! empty($config['scope_property'])) {
            $this->scopeProperty($query, $config['alias'], $propertyColumn);
        }

        // Cakupan penghuni: hanya tenant_id milik sendiri
        if (! empty($config['scope_tenant'])) {
            $tenant = $db->table('tenants')->where('user_id', $this->userId())->get()->getRow();
            $query->where($config['alias'] . '.tenant_id', $tenant->id ?? 0);
        }

        // Filter status sederhana
        $status = $get['status'] ?? '';
        if ($status !== '' && ! empty($config['status_column'])) {
            $query->where($config['status_column'], $status);
        }

        // Filter periode (bulan/tahun)
        if (isset($get['month']) && $get['month'] !== '' && ! empty($config['month_column'])) {
            $query->where($config['month_column'], (int) $get['month']);
        }
        if (isset($get['year']) && $get['year'] !== '' && ! empty($config['year_column'])) {
            $query->where($config['year_column'], (int) $get['year']);
        }

        // Filter rentang tanggal
        if (! empty($config['date_column'])) {
            if (! empty($get['from'])) {
                $query->where($config['date_column'] . ' >=', $get['from']);
            }
            if (! empty($get['to'])) {
                $query->where($config['date_column'] . ' <=', $get['to']);
            }
        }

        // Filter properti eksplisit (dari dropdown) — tetap dibatasi cakupan pengguna
        if (! empty($get['property_id']) && ! empty($config['scope_property'])) {
            $query->where($config['alias'] . '.' . $propertyColumn, (int) $get['property_id']);
        }

        // Filter kategori
        if (! empty($get['category']) && ! empty($config['category_column'])) {
            $query->where($config['category_column'], $get['category']);
        }

        // Filter room_id (mis. inventaris per kamar)
        if (! empty($get['room_id']) && ! empty($config['room_column'])) {
            $query->where($config['room_column'], (int) $get['room_id']);
        }

        // Klausa tetap per resource (mis. hanya role pengelola)
        if (! empty($config['extra'])) {
            $query->where($config['extra']);
        }

        // Pencarian global
        $search = trim((string) ($get['search']['value'] ?? ''));
        if ($search !== '' && ! empty($config['searchable'])) {
            $query->groupStart();
            foreach ($config['searchable'] as $i => $col) {
                if ($i === 0) {
                    $query->like($col, $search);
                } else {
                    $query->orLike($col, $search);
                }
            }
            $query->groupEnd();
        }

        // Total tanpa filter (untuk recordsTotal)
        $total = (clone $query)->countAllResults(false);

        // Pengurutan
        $orderColIdx = (int) ($get['order'][0]['column'] ?? 0);
        $orderDir    = strtolower((string) ($get['order'][0]['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
        $orderCols   = $config['orderable'] ?? [$config['alias'] . '.id'];
        $orderCol    = $orderCols[$orderColIdx] ?? $orderCols[0];
        $query->orderBy($orderCol, $orderDir);

        // Total terfilter
        $filtered = (clone $query)->countAllResults(false);

        // Data halaman ini
        $query->limit($len, $start);
        $rows = $query->get()->getResultArray();

        // Format baris
        $data = array_map(fn ($row) => $this->formatRow($resource, $row), $rows);

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $total,
            'recordsFiltered' => $filtered,
            'data'            => $data,
        ]);
    }

    // ------------------------------------------------------------------

    private function formatRow(string $resource, array $row): array
    {
        switch ($resource) {
            case 'invoices':
                return [
                    'id'             => (int) $row['id'],
                    'invoice_number' => esc($row['invoice_number']),
                    'tenant_name'    => esc($row['tenant_name'] ?? '-'),
                    'room_number'    => esc($row['room_number'] ?? '-'),
                    'period'         => terbilang_bulan((int) $row['period_month']) . ' ' . $row['period_year'],
                    'due_date'       => tanggal_id($row['due_date']),
                    'total'          => rupiah($row['total']),
                    'paid'           => rupiah($row['paid_amount']),
                    'status'         => badge('invoice', $row['status']),
                    'status_raw'     => $row['status'],
                    'actions'        => $this->invoiceActions($row),
                ];

            case 'payments':
                return [
                    'id'             => (int) $row['id'],
                    'payment_number' => esc($row['payment_number']),
                    'tenant_name'    => esc($row['tenant_name'] ?? '-'),
                    'invoice_number' => esc($row['invoice_number'] ?? '-'),
                    'amount'         => rupiah($row['amount']),
                    'method'         => esc(ucfirst($row['method'])),
                    'paid_at'        => tanggal_id($row['paid_at'], true),
                    'status'         => badge('payment', $row['status']),
                    'status_raw'     => $row['status'],
                    'actions'        => $this->paymentActions($row),
                ];

            case 'tenants':
                return [
                    'id'          => (int) $row['id'],
                    'full_name'   => esc($row['full_name']),
                    'nik'         => esc($row['nik']),
                    'phone'       => esc($row['phone'] ?? '-'),
                    'room'        => esc($row['room_number'] ?? '-'),
                    'status'      => badge('tenant', $row['status']),
                    'status_raw'  => $row['status'],
                    'actions'     => $this->link('/manager/tenants/' . $row['id'], 'Detail', 'primary'),
                ];

            case 'expenses':
                return [
                    'id'          => (int) $row['id'],
                    'date'        => tanggal_id($row['expense_date']),
                    'category'    => esc($row['category_name'] ?? '-'),
                    'description' => esc($row['description']),
                    'vendor'      => esc($row['vendor'] ?? '-'),
                    'amount'      => rupiah($row['amount']),
                    'actions'     => $this->editDelete('/manager/expenses', (int) $row['id']),
                ];

            case 'complaints':
                return [
                    'id'           => (int) $row['id'],
                    'ticket'       => '<span class="font-mono text-xs font-semibold">' . esc($row['ticket_number']) . '</span>',
                    'title'        => esc($row['title']),
                    'tenant_name'  => esc($row['tenant_name'] ?? '-'),
                    'room'         => esc($row['room_number'] ?? '-'),
                    'category'     => esc(ucfirst($row['category'])),
                    'priority'     => badge('priority', $row['priority']),
                    'status'       => badge('complaint', $row['status']),
                    'status_raw'   => $row['status'],
                    'created_at'   => tanggal_id($row['created_at'], true),
                    'actions'      => $this->link('/manager/complaints/' . $row['id'], 'Tangani', 'primary'),
                ];

            case 'inventory':
                return [
                    'id'        => (int) $row['id'],
                    'code'      => '<span class="font-mono text-xs">' . esc($row['code']) . '</span>',
                    'name'      => esc($row['name']),
                    'category'  => esc($row['category'] ?? '-'),
                    'room'      => esc($row['room_number'] ?? 'Gudang'),
                    'quantity'  => esc($row['quantity']) . ' ' . esc($row['unit']),
                    'condition' => badge('condition', $row['condition']),
                    'actions'   => $this->editDelete('/manager/inventory', (int) $row['id']),
                ];

            case 'contracts':
                return [
                    'id'             => (int) $row['id'],
                    'contract_number'=> '<span class="font-mono text-xs font-semibold">' . esc($row['contract_number']) . '</span>',
                    'tenant_name'    => esc($row['tenant_name'] ?? '-'),
                    'room'           => esc($row['room_number'] ?? '-'),
                    'type'           => esc(ucfirst($row['type'])),
                    'period'         => tanggal_id($row['start_date']) . ' — ' . tanggal_id($row['end_date']),
                    'rent'           => rupiah($row['rent_amount']),
                    'status'         => badge('contract', $row['status']),
                    'status_raw'     => $row['status'],
                    'actions'        => $this->link('/manager/contracts/' . $row['id'], 'Detail', 'primary'),
                ];

            case 'rooms':
                return [
                    'id'          => (int) $row['id'],
                    'room_number' => '<span class="font-mono text-sm font-semibold">' . esc($row['room_number']) . '</span>',
                    'floor'       => 'Lantai ' . (int) $row['floor'],
                    'type'        => esc($row['type_name'] ?? '-'),
                    'price'       => rupiah($row['price_override'] ?? $row['price_monthly'] ?? 0),
                    'status'      => badge('room', $row['status']),
                    'status_raw'  => $row['status'],
                    'actions'     => $this->editDelete('/manager/rooms', (int) $row['id']),
                ];

            case 'meter_readings':
                return [
                    'id'        => (int) $row['id'],
                    'room'      => '<span class="font-mono text-sm">' . esc($row['room_number']) . '</span>',
                    'type'      => esc(ucfirst($row['type'])),
                    'period'    => terbilang_bulan((int) $row['period_month']) . ' ' . $row['period_year'],
                    'previous'  => number_format((float) $row['previous_value'], 2, ',', '.'),
                    'current'   => number_format((float) $row['current_value'], 2, ',', '.'),
                    'usage'     => number_format((float) $row['current_value'] - (float) $row['previous_value'], 2, ',', '.'),
                    'amount'    => rupiah($row['amount']),
                    'actions'   => $this->editDelete('/manager/meter-readings', (int) $row['id']),
                ];

            case 'deposits':
                return [
                    'id'         => (int) $row['id'],
                    'contract'   => '<span class="font-mono text-xs font-semibold">' . esc($row['contract_number']) . '</span>',
                    'tenant'     => esc($row['tenant_name'] ?? '-'),
                    'room'       => esc($row['room_number'] ?? '-'),
                    'amount'     => rupiah($row['amount']),
                    'status'     => badge('deposit', $row['status']),
                    'status_raw' => $row['status'],
                    'deduction'  => rupiah($row['deduction_amount']),
                    'refund'     => rupiah($row['refund_amount']),
                    'actions'    => $this->depositActions($row),
                ];

            case 'room_types':
                return [
                    'id'        => (int) $row['id'],
                    'name'      => esc($row['name']),
                    'price'     => rupiah($row['price_monthly']) . '/bln',
                    'size'      => esc($row['size_m2'] ?? '-') . ' m²',
                    'capacity'  => esc($row['capacity']) . ' org',
                    'deposit'   => rupiah($row['deposit_default']),
                    'rooms'     => (int) ($row['room_count'] ?? 0) . ' kamar',
                    'actions'   => $this->editDelete('/manager/room-types', (int) $row['id']),
                ];

            case 'facilities':
                return [
                    'id'       => (int) $row['id'],
                    'name'     => esc($row['name']),
                    'category' => esc(ucfirst($row['category'])),
                    'icon'     => esc($row['icon'] ?? '-'),
                    'actions'  => $this->editDelete('/manager/facilities', (int) $row['id']),
                ];

            case 'maintenance':
                return [
                    'id'          => (int) $row['id'],
                    'title'       => esc($row['title'] ?? $row['type']),
                    'type'        => esc(ucfirst($row['type'])),
                    'room'        => esc($row['room_number'] ?? '-'),
                    'scheduled'   => tanggal_id($row['scheduled_date']),
                    'completed'   => $row['completed_date'] ? tanggal_id($row['completed_date']) : '-',
                    'technician'  => esc($row['technician'] ?? '-'),
                    'cost'        => rupiah($row['cost']),
                    'status'      => badge('complaint', $row['status'] === 'selesai' ? 'selesai' : ($row['status'] === 'dikerjakan' ? 'diproses' : 'baru')),
                    'status_raw'  => $row['status'],
                    'actions'     => $this->editDelete('/manager/maintenance', (int) $row['id']),
                ];

            case 'expense_categories':
                return [
                    'id'      => (int) $row['id'],
                    'name'    => esc($row['name']),
                    'actions' => $this->editDelete('/manager/expense-categories', (int) $row['id']),
                ];

            case 'logs':
                return [
                    'id'         => (int) $row['id'],
                    'time'       => tanggal_id($row['created_at'], true),
                    'user'       => esc($row['user_name'] ?? 'Sistem'),
                    'module'     => esc(ucfirst($row['module'])),
                    'action'     => esc($row['action']),
                    'record_id'  => $row['record_id'] ? '#' . $row['record_id'] : '-',
                    'ip'         => esc($row['ip_address'] ?? '-'),
                ];

            case 'properties':
                return [
                    'id'       => (int) $row['id'],
                    'code'     => '<span class="font-mono text-xs font-semibold">' . esc($row['code']) . '</span>',
                    'name'     => esc($row['name']),
                    'city'     => esc($row['city'] ?? '-'),
                    'phone'    => esc($row['phone'] ?? '-'),
                    'rooms'    => (int) ($row['room_count'] ?? 0),
                    'status'   => $row['is_active']
                        ? '<span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Aktif</span>'
                        : '<span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Nonaktif</span>',
                    'actions'  => $this->link('/admin/properties/' . $row['id'], 'Detail', 'primary'),
                ];

            case 'managers':
                return [
                    'id'         => (int) $row['id'],
                    'name'       => esc($row['name']),
                    'email'      => esc($row['email']),
                    'phone'      => esc($row['phone'] ?? '-'),
                    'properties' => esc($row['property_names'] ?? 'Belum ditugaskan'),
                    'status'     => $row['is_active']
                        ? '<span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Aktif</span>'
                        : '<span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Nonaktif</span>',
                    'actions'    => $this->editDelete('/admin/managers', (int) $row['id']),
                ];

            default:
                return $row;
        }
    }

    // -- Tombol aksi standar -------------------------------------------

    private function link(string $url, string $label, string $color = 'primary'): string
    {
        $cls = $color === 'primary'
            ? 'text-primary-600 hover:text-primary-800'
            : 'text-slate-600 hover:text-slate-800';

        return '<a href="' . site_url(ltrim($url, '/')) . '" class="' . $cls . ' text-xs font-semibold">' . esc($label) . '</a>';
    }

    private function editDelete(string $base, int $id): string
    {
        $b = rtrim($base, '/');

        return '<div class="flex items-center gap-2">'
            . '<a href="#" class="text-primary-600 hover:text-primary-800 js-edit" data-url="' . site_url(ltrim($b, '/')) . '/' . $id . '/edit" data-title="Ubah">Ubah</a>'
            . '<a href="' . site_url(ltrim($b, '/')) . '/' . $id . '/delete" class="action-post text-red-600 hover:text-red-800" '
            . 'data-confirm="Hapus data ini?" data-danger="1">Hapus</a>'
            . '</div>';
    }

    private function invoiceActions(array $row): string
    {
        $id  = (int) $row['id'];
        $out = '<div class="flex items-center gap-2">'
            . '<a href="/manager/invoices/' . $id . '" class="text-primary-600 hover:text-primary-800 text-xs font-semibold">Detail</a>';

        if (! in_array($row['status'], ['lunas', 'batal'], true)) {
            $out .= '<a href="#" class="text-emerald-600 hover:text-emerald-800 text-xs font-semibold js-pay" data-invoice="' . $id . '">Bayar</a>';
        }

        $out .= '<a href="/manager/invoices/' . $id . '/pdf" target="_blank" class="text-slate-500 hover:text-slate-700 text-xs font-semibold">PDF</a>';

        return $out . '</div>';
    }

    private function paymentActions(array $row): string
    {
        $id  = (int) $row['id'];
        $out = '<div class="flex items-center gap-2">';

        if ($row['status'] === 'menunggu') {
            $out .= '<a href="/manager/payments/' . $id . '/verify" class="action-post text-emerald-600 hover:text-emerald-800 text-xs font-semibold" '
                . 'data-confirm="Terima pembayaran ini?" data-danger="0" data-confirm-label="Terima">Terima</a>'
                . '<a href="#" class="text-red-600 hover:text-red-800 text-xs font-semibold js-reject" data-payment="' . $id . '">Tolak</a>';
        } else {
            $out .= '<a href="/manager/payments/' . $id . '/receipt" target="_blank" class="text-slate-500 hover:text-slate-700 text-xs font-semibold">Kuitansi</a>';
        }

        return $out . '</div>';
    }

    private function depositActions(array $row): string
    {
        $id     = (int) $row['id'];
        $status = $row['status'];
        $out    = '<div class="flex items-center gap-2">';

        if ($status === 'belum_dibayar') {
            $out .= '<a href="/manager/deposits/' . $id . '/receive" class="action-post text-emerald-600 hover:text-emerald-800 text-xs font-semibold" '
                . 'data-confirm="Terima deposit ini?" data-danger="0" data-confirm-label="Terima">Terima</a>';
        } elseif (in_array($status, ['ditahan', 'dikembalikan_sebagian'], true)) {
            $out .= '<a href="#" class="text-amber-600 hover:text-amber-800 text-xs font-semibold js-deduct" data-deposit="' . $id . '">Potong</a>'
                . '<a href="#" class="text-primary-600 hover:text-primary-800 text-xs font-semibold js-refund" data-deposit="' . $id . '">Kembalikan</a>';
        }

        $out .= '<a href="/manager/deposits/' . $id . '/pdf" target="_blank" class="text-slate-500 hover:text-slate-700 text-xs font-semibold">PDF</a>';

        return $out . '</div>';
    }

    // -- Definisi resource ---------------------------------------------

    private function resources(): array
    {
        return [
            'invoices' => [
                'table'          => 'invoices',
                'alias'          => 'i',
                'select'         => 'i.*, t.full_name AS tenant_name, r.room_number',
                'joins'          => [
                    ['tenants t', 't.id = i.tenant_id'],
                    ['contracts c', 'c.id = i.contract_id', 'left'],
                    ['rooms r', 'r.id = c.room_id', 'left'],
                ],
                'scope_property' => true,
                'month_column'   => 'i.period_month',
                'year_column'    => 'i.period_year',
                'status_column'  => 'i.status',
                'searchable'     => ['i.invoice_number', 't.full_name', 'r.room_number'],
                'orderable'      => ['i.issue_date', 'i.invoice_number', 't.full_name', 'i.due_date', 'i.total', 'i.status'],
            ],
            'payments' => [
                'table'          => 'payments',
                'alias'          => 'p',
                'select'         => 'p.*, t.full_name AS tenant_name, i.invoice_number, i.property_id',
                'joins'          => [
                    ['tenants t', 't.id = p.tenant_id'],
                    ['invoices i', 'i.id = p.invoice_id'],
                ],
                'scope_property' => true,
                'status_column'  => 'p.status',
                'date_column'    => 'p.paid_at',
                'searchable'     => ['p.payment_number', 't.full_name', 'i.invoice_number'],
                'orderable'      => ['p.paid_at', 'p.payment_number', 't.full_name', 'i.invoice_number', 'p.amount', 'p.status'],
            ],
            'tenants' => [
                'table'          => 'tenants',
                'alias'          => 't',
                'select'         => 't.*, r.room_number',
                'joins'          => [
                    ['contracts c', 'c.tenant_id = t.id AND c.status = "aktif"', 'left'],
                    ['rooms r', 'r.id = c.room_id', 'left'],
                ],
                'scope_property' => true,
                'status_column'  => 't.status',
                'searchable'     => ['t.full_name', 't.nik', 't.phone'],
                'orderable'      => ['t.full_name', 't.nik', 't.phone', 't.status', 't.created_at'],
            ],
            'expenses' => [
                'table'          => 'expenses',
                'alias'          => 'e',
                'select'         => 'e.*, ec.name AS category_name',
                'joins'          => [
                    ['expense_categories ec', 'ec.id = e.category_id'],
                ],
                'scope_property' => true,
                'date_column'    => 'e.expense_date',
                'category_column'=> 'e.category_id',
                'searchable'     => ['e.description', 'e.vendor', 'ec.name'],
                'orderable'      => ['e.expense_date', 'ec.name', 'e.description', 'e.vendor', 'e.amount'],
            ],
            'complaints' => [
                'table'          => 'complaints',
                'alias'          => 'cm',
                'select'         => 'cm.*, t.full_name AS tenant_name, r.room_number',
                'joins'          => [
                    ['tenants t', 't.id = cm.tenant_id'],
                    ['rooms r', 'r.id = cm.room_id', 'left'],
                ],
                'scope_property' => true,
                'status_column'  => 'cm.status',
                'category_column'=> 'cm.category',
                'searchable'     => ['cm.ticket_number', 'cm.title', 't.full_name'],
                'orderable'      => ['cm.created_at', 'cm.ticket_number', 'cm.title', 't.full_name', 'cm.priority', 'cm.status'],
            ],
            'inventory' => [
                'table'          => 'inventory_items',
                'alias'          => 'ii',
                'select'         => 'ii.*, r.room_number',
                'joins'          => [
                    ['rooms r', 'r.id = ii.room_id', 'left'],
                ],
                'scope_property' => true,
                'category_column'=> 'ii.category',
                'room_column'    => 'ii.room_id',
                'searchable'     => ['ii.code', 'ii.name', 'ii.category'],
                'orderable'      => ['ii.code', 'ii.name', 'ii.category', 'ii.quantity', 'ii.condition'],
            ],
            'contracts' => [
                'table'          => 'contracts',
                'alias'          => 'c',
                'select'         => 'c.*, t.full_name AS tenant_name, r.room_number',
                'joins'          => [
                    ['tenants t', 't.id = c.tenant_id'],
                    ['rooms r', 'r.id = c.room_id'],
                ],
                'scope_property' => true,
                'status_column'  => 'c.status',
                'searchable'     => ['c.contract_number', 't.full_name', 'r.room_number'],
                'orderable'      => ['c.start_date', 'c.contract_number', 't.full_name', 'r.room_number', 'c.rent_amount', 'c.status'],
            ],
            'room_types' => [
                'table'          => 'room_types',
                'alias'          => 'rt',
                'select'         => 'rt.*, (SELECT COUNT(*) FROM rooms WHERE room_type_id = rt.id) AS room_count',
                'scope_property' => true,
                'searchable'     => ['rt.name'],
                'orderable'      => ['rt.name', 'rt.price_monthly', 'rt.size_m2', 'rt.capacity'],
            ],
            'rooms' => [
                'table'          => 'rooms',
                'alias'          => 'r',
                'select'         => 'r.*, rt.name AS type_name, rt.price_monthly,
                    (SELECT COUNT(*) FROM contracts c WHERE c.room_id = r.id AND c.status = "aktif") AS active_contracts',
                'joins'          => [
                    ['room_types rt', 'rt.id = r.room_type_id', 'left'],
                ],
                'scope_property' => true,
                'status_column'  => 'r.status',
                'category_column'=> 'r.floor',
                'searchable'     => ['r.room_number', 'rt.name'],
                'orderable'      => ['r.room_number', 'r.floor', 'rt.name', 'r.status'],
            ],
            'meter_readings' => [
                'table'          => 'meter_readings',
                'alias'          => 'mr',
                'select'         => 'mr.*, r.room_number, r.property_id',
                'joins'          => [
                    ['rooms r', 'r.id = mr.room_id'],
                ],
                'scope_property' => true,
                'month_column'   => 'mr.period_month',
                'year_column'    => 'mr.period_year',
                'searchable'     => ['r.room_number'],
                'orderable'      => ['mr.period_year', 'mr.period_month', 'r.room_number', 'mr.amount'],
            ],
            'deposits' => [
                'table'          => 'deposits',
                'alias'          => 'd',
                'select'         => 'd.*, c.contract_number, c.property_id, t.full_name AS tenant_name, r.room_number',
                'joins'          => [
                    ['contracts c', 'c.id = d.contract_id'],
                    ['tenants t', 't.id = c.tenant_id'],
                    ['rooms r', 'r.id = c.room_id'],
                ],
                'scope_property' => true,
                'status_column'  => 'd.status',
                'searchable'     => ['c.contract_number', 't.full_name', 'r.room_number'],
                'orderable'      => ['d.created_at', 'c.contract_number', 't.full_name', 'd.amount', 'd.status'],
            ],
            'facilities' => [
                'table'         => 'facilities',
                'alias'         => 'f',
                'select'        => 'f.*',
                'scope_property'=> false,
                'searchable'    => ['f.name', 'f.category'],
                'orderable'     => ['f.name', 'f.category'],
            ],
            'maintenance' => [
                'table'          => 'maintenance_records',
                'alias'          => 'm',
                'select'         => 'm.*, r.room_number',
                'joins'          => [
                    ['rooms r', 'r.id = m.room_id', 'left'],
                ],
                'scope_property' => true,
                'status_column'  => 'm.status',
                'date_column'    => 'm.scheduled_date',
                'searchable'     => ['m.title', 'm.technician', 'r.room_number'],
                'orderable'      => ['m.scheduled_date', 'm.title', 'm.technician', 'm.cost', 'm.status'],
            ],
            'expense_categories' => [
                'table'         => 'expense_categories',
                'alias'         => 'ec',
                'select'        => 'ec.*',
                'scope_property'=> false,
                'searchable'    => ['ec.name'],
                'orderable'     => ['ec.name'],
            ],
            'logs' => [
                'table'         => 'activity_logs',
                'alias'         => 'al',
                'select'        => 'al.*, u.name AS user_name',
                'joins'         => [
                    ['users u', 'u.id = al.user_id', 'left'],
                ],
                'scope_property'=> false,
                'date_column'   => 'al.created_at',
                'searchable'    => ['u.name', 'al.module', 'al.action'],
                'orderable'     => ['al.created_at', 'u.name', 'al.module', 'al.action'],
            ],
            'properties' => [
                'table'         => 'properties',
                'alias'         => 'p',
                'select'        => 'p.*, (SELECT COUNT(*) FROM rooms WHERE property_id = p.id) AS room_count',
                'scope_property'=> true,
                'property_column' => 'id', // kunci tabel properties adalah id
                'searchable'    => ['p.name', 'p.code', 'p.city'],
                'orderable'     => ['p.name', 'p.code', 'p.city', 'p.created_at'],
            ],
            'managers' => [
                'table'         => 'users',
                'alias'         => 'u',
                'select'        => "u.id, u.name, u.email, u.phone, u.is_active,
                    (SELECT GROUP_CONCAT(pr.name SEPARATOR ', ') FROM property_managers pm
                     JOIN properties pr ON pr.id = pm.property_id WHERE pm.user_id = u.id) AS property_names",
                'scope_property'=> false,
                'searchable'    => ['u.name', 'u.email'],
                'orderable'     => ['u.name', 'u.email', 'u.created_at'],
                'extra'         => "u.role = 'pengelola'",
            ],
        ];
    }
}
