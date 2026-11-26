# Blueprint Implementasi — Aplikasi Manajemen Rumah Kos v1.0

Sumber kebenaran: `Perancangan Aplikasi Manajemen Rumah Kos.md` (design doc).
Tujuan file ini: terjemah ke daftar tugas, kode kerangka (skeleton), dan kriteria terima yang siap dikerjakan developer dalam satu session.

Bahasa UI & enum: **Indonesia**. Mata uang: **IDR** (`DECIMAL(14,2)`). Zona waktu: `Asia/Jakarta`.
Semua perubahan skema hanya lewat migration. Tabel jamak huruf kecil, kolom `snake_case`.

---

## 0. Struktur Direktori Akhir (referensi)

```
C:\xampp\htdocs\kos\                      <- root project (nanti diganti dengan kos-app)
├── app/
│   ├── Config/
│   │   ├── Routes.php
│   │   ├── Filters.php
│   │   └── (Routes.php, Filters.php, Database.php, App.php...)
│   ├── Commands/
│   │   ├── BillingGenerate.php
│   │   ├── InvoiceRemind.php
│   │   ├── ContractExpire.php
│   │   ├── MaintenanceRemind.php
│   │   └── BackupDb.php
│   ├── Controllers/
│   │   ├── Auth.php
│   │   ├── Api/
│   │   │   └── Dashboard.php, Rooms.php, Invoices.php
│   │   ├── Admin/
│   │   │   ├── Dashboard.php
│   │   │   ├── Properties.php
│   │   │   ├── Managers.php
│   │   │   ├── Settings.php
│   │   │   └── Logs.php
│   │   ├── Manager/
│   │   │   ├── Dashboard.php
│   │   │   ├── RoomTypes.php
│   │   │   ├── Facilities.php
│   │   │   ├── Rooms.php
│   │   │   ├── Tenants.php
│   │   │   ├── Contracts.php
│   │   │   ├── Invoices.php
│   │   │   ├── MeterReadings.php
│   │   │   ├── Payments.php
│   │   │   ├── Deposits.php
│   │   │   ├── Expenses.php
│   │   │   ├── ExpenseCategories.php
│   │   │   ├── Complaints.php
│   │   │   ├── Maintenance.php
│   │   │   ├── Inventory.php
│   │   │   └── Reports.php
│   │   └── Tenant/
│   │       ├── Dashboard.php
│   │       ├── Invoices.php
│   │       ├── Payments.php
│   │       ├── Complaints.php
│   │       ├── Contracts.php
│   │       └── Profile.php
│   ├── Entities/        (satu per tabel)
│   ├── Filters/
│   │   ├── AuthFilter.php
│   │   ├── RoleFilter.php
│   │   └── PropertyScopeFilter.php
│   ├── Libraries/
│   │   ├── PdfExporter.php
│   │   ├── CsvExporter.php
│   │   └── FileUploader.php
│   ├── Models/          (satu per tabel)
│   ├── Services/
│   │   ├── BillingService.php
│   │   ├── PaymentService.php
│   │   ├── ContractService.php
│   │   ├── ReportService.php
│   │   └── NotificationService.php
│   └── Views/
│       ├── layouts/
│       │   ├── auth.php
│       │   ├── manager.php
│       │   └── tenant.php
│       ├── components/
│       │   ├── stat_card.php
│       │   ├── badge.php
│       │   ├── modal.php
│       │   ├── flash.php
│       │   └── datatable.php
│       ├── admin/
│       ├── manager/
│       ├── tenant/
│       └── pdf/
├── public/
│   └── assets/
│       ├── css/input.css, app.css (hasil compile)
│       ├── js/app.js
│       └── img/
├── writable/
│   └── uploads/         (bukti bayar, foto kamar, KTP, nota)
├── migrations/
└── seeds/
```

---

## 1. Setup Proyek (perintah persis)

Jalankan di `C:\xampp\htdocs\kos\` (atau pindahkan hasil ke `kos-app` nanti).

```bash
# 1. Proyek CI4
composer create-project codeigniter4/appstarter kos-app
cd kos-app
composer require dompdf/dompdf

# 2. Tailwind CSS 3
npm init -y
npm install -D tailwindcss@3

# 3. Database (XAMPP; mysql CLI tidak ada di PATH)
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE kos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Konfigurasi .env (copy dari env lalu edit)
cp env .env
# edit .env lihat bagian bawah

# 5. Migrasi + seed
php spark migrate --seed

# 6. Jalankan
php spark serve --port 8080
```

`.env` minimal:

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'
database.default.hostname = 127.0.0.1
database.default.database = kos
database.default.username = root
database.default.password =
app.appTimezone = Asia/Jakarta
```

Konversi wajib:
- Document root = folder `public/` (vhost produksi, jangan expose `app/`).
- Compile Tailwind: `npx tailwindcss -i public/assets/css/input.css -o public/assets/css/app.css --minify`.
- Ekstensi PHP wajib: `intl`, `mbstring`, `mysqlnd`, `gd`.
- `writable/uploads` harus writable oleh web server.

---

## 2. Basis Data — Migrasi & Skema

Urutan migrasi (wajib):
`users → properties → property_managers → room_types → facilities → room_type_facilities → rooms → tenants → contracts → contract_services → meter_readings → invoices → invoice_items → payments → deposits → expense_categories → expenses → complaints → complaint_updates → maintenance_records → inventory_items → inventory_movements → notifications → activity_logs → settings`

