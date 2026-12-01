<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

/**
 * Rute CRUD standar mengikuti pola AJAX aplikasi:
 *   GET    {base}            → index   (halaman daftar)
 *   GET    {base}/create     → create  (halaman form penuh, bila ada)
 *   POST   {base}            → store   (simpan baru)
 *   GET    {base}/(:num)/edit→ edit    (fragmen form untuk modal)
 *   POST   {base}/(:num)     → update  (simpan perubahan)
 *   POST   {base}/(:num)/delete → delete (hapus via .action-post)
 *   GET    {base}/(:num)     → show    (halaman detail)
 */
$crud = static function (RouteCollection $routes, string $base, string $controller, array $except = []): void {
    if (! in_array('index', $except, true)) {
        $routes->get($base, $controller . '::index');
    }
    if (! in_array('create', $except, true)) {
        $routes->get($base . '/create', $controller . '::create');
        $routes->post($base, $controller . '::store');
    }
    if (! in_array('edit', $except, true)) {
        $routes->get($base . '/(:num)/edit', $controller . '::edit/$1');
        $routes->post($base . '/(:num)', $controller . '::update/$1');
    }
    if (! in_array('delete', $except, true)) {
        $routes->post($base . '/(:num)/delete', $controller . '::delete/$1');
    }
    if (! in_array('show', $except, true)) {
        $routes->get($base . '/(:num)', $controller . '::show/$1');
    }
};

// ---------------------------------------------------------------------------
// Publik
// ---------------------------------------------------------------------------
$routes->get('/', static function () {
    $user = session()->get('user');

    if ($user) {
        return match ($user['role']) {
            'admin'     => redirect()->to('/admin'),
            'pengelola' => redirect()->to('/manager'),
            'penghuni'  => redirect()->to('/tenant'),
            default     => redirect()->to('/login'),
        };
    }

    return view('landing');
});

$routes->get('login', 'Auth::index');
$routes->post('login', 'Auth::login', ['filter' => 'captcha']);
$routes->post('logout', 'Auth::logout');
$routes->get('forgot-password', 'Auth::forgot');
$routes->post('forgot-password', 'Auth::forgot');
$routes->get('reset-password/(:segment)', 'Auth::reset/$1');
$routes->post('reset-password', 'Auth::resetPost');
$routes->get('change-password', 'Auth::changePassword');
$routes->post('change-password', 'Auth::changePassword');

$routes->get('403', static fn () => view('errors/403'));
$routes->get('404', static fn () => view('errors/404'));

// Halaman status lisensi (publik — tanpa gerbang lisensi agar tidak loop).
$routes->get('lisensi', static function () {
    $license = service('license');
    $status  = $license->status();
    $u       = session()->get('user') ?? [];

    return view('lisensi', [
        'status'     => $status,
        'reasonText' => $license->reasonText($status['reason']),
        'contact'    => config(\Config\License::class)->contact,
        'isAdmin'    => ($u['role'] ?? '') === 'admin',
    ]);
});

// ---------------------------------------------------------------------------
// MFA (Multi-Factor Authentication) — diluar grup mfa agar tidak loop
// ---------------------------------------------------------------------------
$routes->get('mfa/setup',          'Mfa::setup');
$routes->post('mfa/verify-setup',  'Mfa::verifySetup');
$routes->get('mfa/verify',         'Mfa::verify');
$routes->post('mfa/verify',        'Mfa::verify');
$routes->get('mfa/manage',         'Mfa::manage');
$routes->post('mfa/disable',       'Mfa::disable');
$routes->get('mfa/backup-codes',   'Mfa::backupCodes');
$routes->post('mfa/backup-codes',  'Mfa::backupCodes');

