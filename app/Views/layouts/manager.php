<?php
/**
 * Layout utama Admin & Pengelola — Modern, Interaktif, Mobile-First.
 * Stack: Tailwind CSS + daisyUI + Alpine.js + Lucide Icons.
 * Variabel: $title, $content, opsional $pageActions.
 */
$u          = session()->get('user') ?? [];
$activeProp = session()->get('property_id');
$isAdmin    = ($u['role'] ?? '') === 'admin';

$db = db_connect();
$properties = [];
if (in_array($u['role'] ?? '', ['admin', 'pengelola'], true)) {
    $q  = $db->table('properties')->where('is_active', 1)->orderBy('name', 'ASC');
    if (! $isAdmin) {
        $ids = array_map(
            static fn ($r) => (int) $r['property_id'],
            $db->table('property_managers')->where('user_id', (int) ($u['id'] ?? 0))->get()->getResultArray()
        );
        $q->whereIn('id', $ids === [] ? [-1] : $ids);
    }
    $properties = $q->get()->getResultArray();
}

// getPath() menyisipkan base path + index.php (mis. /index.php/admin) sehingga
// pencocokan menu aktif selalu gagal — pakai route path relatif baseURL.
$uri  = '/' . trim(service('request')->getUri()->getRoutePath(), '/');
$seg  = explode('/', trim($uri, '/'));

$unread = $db->table('notifications')
    ->where('user_id', (int) ($u['id'] ?? 0))
    ->where('is_read', 0)
    ->countAllResults();

/** Menu sidebar: [label, icon, url, prefix aktif] */
// Dasbor menyesuai peran: pengelola ke /manager (bukan /admin — kena 403).
$menu = [
    ['Dashboard', 'layout-dashboard', $isAdmin ? '/admin' : '/manager', $isAdmin ? 'admin' : 'manager'],
];

if ($isAdmin) {
    $menu = [
        ['Dashboard', 'layout-dashboard', '/admin', 'admin'],
        ['Properti', 'building-2', '/admin/properties', 'admin/properties'],
        ['Pengelola', 'users', '/admin/managers', 'admin/managers'],
        ['Laporan', 'bar-chart-3', '/admin/reports/pendapatan', 'admin/reports'],
        ['Log Aktivitas', 'activity', '/admin/logs', 'admin/logs'],
        ['Pengaturan', 'settings', '/admin/settings', 'admin/settings'],
        ['Lisensi', 'key', '/admin/licenses', 'admin/licenses'],
    ];
}

$menu = array_merge($menu, [
    ['', '', '', ''],
    ['Denah Kamar', 'layout-grid', '/manager/rooms', 'manager/rooms'],
    ['Tipe & Fasilitas', 'layout', '/manager/room-types', 'manager/room-types'],
    ['Penghuni', 'user-check', '/manager/tenants', 'manager/tenants'],
    ['Kontrak', 'file-text', '/manager/contracts', 'manager/contracts'],
    ['Tagihan', 'receipt', '/manager/invoices', 'manager/invoices'],
    ['Pembayaran', 'credit-card', '/manager/payments', 'manager/payments'],
    ['Deposit', 'credit-card', '/manager/deposits', 'manager/deposits'],
    ['Pengeluaran', 'dollar-sign', '/manager/expenses', 'manager/expenses'],
    ['Meteran', 'zap', '/manager/meter-readings', 'manager/meter-readings'],
    ['Keluhan', 'message-circle', '/manager/complaints', 'manager/complaints'],
    ['Perawatan', 'tool', '/manager/maintenance', 'manager/maintenance'],
    ['Inventaris', 'package', '/manager/inventory', 'manager/inventory'],
    ['Laporan', 'bar-chart-3', '/manager/reports/pendapatan', 'manager/reports'],
]);