### 2.1 users
```sql
CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(30) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','pengelola','penghuni') NOT NULL,
  avatar VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2.2 properties
```sql
CREATE TABLE properties (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  address TEXT NULL,
  city VARCHAR(100) NULL,
  province VARCHAR(100) NULL,
  phone VARCHAR(30) NULL,
  total_floors INT NULL,
  invoice_due_day INT NOT NULL DEFAULT 5,
  late_fee_type ENUM('none','flat','percent') NOT NULL DEFAULT 'none',
  late_fee_value DECIMAL(14,2) NOT NULL DEFAULT 0,
  bank_info TEXT NULL,
  rules TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
);
```

### 2.3 property_managers (pivot)
```sql
CREATE TABLE property_managers (
  property_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (property_id, user_id),
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### 2.4 room_types
```sql
CREATE TABLE room_types (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  price_monthly DECIMAL(14,2) NOT NULL,
  price_yearly DECIMAL(14,2) NULL,
  size_m2 DECIMAL(6,2) NULL,
  capacity INT NOT NULL DEFAULT 1,
  deposit_default DECIMAL(14,2) NOT NULL DEFAULT 0,
  description TEXT NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE RESTRICT,
  INDEX (property_id)
);
```

### 2.5 facilities + room_type_facilities
```sql
CREATE TABLE facilities (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category ENUM('kamar','umum') NOT NULL,
  icon VARCHAR(50) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
);

CREATE TABLE room_type_facilities (
  room_type_id BIGINT UNSIGNED NOT NULL,
  facility_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (room_type_id, facility_id),
  FOREIGN KEY (room_type_id) REFERENCES room_types(id) ON DELETE CASCADE,
  FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE
);
```

### 2.6 rooms
```sql
CREATE TABLE rooms (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id BIGINT UNSIGNED NOT NULL,
  room_type_id BIGINT UNSIGNED NULL,
  room_number VARCHAR(20) NOT NULL,
  floor INT NULL,
  price_override DECIMAL(14,2) NULL,
  status ENUM('tersedia','terisi','perawatan','nonaktif') NOT NULL DEFAULT 'tersedia',
  photo VARCHAR(255) NULL,
  notes TEXT NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE RESTRICT,
  FOREIGN KEY (room_type_id) REFERENCES room_types(id) ON DELETE SET NULL,
  UNIQUE (property_id, room_number),
  INDEX (property_id, status)
);
```

### 2.7 tenants (soft delete)
```sql
CREATE TABLE tenants (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  property_id BIGINT UNSIGNED NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  nik CHAR(16) NOT NULL UNIQUE,
  gender ENUM('laki-laki','perempuan') NULL,
  birth_date DATE NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  occupation VARCHAR(100) NULL,
  institution VARCHAR(150) NULL,
  origin_address TEXT NULL,
  emergency_name VARCHAR(150) NULL,
  emergency_phone VARCHAR(30) NULL,
  emergency_relation VARCHAR(50) NULL,
  id_card_photo VARCHAR(255) NULL,
  status ENUM('calon','aktif','nonaktif') NOT NULL DEFAULT 'calon',
  deleted_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE RESTRICT,
  INDEX (property_id)
);
```

### 2.8 contracts (soft delete)
```sql
CREATE TABLE contracts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contract_number VARCHAR(30) NOT NULL UNIQUE,
  property_id BIGINT UNSIGNED NOT NULL,
  room_id BIGINT UNSIGNED NOT NULL,
  tenant_id BIGINT UNSIGNED NOT NULL,
  type ENUM('bulanan','tahunan') NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  rent_amount DECIMAL(14,2) NOT NULL,
  billing_cycle ENUM('bulanan','tahunan') NOT NULL,
  billing_day INT NOT NULL,
  deposit_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  auto_renew TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('draft','aktif','berakhir','dibatalkan') NOT NULL DEFAULT 'draft',
  terminated_at DATETIME NULL,
  termination_reason TEXT NULL,
  document_file VARCHAR(255) NULL,
  deleted_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE RESTRICT,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT,
  INDEX (property_id),
  INDEX (status, end_date)
);
```

### 2.9 contract_services
```sql
CREATE TABLE contract_services (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contract_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  is_recurring TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (contract_id) REFERENCES contracts(id) ON DELETE CASCADE
);
```

### 2.10 meter_readings
```sql
CREATE TABLE meter_readings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_id BIGINT UNSIGNED NOT NULL,
  type ENUM('listrik','air') NOT NULL,
  period_month INT NOT NULL,
  period_year INT NOT NULL,
  previous_value DECIMAL(10,2) NOT NULL,
  current_value DECIMAL(10,2) NOT NULL,
  rate DECIMAL(14,2) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  invoice_id BIGINT UNSIGNED NULL,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT,
  FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE SET NULL,
  UNIQUE (room_id, type, period_month, period_year)
);
```

### 2.11 invoices
```sql
CREATE TABLE invoices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_number VARCHAR(40) NOT NULL UNIQUE,
  property_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NOT NULL,
  tenant_id BIGINT UNSIGNED NOT NULL,
  period_month INT NOT NULL,
  period_year INT NOT NULL,
  issue_date DATE NOT NULL,
  due_date DATE NOT NULL,
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount DECIMAL(14,2) NOT NULL DEFAULT 0,
  late_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  paid_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  status ENUM('draft','terbit','sebagian','lunas','jatuh_tempo','batal') NOT NULL DEFAULT 'draft',
  source ENUM('otomatis','manual') NOT NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE RESTRICT,
  FOREIGN KEY (contract_id) REFERENCES contracts(id) ON DELETE RESTRICT,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT,
  UNIQUE (contract_id, period_month, period_year),   -- idempoten untuk source otomatis
  INDEX (property_id),
  INDEX (status, due_date)
);
```

### 2.12 invoice_items
```sql
CREATE TABLE invoice_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id BIGINT UNSIGNED NOT NULL,
  item_type ENUM('sewa','listrik','air','denda','lainnya') NOT NULL,
  description VARCHAR(150) NOT NULL,
  qty DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit_price DECIMAL(14,2) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
);
```

### 2.13 payments
```sql
CREATE TABLE payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_number VARCHAR(40) NOT NULL UNIQUE,
  invoice_id BIGINT UNSIGNED NOT NULL,
  tenant_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  method ENUM('tunai','transfer','ewallet','lainnya') NOT NULL,
  paid_at DATETIME NOT NULL,
  proof_file VARCHAR(255) NULL,
  status ENUM('menunggu','terverifikasi','ditolak') NOT NULL DEFAULT 'menunggu',
  verified_by BIGINT UNSIGNED NULL,
  verified_at DATETIME NULL,
  notes TEXT NULL,
  FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT,
  FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (invoice_id, status),
  INDEX (property_id)  -- tambah property_id untuk scoping (lihat catatan)
);
```
Catatan: tabel `payments` butuh `property_id` untuk scope pengelola. Tambah kolom `property_id BIGINT UNSIGNED NOT NULL` + FK ke `properties`.

### 2.14 deposits
```sql
CREATE TABLE deposits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contract_id BIGINT UNSIGNED NOT NULL UNIQUE,
  amount DECIMAL(14,2) NOT NULL,
  status ENUM('belum_dibayar','ditahan','dikembalikan_sebagian','dikembalikan','disita') NOT NULL DEFAULT 'belum_dibayar',
  received_at DATETIME NULL,
  deduction_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  deduction_reason TEXT NULL,
  refund_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  refunded_at DATETIME NULL,
  FOREIGN KEY (contract_id) REFERENCES contracts(id) ON DELETE RESTRICT
);
```

### 2.15 expense_categories + expenses
```sql
CREATE TABLE expense_categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
);

CREATE TABLE expenses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  expense_date DATE NOT NULL,
  description VARCHAR(150) NOT NULL,
  vendor VARCHAR(150) NULL,
  amount DECIMAL(14,2) NOT NULL,
  receipt_file VARCHAR(255) NULL,
  recorded_by BIGINT UNSIGNED NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE RESTRICT,
  FOREIGN KEY (category_id) REFERENCES expense_categories(id) ON DELETE RESTRICT,
  FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (property_id)
);
```

### 2.16 complaints + complaint_updates
```sql
CREATE TABLE complaints (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_number VARCHAR(30) NOT NULL UNIQUE,
  property_id BIGINT UNSIGNED NOT NULL,
  room_id BIGINT UNSIGNED NULL,
  tenant_id BIGINT UNSIGNED NOT NULL,
  category ENUM('fasilitas','kebersihan','keamanan','kebisingan','lainnya') NOT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  photo VARCHAR(255) NULL,
  priority ENUM('rendah','sedang','tinggi','darurat') NOT NULL DEFAULT 'sedang',
  status ENUM('baru','diproses','selesai','ditolak','ditutup') NOT NULL DEFAULT 'baru',
  assigned_to BIGINT UNSIGNED NULL,
  rating INT NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE RESTRICT,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT,
  FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (property_id),
  INDEX (status)
);

CREATE TABLE complaint_updates (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  complaint_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  status_after ENUM('baru','diproses','selesai','ditolak','ditutup') NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
);
```

### 2.17 maintenance_records
```sql
CREATE TABLE maintenance_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id BIGINT UNSIGNED NOT NULL,
  room_id BIGINT UNSIGNED NULL,
  complaint_id BIGINT UNSIGNED NULL,
  type ENUM('korektif','preventif') NOT NULL,
  scheduled_date DATE NOT NULL,
  completed_date DATETIME NULL,
  technician VARCHAR(150) NULL,
  cost DECIMAL(14,2) NOT NULL DEFAULT 0,
  expense_id BIGINT UNSIGNED NULL,
  status ENUM('terjadwal','selesai','dibatalkan') NOT NULL DEFAULT 'terjadwal',
  notes TEXT NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE RESTRICT,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL,
  FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE SET NULL,
  FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE SET NULL,
  INDEX (property_id)
);
```

### 2.18 inventory_items + inventory_movements
```sql
CREATE TABLE inventory_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id BIGINT UNSIGNED NOT NULL,
  room_id BIGINT UNSIGNED NULL,
  code VARCHAR(30) NULL,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(50) NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  unit VARCHAR(20) NOT NULL DEFAULT 'pcs',
  condition ENUM('baik','rusak_ringan','rusak_berat') NOT NULL DEFAULT 'baik',
  purchase_date DATE NULL,
  purchase_price DECIMAL(14,2) NULL,
  min_stock INT NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE RESTRICT,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL,
  INDEX (property_id)
);

CREATE TABLE inventory_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id BIGINT UNSIGNED NOT NULL,
  type ENUM('masuk','keluar','pindah','rusak','hapus') NOT NULL,
  qty INT NOT NULL,
  from_room_id BIGINT UNSIGNED NULL,
  to_room_id BIGINT UNSIGNED NULL,
  notes TEXT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT,
  FOREIGN KEY (from_room_id) REFERENCES rooms(id) ON DELETE SET NULL,
  FOREIGN KEY (to_room_id) REFERENCES rooms(id) ON DELETE SET NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
);
```

### 2.19 notifications + activity_logs + settings
```sql
CREATE TABLE notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  link VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (user_id, is_read)
);

CREATE TABLE activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  property_id BIGINT UNSIGNED NULL,
  module VARCHAR(50) NOT NULL,
  action VARCHAR(50) NOT NULL,
  record_id BIGINT UNSIGNED NULL,
  old_values JSON NULL,
  new_values JSON NULL,
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE SET NULL
);

CREATE TABLE settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id BIGINT UNSIGNED NULL,
  key VARCHAR(100) NOT NULL,
  value TEXT NOT NULL,
  UNIQUE (property_id, key),
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
);
```

---

## 3. Rute (app/Config/Routes.php)

```php
use Config\Services;
use App\Controllers\Auth;
use App\Controllers\Api\Dashboard as ApiDashboard;
use App\Controllers\Api\Rooms as ApiRooms;
use App\Controllers\Api\Invoices as ApiInvoices;
use App\Controllers\Admin\Dashboard as AdminDashboard;
use App\Controllers\Admin\Properties as AdminProperties;
use App\Controllers\Admin\Managers as AdminManagers;
use App\Controllers\Admin\Settings as AdminSettings;
use App\Controllers\Admin\Logs as AdminLogs;
use App\Controllers\Manager\Dashboard as ManagerDashboard;
use App\Controllers\Manager\RoomTypes as ManagerRoomTypes;
use App\Controllers\Manager\Facilities as ManagerFacilities;
use App\Controllers\Manager\Rooms as ManagerRooms;
use App\Controllers\Manager\Tenants as ManagerTenants;
use App\Controllers\Manager\Contracts as ManagerContracts;
use App\Controllers\Manager\Invoices as ManagerInvoices;
use App\Controllers\Manager\MeterReadings as ManagerMeterReadings;
use App\Controllers\Manager\Payments as ManagerPayments;
use App\Controllers\Manager\Deposits as ManagerDeposits;
use App\Controllers\Manager\Expenses as ManagerExpenses;
use App\Controllers\Manager\ExpenseCategories as ManagerExpenseCategories;
use App\Controllers\Manager\Complaints as ManagerComplaints;
use App\Controllers\Manager\Maintenance as ManagerMaintenance;
use App\Controllers\Manager\Inventory as ManagerInventory;
use App\Controllers\Manager\Reports as ManagerReports;
use App\Controllers\Tenant\Dashboard as TenantDashboard;
use App\Controllers\Tenant\Invoices as TenantInvoices;
use App\Controllers\Tenant\Payments as TenantPayments;
use App\Controllers\Tenant\Complaints as TenantComplaints;
use App\Controllers\Tenant\Contracts as TenantContracts;
use App\Controllers\Tenant\Profile as TenantProfile;

$routes = Services::routes();

// --- Publik ---
$routes->get('/', 'Auth::login');
$routes->post('/login', 'Auth::login');
$routes->get('/forgot-password', 'Auth::forgotPassword');
$routes->post('/forgot-password', 'Auth::forgotPassword');
$routes->get('/logout', 'Auth::logout');

// --- Admin (semua properti) ---
$routes->group('admin', ['filter' => 'auth,role:admin'], function ($routes) {
    $routes->get('dashboard', AdminDashboard::class . '::index');
    $routes->resource('properties', AdminProperties::class);
    $routes->resource('managers', AdminManagers::class);
    $routes->get('settings', AdminSettings::class . '::index');
    $routes->post('settings', AdminSettings::class . '::update');
    $routes->get('logs', AdminLogs::class . '::index');
});

// --- Manager (scope properti) ---
$routes->group('manager', ['filter' => 'auth,role:admin,pengelola,property.scope'], function ($routes) {
    $routes->get('dashboard', ManagerDashboard::class . '::index');
    $routes->resource('room-types', ManagerRoomTypes::class);
    $routes->resource('facilities', ManagerFacilities::class);
    $routes->resource('rooms', ManagerRooms::class);
    $routes->post('rooms/bulk', ManagerRooms::class . '::bulk');
    $routes->resource('tenants', ManagerTenants::class);
    $routes->post('tenants/(:num)/account', ManagerTenants::class . '::account/$1');
    $routes->resource('contracts', ManagerContracts::class);
    $routes->post('contracts/(:num)/renew', ManagerContracts::class . '::renew/$1');
    $routes->post('contracts/(:num)/terminate', ManagerContracts::class . '::terminate/$1');
    $routes->post('contracts/(:num)/move', ManagerContracts::class . '::move/$1');
    $routes->get('contracts/(:num)/pdf', ManagerContracts::class . '::pdf/$1');
    $routes->resource('invoices', ManagerInvoices::class);
    $routes->post('invoices/generate', ManagerInvoices::class . '::generateManual');
    $routes->get('invoices/(:num)/pdf', ManagerInvoices::class . '::pdf/$1');
    $routes->resource('meter-readings', ManagerMeterReadings::class);
    $routes->resource('payments', ManagerPayments::class);
    $routes->post('payments/(:num)/verify', ManagerPayments::class . '::verify/$1');
    $routes->post('payments/(:num)/reject', ManagerPayments::class . '::reject/$1');
    $routes->get('deposits', ManagerDeposits::class . '::index');
    $routes->post('deposits/(:num)/receive', ManagerDeposits::class . '::receive/$1');
    $routes->post('deposits/(:num)/refund', ManagerDeposits::class . '::refund/$1');
    $routes->resource('expenses', ManagerExpenses::class);
    $routes->resource('expense-categories', ManagerExpenseCategories::class);
    $routes->resource('complaints', ManagerComplaints::class);
    $routes->post('complaints/(:num)/update', ManagerComplaints::class . '::updateStatus/$1');
    $routes->resource('maintenance', ManagerMaintenance::class);
    $routes->resource('inventory', ManagerInventory::class);
    $routes->post('inventory/(:num)/move', ManagerInventory::class . '::move/$1');
    $routes->get('reports/(:segment)', ManagerReports::class . '::index/$1');
    $routes->get('reports/(:segment)/export/(pdf|csv)', ManagerReports::class . '::export/$1/$2');
});

// --- Tenant ---
$routes->group('tenant', ['filter' => 'auth,role:penghuni'], function ($routes) {
    $routes->get('dashboard', TenantDashboard::class . '::index');
    $routes->resource('invoices', TenantInvoices::class, ['only' => ['index', 'show']]);
    $routes->get('invoices/(:num)/pdf', TenantInvoices::class . '::pdf/$1');
    $routes->resource('payments', TenantPayments::class, ['only' => ['index', 'create', 'store']]);
    $routes->resource('complaints', TenantComplaints::class);
    $routes->resource('contracts', TenantContracts::class, ['only' => ['index', 'show']]);
    $routes->resource('profile', TenantProfile::class, ['only' => ['edit', 'update']]);
});

// --- API AJAX ---
$routes->group('api', ['filter' => 'auth'], function ($routes) {
    $routes->get('dashboard/stats', ApiDashboard::class . '::stats');
    $routes->get('rooms/available', ApiRooms::class . '::available');
    $routes->get('invoices/datatable', ApiInvoices::class . '::datatable');
});
```

---

## 4. Filter Otorisasi (dua lapis)

### 4.1 AuthFilter
Cek session `user_id`. Jika tidak ada → redirect `/login` (atau 401 untuk AJAX).

### 4.2 RoleFilter
Ambil role dari session. Cocok dengan daftar role yang diizinkan route. Jika tidak cocok → 403.

### 4.3 PropertyScopeFilter (khusus pengelola)
- Ambil `property_id` dari input (POST/query/segment URL).
- Cek apakah `user_id` login terdaftar di `property_managers` untuk `property_id` itu.
- Jika tidak → 403 (IDOR dicegah).
- Untuk pengelola yang dikelola banyak properti, tambahkan property switcher di layout; simpan `active_property_id` di session, default ke properti pertama yang diassign.

---

## 5. Controllers — Tanggung Jawab & Method

Aturan: logika bisnis ada di **Services**, controller hanya menangani request/response, validasi input, dan panggil service. Respons AJAX selalu envelope `{status, message, data, errors}`.

### 5.1 Auth (publik)
- `index()` — tampilkan form login.
- `login()` — POST, verifikasi email+password, set session (id, name, email, role, avatar), redirect berdasarkan role (`/admin`, `/manager`, `/tenant`), update `last_login_at`. Wajib ganti password login pertama (admin).
- `logout()` — hapus session, redirect `/login`.
- `forgotPassword()` — placeholder (email reset, bisa di-defer).

### 5.2 Admin
- `Dashboard::index` — ringkasan semua properti (jumlah properti, kamar, penghuni aktif, pendapatan bulan ini).
- `Properties` — CRUD properti.
- `Managers` — CRUD akun pengelola + penugasan properti (pivot `property_managers`).
- `Settings` — pengaturan global (`invoice_due_day`, denda, format nomor dokumen).
- `Logs` — lihat `activity_logs`.

### 5.3 Manager (semua dengan `property.scope`)
- `RoomTypes`, `Facilities` — CRUD.
- `Rooms` — CRUD, `bulk` (tambah massal), denah grid per lantai.
- `Tenants` — CRUD, validasi NIK 16 digit, unggah KTP maks 2 MB, `account` (buat akun portal `user` dengan role `penghuni`, link ke tenant).
- `Contracts` — wizard 3 langkah, `renew`, `terminate`, `move`, `pdf`.
- `Invoices` — CRUD manual, `generateManual` (tagihan satu kontrak), `pdf`.
- `MeterReadings` — input pembacaan listrik/air.
- `Payments` — CRUD, `verify` (terverifikasi → update `paid_amount` invoice + status), `reject` (alasan wajib).
- `Deposits` — `receive` (terima deposit), `refund` (potongan + refund, PDF berita acara).
- `Expenses`, `ExpenseCategories` — CRUD pengeluaran.
- `Complaints` — CRUD, `updateStatus` (ganti status + catat ke `complaint_updates`).
- `Maintenance` — CRUD perawatan korektif/preventif.
- `Inventory` — CRUD, `move` (mutasi antar kamar).
- `Reports` — 10 laporan + export pdf/csv.

### 5.4 Tenant
- `Dashboard` — ringkasan miliknya (tagihan lunas/menunggu, kontrak aktif, keluhan).
- `Invoices` — lihat tagihan miliknya, `pdf`.
- `Payments` — buat pembayaran + unggah bukti transfer.
- `Complaints` — buat keluhan (foto + deskripsi), lihat status.
- `Contracts` — lihat kontrak & deposit miliknya.
- `Profile` — edit profil.

### 5.5 API AJAX
- `Dashboard::stats` — data grafik Chart.js.
- `Rooms::available` — kamar `tersedia` per properti (untuk dropdown kontrak).
- `Invoices::datatable` — DataTables server-side.

---

## 6. Services — Logika Bisnis (inti)

### 6.1 BillingService (`spark billing:generate`)
```
1. Ambil kontrak dengan status 'aktif' dan billing_day = hari ini (Asia/Jakarta).
2. Untuk setiap kontrak:
   a. Cek apakah invoice sudah ada untuk (contract_id, period_month, period_year).
      Jika ada → skip, catat ke log.
   b. Hitung periode tagihan dari start_date + billing_cycle.
   c. Buat invoice: subtotal = rent_amount + sum(contract_services recurring) + meter_readings belum ditagih (listrik/air).
      discount = 0, late_fee = 0, total = subtotal - discount + late_fee.
      due_date = issue_date + invoice_due_day properti.
      status = 'terbit', source = 'otomatis'.
   d. Buat invoice_items (sewa, listrik, air, denda, lainnya).
   e. Tandai meter_readings terkait dengan invoice_id.
   f. Kirim notifikasi ke tenant.
3. Catat ringkasan (created, skipped, failed) ke activity_logs.
4. Idempoten: aman dijalankan ulang (UNIQUE contract_id + periode).
```

### 6.2 PaymentService
```
verify(payment_id):
  dalam transaksi DB:
  - ubah payment status → 'terverifikasi', verified_by, verified_at.
  - tambah payment.amount ke invoice.paid_amount.
  - jika paid_amount >= invoice.total → invoice status = 'lunas'
    else if paid_amount > 0 → 'sebagian'
    else → 'terbit'
  - catat activity_logs
  - kirim notifikasi ke tenant
  - generate kuitansi PDF (simpan, sertakan link)

reject(payment_id, alasan):
  - ubah payment status → 'ditolak', catat alasan.
  - notifikasi ke tenant + alasan penolakan.
  - catat activity_logs
```

### 6.3 ContractService
```
create(wizard):
  validasi: kamar status 'tersedia', tidak ada kontrak aktif yang tumpang tindih periode.
  dalam transaksi:
  - buat tenant (status 'calon'→'aktif' saat pertama pembayaran).
  - buat contract status 'draft', nomor KTR/{YYYY}/{MM}/{SEQ}.
  - buat deposit record status 'belum_dibayar'.
  - buat invoice pertama (deposit + sewa pertama).
  
activateAfterFirstPayment(contract_id):
  - contract status → 'aktif'.
  - room status → 'terisi'.
  - deposit status → 'ditahan'.

renew(contract_id):
  - tutup kontrak lama (status 'berakhir').
  - buat kontrak baru mulai end_date + 1 hari.
  - deposit pindah ke kontrak baru.

terminate(contract_id, alasan):
  - status → 'dibatalkan', terminated_at, alasan.

move(contract_id, room_id_baru):
  - tutup kontrak lama, buat baru di kamar baru.
  - deposit pindah.
  - kamar lama → 'tersedia', kamar baru → 'terisi'.
```

### 6.4 DepositService (check-out)
```
checkout(contract_id, potongan, alasan):
  dalam transaksi:
  - hitung tunggakan = sum(invoice belums lunas) dari kontrak.
  - total potongan = potongan kerusakan + tunggakan.
  - refund_amount = deposit.amount - total potongan.
  - deposit status:
      refund_amount == amount → 'dikembalikan'
      refund_amount > 0 && refund_amount < amount → 'dikembalikan_sebagian'
      refund_amount == 0 → 'disita'
  - contract status → 'berakhir'.
  - room status → 'tersedia'.
  - buat berita acara PDF.
  - catat activity_logs.
```

### 6.5 ReportService
- Pendapatan basis kas (pembayaran terverifikasi), opsi akrual (basis tagihan).
- Okupansi = kamar `terisi` / total kamar aktif × 100%.
- Aging tunggakan: 0–30 / 31–60 / >60 hari dari due_date.
- Laba rugi, arus kas, deposit, keluhan & perawatan, inventaris.
- Filter properti + periode.

### 6.6 NotificationService
- In-app (tabel `notifications`) + polling AJAX 60 detik.
- Email untuk invoice, verifikasi pembayaran, pengingat, status keluhan.
- WhatsApp click-to-chat manual (opsional, tanpa API v1).

---

## 7. Libraries

### 7.1 PdfExporter (Dompdf)
- Ukuran Kertas A4, header dengan kop properti.
- Digunakan untuk: invoice PDF, kuitansi PDF, laporan PDF, berita acara check-out PDF.
- Method: `render($view, $data, $filename)` → download/intern.

### 7.2 CsvExporter
- Pemisah titik koma (`;`).
- UTF-8 BOM di awal file (agar benar di Excel Indonesia).
- Ekspor besar pakai streaming (query per batch, tidak muat semua ke memori).
- Method: `export($headers, $rows, $filename)`.

### 7.3 FileUploader
- Tujuan: `writable/uploads/{module}/` (bukti_bayar, foto_kamar, ktp, nota).
- Tidak disajikan dengan URL publik; melalui controller `Uploads::show` yang cek hak akses (property_id / tenant_id).
- Validasi: tipe file, maks 2 MB (KTP), rename aman, simpan path relatif ke DB.

---

## 8. Commands Spark (cron harian)

Semua di `app/Commands/`, extend `CodeIgniter\CLI\BaseCommand`.

| Command | Jadwal | Fungsi |
|---------|--------|--------|
| `contract:expire` | 00:30 | Akhiri kontrak lewat `end_date`; pengingat H-30 dan H-7 ke tenant. |
| `billing:generate` | 01:00 | Terbitkan tagihan otomatis (idempoten). |
| `backup:db` | 02:00 | Cadangan database (mysqldump ke writable/backups). |
| `maintenance:remind` | 07:00 | Pengingat perawatan preventif yang jadwalnya mendekati. |
| `invoice:remind` | 08:00 | Pengingat H-3 dan H+1 sebelum/jatuh tempo; ubah status `jatuh_tempo`; tambah denda sesuai `late_fee_type`. |

Cron server (produksi Linux):
```
* * * * * cd /var/www/kosku && php spark schedule:run >> /dev/null 2>&1
```
Lokal XAMPP Windows: jalankan manual atau lewat Task Scheduler.

---

## 9. Views — Layout & Komponen

### 9.1 Layouts
- `layouts/auth.php` — login / lupa sandi (tanpa sidebar).
- `layouts/manager.php` — admin & pengelola: sidebar + navbar, property switcher (pengelola), notifikasi lonceng.
- `layouts/tenant.php` — mobile first: navigasi bawah, header minimal.

### 9.2 Komponen reusable
- `components/stat_card.php` — kartu angka (pendapatan, okupansi, dll).
- `components/badge.php` — badge status dengan warna aturan:
  - hijau = lunas / tersedia
  - kuning = sebagian / perawatan
  - merah = menunggak / darurat
  - biru = terisi / diproses
  - abu = nonaktif
- `components/modal.php` — modal form yang dimuat via AJAX.
- `components/flash.php` — toast SweetAlert2.
- `components/datatable.php` — inisialisasi DataTables server-side.

### 9.3 Warna & tipografi
- Primary: indigo. Sukses: hijau. Peringatan: kuning. Bahaya: merah. Netral: abu.
- Font: Inter. Breakpoint Tailwind standar. Target sentuh ≥ 44px.

---

## 10. Alur Bisnis Detail (implementasi)

### 10.1 Kontrak Baru (wizard 3 langkah)
1. **Langkah 1 — Penghuni:** pilih/create penghuni. Validasi NIK 16 digit, uniq per properti. Unggah KTP maks 2 MB. Jika belum punya akun portal, opsi buat akun (user role `penghuni`).
2. **Langkah 2 — Kamar & Jenis:** pilih kamar status `tersedia` saja (API `/api/rooms/available`). Pilih tipe kamar (menentukan harga), atau override harga kamar. Pilih siklus `bulanan`/`tahunan`, tanggal penagihan.
3. **Langkah 3 — Ringkasan Biaya:** sewa, biaya tetap (contract_services), deposit default dari tipe kamar, tanggal mulai/berakhir. Simpan status `draft`.
4. Setelah pembayaran pertama terverifikasi → kontrakt `aktif`, kamar `terisi`, deposit `ditahan`.

### 10.2 Tagihan Otomatis (idempoten)
Lihat `BillingService`. UNIQUE(contract_id, period_month, period_year) mencegah duplikasi. Cron pukul 01:00.

### 10.3 Pembayaran & Verifikasi
- Penghuni unggah bukti transfer → payment `menunggu`.
- Tunai input pengelola → langsung `terverifikasi`.
- Pengelola verifikasi → update `paid_amount` invoice. `< total` → `sebagian`, `≥ total` → `lunas`.
- Ditolak → notifikasi + alasan.
- Kuitansi PDF otomatis setelah terverifikasi.

### 10.4 Check-out & Deposit
Dari halaman kontrak, tampilkan tunggakan, inventaris kamar, deposit. Pengelola isi potongan + alasan. Sistem tutup kontrak, selesaikan deposit, kamar → `tersedia`, berita acara PDF.

### 10.5 Keluhan & Perawatan
Penghuni buat keluhan → nomor tiket `TKT-{SEQ}` otomatis → status `baru`. Pengelola assign & ubah prioritas → `diproses`. Opsional buat `maintenance_record` + biaya masuk `expenses`. Selesai → penghuni beri rating → `ditutup`. Setiap perubahan status catat `complaint_updates`. Darurat = peringatan merah dashboard.

---

## 11. Laporan (10 laporan) & Ekspor

| # | Laporan | Filter | Export |
|---|---------|--------|--------|
| 1 | Pendapatan sewa | properti + periode | pdf/csv |
| 2 | Tunggakan (aging 0–30/31–60/>60) | properti + status | pdf/csv |
| 3 | Pembayaran | properti + periode + metode | pdf/csv |
| 4 | Pengeluaran | properti + periode + kategori | pdf/csv |
| 5 | Laba rugi | properti + periode | pdf/csv |
| 6 | Arus kas | properti + periode | pdf/csv |
| 7 | Okupansi | properti | pdf/csv |
| 8 | Deposit | properti + status | pdf/csv |
| 9 | Keluhan & perawatan | properti + status + prioritas | pdf/csv |
| 10 | Inventaris | properti + kondisi + stok minimum | pdf/csv |

PDF: Dompdf, A4, berkop properti. CSV: `;` pemisah + UTF-8 BOM. Ekspor besar pakai streaming.

---

## 12. Keamanan & Integritas (non-nego)

1. **Otorisasi dua lapis:** route filter + model scoping by `property_id` / `tenant_id`.
2. **IDOR dicegah:** `PropertyScopeFilter` cek `property_managers` sebelum aksi pengelola.
3. **Soft delete:** `tenants`, `contracts` (`deleted_at`). Data keuangan tidak boleh dihapus.
4. **FK `ON DELETE RESTRICT`** untuk data keuangan (invoices, payments, deposits, expenses).
5. **Transaksi DB:** pembayaran, check-out, refund deposit.
6. **Activity log:** aksi signifikan dicatat ke `activity_logs` (user, module, action, old/new values JSON, IP).
7. **Uploads:** tidak ada URL public. Served lewat controller yang cek hak akses.
8. **CSRF:** CI4 CSRF aktif; AJAX set token via `$.ajaxSetup`.
9. **Validasi input:** NIK 16 digit, file maks 2 MB, DECIMAL(14,2) untuk uang.

---

## 13. Checklist per Fase (dari design doc)

- [ ] **F1 Fondasi:** proyek + Tailwind + DB; migration & seed; layout & komponen; AuthController; AuthFilter, RoleFilter, PropertyScopeFilter; halaman 403.
- [ ] **F2 Master data:** CRUD properti; akun pengelola + penugasan; tipe kamar + fasilitas; kamar (+ bulk, denah grid); penghuni (NIK 16 digit, KTP 2 MB) + akun portal.
- [ ] **F3 Kontrak & tagihan:** wizard 3 langkah; contract_services; meteran; tagihan manual; `billing:generate`, `invoice:remind`, `contract:expire` + cron; invoice PDF.
- [ ] **F4 Pembayaran & keuangan:** form pembayaran; antrean verifikasi (terima/tolak + alasan); kuitansi PDF; deposit (terima, potongan, refund, PDF); CRUD pengeluaran + kategori.
- [ ] **F5 Operasional:** keluhan + timeline `complaint_updates`; perawatan korektif/preventif; inventaris + mutasi; check-out (berita acara PDF).
- [ ] **F6 Dashboard & laporan:** dashboard admin & pengelola; `maintenance:remind`, `backup:db`; 10 laporan + ekspor.
- [ ] **F7 Portal penghuni:** beranda, tagihan & bayar, keluhan, kontrak & deposit, profil — mobile first.
- [ ] **F8 Uji & rilis:** skenario kritis; `composer install --no-dev`; `php spark migrate`; compile aset; bersihkan cache; pasang cron; HTTPS wajib.

### Skenario uji kritis (wajib lulus)
1. `billing:generate` 2× → tidak ada tagihan ganda.
2. Pembayaran sebagian lalu pelunasan → `sebagian` → `lunas` benar.
3. Kontrak tumpang tindih periode ditolak.
4. Refund deposit dengan potongan → angka tepat.
5. Pengelola tidak bisa buka data properti lain via ubah ID URL.
6. CSV ekspor terbuka benar di Excel Indonesia.

---

## 14. Seeder Awal

- 1 akun Admin (wajib ganti sandi login pertama).
- Fasilitas: AC, kipas angin, kamar mandi dalam/luar, kasur, lemari, meja belajar, WiFi, water heater, dapur bersama, parkir motor/mobil, CCTV, laundry.
- Kategori pengeluaran: listrik, air, internet, gaji dan upah, kebersihan, perbaikan dan perawatan, perlengkapan, pajak dan retribusi, lain-lain.
- Kategori keluhan: fasilitas, kebersihan, keamanan, kebisingan, lainnya.
- Kategori inventaris: furnitur, elektronik, perlengkapan kebersihan, perlengkapan kamar mandi, lainnya.
- Settings: `invoice_due_day` 5, denda nonaktif, format nomor dokumen.

---

## 15. Estimasi & Urutan Pengerjaan (1 developer)

| Fase | Estimasi | Fokus utama |
|------|----------|-------------|
| F1 Fondasi | 3–4 hari | Setup, auth, filter, layout, seed |
| F2 Master data | 4–5 hari | CRUD properti, kamar, tenant, fasilitas |
| F3 Kontrak & tagihan | 5–6 hari | Wizard, billing service, cron, invoice PDF |
| F4 Pembayaran & keuangan | 4–5 hari | Verifikasi, deposit, kuitansi, pengeluaran |
| F5 Operasional | 4–5 hari | Keluhan, perawatan, inventaris, check-out |
| F6 Dashboard & laporan | 4–5 hari | Grafik, 10 laporan, ekspor |
| F7 Portal penghuni | 3–4 hari | Mobile first, tagihan, bayar, keluhan, profil |
| F8 Uji & rilis | 2–3 hari | Skenario kritis, UAT, deploy |
| **Total** | **~29–37 hari** | |

---

## 16. Langkah Langsung Pertama (Session ini)

1. Baca design doc (selesai).
2. Buat proyek CI4 + instal dompdf + tailwind.
3. Buat database `kos` dan konfigurasi `.env`.
4. Buat migration `users` dan seeder admin pertama.
5. Uji `php spark migrate --seed` dan login admin di `http://localhost:8080/`.

Blueprint ini siap dieksekusi. Apakah Anda ingin saya lanjutkan dengan **membuat migration & model pertama** (tabel `users`, `properties`, `property_managers`), atau ingin menyesuaikan scope modul mana yang dikerjakan duluan?