// ---------------------------------------------------------------------------
// Admin — /admin (auth + role:admin + mfa)
// ---------------------------------------------------------------------------
$routes->group('admin', ['filter' => ['auth', 'role:admin', 'mfa']], static function ($routes) use ($crud) {
    $routes->get('/', 'Admin\Dashboard::index');

    $crud($routes, 'properties', 'Admin\Property');
    $crud($routes, 'managers', 'Admin\Manager', ['show']);
    $routes->post('managers/(:num)/password', 'Admin\Manager::password/$1');
    $routes->post('managers/(:num)/assign', 'Admin\Manager::assign/$1');

    $routes->get('settings', 'Admin\Settings::index');
    $routes->post('settings', 'Admin\Settings::save');

    $routes->get('logs', 'Admin\ActivityLog::index');

    // Lisensi aplikasi (status, aktivasi, penerbitan kunci berbayar)
    $routes->get('licenses', 'Admin\License::index');
    $routes->post('licenses/activate', 'Admin\License::activate');
    $routes->post('licenses', 'Admin\License::store');
    $routes->get('licenses/(:num)/edit', 'Admin\License::edit/$1');
    $routes->post('licenses/(:num)', 'Admin\License::update/$1');
    $routes->post('licenses/(:num)/revoke', 'Admin\License::revoke/$1');
    $routes->post('licenses/(:num)/delete', 'Admin\License::delete/$1');

    $routes->get('reports', static fn () => redirect()->to('/admin/reports/pendapatan'));
    $routes->get('reports/(:segment)/export/(pdf|csv)', 'Admin\Report::export/$1/$2');
    $routes->get('reports/(:segment)', 'Admin\Report::index/$1');
});

// ---------------------------------------------------------------------------
// Pengelola — /manager (auth + role:admin,pengelola + cakupan properti)
// ---------------------------------------------------------------------------
$routes->group('manager', ['filter' => ['auth', 'role:admin,pengelola', 'property.scope', 'mfa']], static function ($routes) use ($crud) {
    $routes->get('/', 'Manager\Dashboard::index');

    // Tipe kamar & fasilitas
    $crud($routes, 'room-types', 'Manager\RoomType');
    $crud($routes, 'facilities', 'Manager\Facility');

    // Kamar
    $crud($routes, 'rooms', 'Manager\Room');
    $routes->post('rooms/bulk', 'Manager\Room::bulk');
    $routes->post('rooms/(:num)/status', 'Manager\Room::status/$1');

    // Penghuni
    $crud($routes, 'tenants', 'Manager\Tenant');
    $routes->post('tenants/(:num)/account', 'Manager\Tenant::account/$1');
    $routes->post('tenants/(:num)/photo', 'Manager\Tenant::photo/$1');

    // Kontrak
    $crud($routes, 'contracts', 'Manager\Contract', ['create']);
    $routes->get('contracts/create/wizard', 'Manager\Contract::wizard');
    $routes->post('contracts', 'Manager\Contract::store');
    $routes->post('contracts/(:num)/activate', 'Manager\Contract::activate/$1');
    $routes->post('contracts/(:num)/renew', 'Manager\Contract::renew/$1');
    $routes->post('contracts/(:num)/terminate', 'Manager\Contract::terminate/$1');
    $routes->post('contracts/(:num)/move', 'Manager\Contract::move/$1');
    $routes->post('contracts/(:num)/checkout', 'Manager\Contract::checkout/$1');
    $routes->get('contracts/(:num)/pdf', 'Manager\Contract::pdf/$1');

    // Tagihan
    $crud($routes, 'invoices', 'Manager\Invoice', ['create']);
    $routes->post('invoices', 'Manager\Invoice::store');
    $routes->post('invoices/generate', 'Manager\Invoice::generate');
    $routes->post('invoices/(:num)/publish', 'Manager\Invoice::publish/$1');
    $routes->post('invoices/(:num)/cancel', 'Manager\Invoice::cancel/$1');
    $routes->get('invoices/(:num)/pay', 'Manager\Invoice::payForm/$1');
    $routes->get('invoices/(:num)/pdf', 'Manager\Invoice::pdf/$1');

    // Meteran
    $crud($routes, 'meter-readings', 'Manager\MeterReading');

    // Pembayaran
    $crud($routes, 'payments', 'Manager\Payment');
    $routes->post('payments/(:num)/verify', 'Manager\Payment::verify/$1');
    $routes->post('payments/(:num)/reject', 'Manager\Payment::reject/$1');
    $routes->get('payments/(:num)/reject', 'Manager\Payment::rejectForm/$1');
    $routes->post('payments/(:num)/cancel', 'Manager\Payment::cancel/$1');
    $routes->get('payments/(:num)/receipt', 'Manager\Payment::receipt/$1');

    // Deposit
    $routes->get('deposits', 'Manager\Deposit::index');
    $routes->post('deposits/(:num)/receive', 'Manager\Deposit::receive/$1');
    $routes->post('deposits/(:num)/deduct', 'Manager\Deposit::deduct/$1');
    $routes->get('deposits/(:num)/deduct', 'Manager\Deposit::deductForm/$1');
    $routes->post('deposits/(:num)/refund', 'Manager\Deposit::refund/$1');
    $routes->get('deposits/(:num)/refund', 'Manager\Deposit::refundForm/$1');
    $routes->get('deposits/(:num)/pdf', 'Manager\Deposit::pdf/$1');

    // Pengeluaran
    $crud($routes, 'expenses', 'Manager\Expense');
    $crud($routes, 'expense-categories', 'Manager\ExpenseCategory');

    // Keluhan & perawatan
    $crud($routes, 'complaints', 'Manager\Complaint', ['create']);
    $routes->post('complaints/(:num)/update', 'Manager\Complaint::update/$1');
    $crud($routes, 'maintenance', 'Manager\Maintenance');

    // Inventaris
    $crud($routes, 'inventory', 'Manager\Inventory');
    $routes->post('inventory/(:num)/move', 'Manager\Inventory::move/$1');
    $routes->post('inventory/(:num)/adjust', 'Manager\Inventory::adjust/$1');
    $routes->post('inventory/import', 'Manager\Inventory::import');

    // Laporan
    $routes->get('reports', static fn () => redirect()->to('/manager/reports/pendapatan'));
    $routes->get('reports/(:segment)/export/(pdf|csv)', 'Manager\Report::export/$1/$2');
    $routes->get('reports/(:segment)', 'Manager\Report::index/$1');
});