$isActive = static function (string $prefix) use ($uri): bool {
    if ($prefix === '') {
        return false;
    }
    return str_starts_with($uri, '/' . trim($prefix, '/'));
};
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Dashboard') ?> · KosKu</title>
    <meta name="description" content="Manajemen Rumah Kos — Admin & Pengelola">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/lucide@latest"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-dt@1.13.8/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">

    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>

    <!-- Alpine component (di script tag agar escaping HTML tidak mengganggu JS) -->
    <script>
    function managerApp() {
        return {
            sidebarOpen: false,
            notifOpen: false,
            profileOpen: false,
            unread: <?= $unread ?>,
            notifications: [],
            async init() {
                await this.fetchNotifications();
                setInterval(() => this.fetchNotifications(), 60000);
            },
            async fetchNotifications() {
                try {
                    const res = await fetch('/api/notifications', {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    if (data.status === 'success') {
                        this.notifications = data.data || [];
                        this.unread = this.notifications.filter(n => !n.is_read).length;
                        this.renderList();
                    }
                } catch (e) { console.error(e); }
            },
            async markRead(id) {
                await fetch('/api/notifications/read', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ id })
                });
                await this.fetchNotifications();
            },
            async markAllRead() {
                await fetch('/api/notifications/read', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ id: 'all' })
                });
                await this.fetchNotifications();
                this.notifOpen = false;
            },
            renderList() {
                const el = document.getElementById('notif-list');
                if (!el) return;
                if (this.notifications.length === 0) {
                    el.innerHTML = '<div class="px-4 py-3 text-xs text-neutral-500 text-center">Tidak ada notifikasi baru</div>';
                    return;
                }
                el.innerHTML = this.notifications.map(function(n) {
                    const link = n.link || '#';
                    const title = String(n.title || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    const message = String(n.message || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    return '<div class="border-b border-neutral-100 last:border-0 p-3 hover:bg-neutral-50 cursor-pointer group"'
                        + ' onclick="window.location.href=\'' + link + '\'; window.alpinePost(\'read\', ' + n.id + ')">'
                        + '<div class="flex items-start gap-3">'
                        + '<div class="flex h-8 w-8 items-center justify-center rounded-full bg-neutral-100 text-neutral-500 shrink-0">'
                        + '<i data-lucide="bell" class="h-4 w-4"></i></div>'
                        + '<div class="flex-1 min-w-0">'
                        + '<p class="text-sm text-neutral-800 leading-tight group-hover:text-indigo-600 transition">' + title + '</p>'
                        + '<p class="text-xs text-neutral-500 mt-0.5">' + message + '</p>'
                        + '</div></div></div>';
                }).join('');
                lucide.createIcons();
            },
            openModal(title, html) {
                document.getElementById('modal-title').textContent = title;
                document.getElementById('modal-body').innerHTML = html;
                document.getElementById('app-modal').classList.remove('hidden');
            },
            closeModal() {
                document.getElementById('app-modal').classList.add('hidden');
            }
        };
    }
    </script>
</head>
<body class="min-h-screen bg-neutral-50 text-neutral-900"
      x-data="managerApp()"
      x-on:keydown.escape="sidebarOpen = false; notifOpen = false; profileOpen = false">

    <!-- Toast container -->
    <div x-data="{ toastVisible: false }" x-show="toastVisible" x-cloak
         class="fixed top-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0">
    </div>

    <!-- Flash messages (setFlashdata dari controller) -->
    <?= $this->include('components/flash') ?>

    <div class="flex min-h-screen">

        <!-- Sidebar -->
        <aside id="sidebar"
               class="fixed inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-300 transform transition-transform duration-300 ease-in-out
                      lg:static lg:translate-x-0 lg:z-auto"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="flex h-16 items-center gap-3 border-b border-slate-800 px-4">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 font-bold text-white shadow-lg">
                    <i data-lucide="building-2" class="h-5 w-5"></i>
                </div>
                <span class="font-bold text-white tracking-tight">KosKu</span>
            </div>
            <nav class="overflow-y-auto p-4 space-y-1" style="height: calc(100vh - 4rem);">
                <?php foreach ($menu as [$label, $icon, $url, $prefix]): ?>
                    <?php if ($label === ''): ?>
                        <div class="my-3 border-t border-slate-800"></div>
                        <?php continue; ?>
                    <?php endif; ?>
                    <a href="<?= site_url(ltrim($url, '/')) ?>"
                       class="group flex min-h-[48px] items-center gap-3 rounded-xl px-3 py-2.5 transition-all duration-200
                              <?php if ($isActive($prefix)): ?>bg-indigo-600/10 text-indigo-300 border border-indigo-500/30<?php else: ?>text-slate-400 hover:bg-slate-800 hover:text-white<?php endif; ?>">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-800/50 shrink-0 group-hover:bg-indigo-500/10">
                            <i data-lucide="<?= esc($icon) ?>" class="h-5 w-5"></i>
                        </div>
                        <span class="font-medium text-sm leading-none"><?= esc($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="p-4 border-t border-slate-800">
                <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-800/50 border border-slate-800/30">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-500/20 text-indigo-400 shrink-0">
                        <i data-lucide="user" class="h-5 w-5"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-white leading-tight truncate"><?= esc($u['name'] ?? 'Pengguna') ?></p>
                        <p class="text-xs capitalize text-slate-400 leading-tight truncate"><?= esc($u['role'] ?? '') ?></p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Overlay sidebar (mobile) -->
        <div id="sidebar-overlay"
             class="fixed inset-0 z-30 bg-black/60 backdrop-blur-sm lg:hidden"
             x-show="sidebarOpen" x-cloak
             @click="sidebarOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"></div>

        <!-- Konten Utama -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Navbar -->
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-neutral-200 bg-white/80 backdrop-blur px-4 lg:px-6 shadow-sm">
                <button @click="sidebarOpen = !sidebarOpen" class="flex h-11 w-11 items-center justify-center rounded-lg text-neutral-600 hover:bg-neutral-100 lg:hidden" aria-label="Buka menu">
                    <i data-lucide="menu" class="h-6 w-6"></i>
                </button>

                <!-- Property switcher -->
                <?php if (count($properties) > 0): ?>
                <div class="relative ml-3">
                    <select id="property-switcher"
                            @change="window.switchProperty(this.value)"
                            class="bg-white border border-neutral-200 text-neutral-900 text-sm rounded-lg focus:ring-indigo-500 focus:border-indigo-500 block w-48 p-2.5 cursor-pointer">
                        <?php foreach ($properties as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) ($activeProp ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
                                <?= esc($p['code'] . ' — ' . $p['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="ml-auto flex items-center gap-2">
                    <!-- Notifikasi -->
                    <div class="relative">
                        <button @click="notifOpen = !notifOpen" class="relative flex h-11 w-11 items-center justify-center rounded-lg text-neutral-600 hover:bg-neutral-100" aria-label="Notifikasi">
                            <i data-lucide="bell" class="h-6 w-6"></i>
                            <span x-show="unread > 0" x-text="unread" class="absolute right-1 top-1 hidden min-w-[18px] h-[18px] rounded-full bg-red-600 px-1 text-center text-[10px] font-bold leading-[18px] text-white"></span>
                        </button>
                        <div x-show="notifOpen" x-cloak
                             class="absolute right-0 mt-2 w-80 max-w-[95vw] overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-2xl z-50"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100">
                            <div class="flex items-center justify-between border-b border-neutral-100 px-4 py-3 bg-neutral-50">
                                <span class="text-sm font-semibold text-neutral-700">Notifikasi</span>
                                <button @click="markAllRead()" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">Tandai semua</button>
                            </div>
                            <div id="notif-list" class="max-h-80 overflow-y-auto">
                                <div class="px-4 py-3 text-xs text-neutral-400 text-center animate-pulse">Memuat...</div>
                            </div>
                        </div>
                    </div>

                    <!-- Profil -->
                    <div class="relative">
                        <button @click="profileOpen = !profileOpen" class="flex items-center gap-2 rounded-lg px-2 py-2 hover:bg-neutral-100">
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700 shadow-sm">
                                <?= esc(strtoupper(substr($u['name'] ?? '?', 0, 1))) ?>
                            </div>
                            <span class="hidden text-left md:block">
                                <span class="block text-sm font-bold text-neutral-800 leading-tight"><?= esc($u['name'] ?? '') ?></span>
                                <span class="block text-xs text-neutral-500 leading-tight capitalize"><?= esc($u['role'] ?? '') ?></span>
                            </span>
                        </button>
                        <div x-show="profileOpen" x-cloak
                             class="absolute right-0 mt-2 w-48 overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-2xl z-50"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100">
                            <a href="<?= site_url('change-password') ?>" class="flex w-full items-center gap-3 px-4 py-3 text-sm text-neutral-700 hover:bg-neutral-50">
                                <i data-lucide="lock" class="h-4 w-4 shrink-0 text-neutral-400"></i>
                                Ganti kata sandi
                            </a>
                            <form id="logout-form" action="<?= site_url('logout') ?>" method="post" class="hidden"><?= csrf_field() ?></form>
                            <button type="button" onclick="document.getElementById('logout-form').submit()" class="flex w-full items-center gap-3 border-t border-neutral-100 px-4 py-3 text-sm text-red-600 hover:bg-red-50">
                                <i data-lucide="log-out" class="h-4 w-4 shrink-0 text-red-500"></i>
                                Keluar
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Halaman -->
            <main class="flex-1 p-4 lg:p-6">
                <?= $this->renderSection('content') ?>
            </main>

            <footer class="border-t border-neutral-200 px-6 py-4 text-center text-xs text-neutral-400">
                KosKu · Manajemen Rumah Kos · <?= date('Y') ?>
            </footer>
        </div>
    </div>

    <!-- Modal Global -->
    <div id="app-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 md:p-8">
        <div class="fixed inset-0 bg-neutral-900/60 backdrop-blur-sm" onclick="window.closeModal()"></div>
        <div class="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="flex items-center justify-between border-b border-neutral-100 px-6 py-4 bg-neutral-50">
                <h3 id="modal-title" class="text-base font-bold text-neutral-800">Formulir</h3>
                <button onclick="window.closeModal()" class="flex h-9 w-9 items-center justify-center rounded-lg text-neutral-400 hover:bg-neutral-100 hover:text-neutral-600 transition">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <div class="modal-body overflow-y-auto p-6"></div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="<?= asset('assets/js/app.js') ?>"></script>
    <script>
        // Bridge Alpine → global window
        window.openModal = function(title, html) {
            var el = document.querySelector('[x-data]');
            if (el && el.__x) el.__x.openModal(title, html);
        };
        window.closeModal = function() {
            var el = document.querySelector('[x-data]');
            if (el && el.__x) el.__x.closeModal();
        };
        window.alpinePost = async function(action, id) {
            var el = document.querySelector('[x-data]');
            if (el && el.__x && action === 'read') await el.__x.markRead(id);
        };
        window.switchProperty = function(pid) {
            fetch('/api/property-switch', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ property_id: pid })
            }).then(function() { location.reload(); });
        };

        lucide.createIcons();
    </script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