// ---------------------------------------------------------------------------
// Penghuni — /tenant (auth + role:penghuni)
// ---------------------------------------------------------------------------
$routes->group('tenant', ['filter' => ['auth', 'role:penghuni']], static function ($routes) {
    $routes->get('/', 'Tenant\Dashboard::index');

    $routes->get('invoices', 'Tenant\Invoice::index');
    $routes->get('invoices/(:num)', 'Tenant\Invoice::show/$1');
    $routes->get('invoices/(:num)/pdf', 'Tenant\Invoice::pdf/$1');

    $routes->post('payments', 'Tenant\Payment::create');
    $routes->get('payments', 'Tenant\Payment::index');
    $routes->get('payments/(:num)/receipt', 'Tenant\Payment::receipt/$1');

    $routes->get('complaints', 'Tenant\Complaint::index');
    $routes->get('complaints/create', 'Tenant\Complaint::create');
    $routes->post('complaints', 'Tenant\Complaint::store');
    $routes->get('complaints/(:num)', 'Tenant\Complaint::show/$1');
    $routes->post('complaints/(:num)/rate', 'Tenant\Complaint::rate/$1');

    $routes->get('contracts', 'Tenant\Contract::index');
    $routes->get('contracts/(:num)/pdf', 'Tenant\Contract::pdf/$1');

    $routes->get('profile', 'Tenant\Profile::index');
    $routes->post('profile', 'Tenant\Profile::save');
    $routes->post('profile/password', 'Tenant\Profile::password');
});

// ---------------------------------------------------------------------------
// API internal (AJAX) — auth saja; query di controller sudah discoping
// ---------------------------------------------------------------------------
$routes->group('api', ['filter' => ['auth']], static function ($routes) {
    $routes->get('dashboard/stats', 'Api\Dashboard::stats');
    $routes->get('notifications', 'Api\Notification::index');
    $routes->post('notifications/read', 'Api\Notification::read');
    $routes->post('property-switch', 'Api\PropertySwitch::switch');

    $routes->get('rooms/available', 'Api\Room::available');
    $routes->get('tenants/search', 'Api\Tenant::search');
    $routes->get('rooms/(:num)/detail', 'Api\Room::detail/$1');

    // Endpoint data tabel (DataTables server-side)
    $routes->get('datatable/(:segment)', 'Api\DataTable::handle/$1');
});

// ---------------------------------------------------------------------------
// Penyajian berkas unggahan (cek hak akses, bukan URL publik langsung)
// Dilindungi filter auth (dua lapis otorisasi).
// ---------------------------------------------------------------------------
$routes->group('', ['filter' => ['auth']], static function ($routes) {
    $routes->get('files/(:segment)/(:segment)', 'File::show/$1/$2');
});
