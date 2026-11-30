<?php
/**
 * Layout utama Portal Penghuni — Modern, Interaktif, Mobile-First.
 * Stack: Tailwind CSS + daisyUI + Alpine.js + Lucide Icons.
 * Sections: content, scripts.
 * Variabel: $title, $tenant.
 */
$u = session()->get('user') ?? [];
$db = db_connect();

if (empty($tenant)) {
    $tenant = $db->table('tenants')
        ->where('user_id', (int) ($u['id'] ?? 0))
        ->where('deleted_at', null)
        ->limit(1)
        ->get()
        ->getRowArray();
}

if (empty($tenant)): ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akun Penghuni · KosKu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="min-h-screen bg-neutral-50 flex items-center justify-center p-4">
    <div class="w-full max-w-md card shadow-xl">
        <div class="p-8 text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 text-amber-600 mb-6">
                <i data-lucide="user-x" class="h-8 w-8"></i>
            </div>
            <h1 class="text-xl font-bold text-neutral-800">Data penghuni belum tersedia</h1>
            <p class="mt-2 text-sm leading-relaxed text-neutral-500">
                Akun Anda belum terhubung dengan data penghuni di rumah kos.
                Silakan hubungi pengelola agar akun Anda segera dihubungkan.
            </p>
            <button type="button" onclick="document.getElementById('logout-form').submit()" class="mt-6 w-full btn btn-secondary">Keluar</button>
        </div>
    </div>

    <form id="logout-form" action="<?= site_url('logout') ?>" method="post" class="hidden"><?= csrf_field() ?></form>

    <?= $this->include('components/flash') ?>
</body>
</html>
<?php return; ?>
<?php endif; ?>

<?php
$property = $db->table('properties')->where('id', (int) $tenant['property_id'])->get()->getRowArray();

$contract = $db->table('contracts')
    ->where('tenant_id', (int) $tenant['id'])
    ->where('status', 'aktif')
    ->orderBy('id', 'DESC')
    ->limit(1)
    ->get()
    ->getRowArray();

if (! $contract) {
    $contract = $db->table('contracts')
        ->where('tenant_id', (int) $tenant['id'])
        ->orderBy('id', 'DESC')
        ->limit(1)
        ->get()
        ->getRowArray();
}

$room = $contract
    ? $db->table('rooms')->where('id', (int) $contract['room_id'])->get()->getRowArray()
    : null;

$unread = $db->table('notifications')
    ->where('user_id', (int) ($u['id'] ?? 0))
    ->where('is_read', 0)
    ->countAllResults();

// getPath() menyisipkan base path + index.php sehingga segmen menu bawah
// salah baca (index.php/tenant/invoices → seg[1] = 'tenant'); pakai route path.
$seg    = explode('/', trim((string) service('request')->getUri()->getRoutePath(), '/'));
$seg2   = $seg[1] ?? '';
$isHome = count($seg) <= 1;

$bottomNav = [
    ['Beranda', 'layout-dashboard', 'tenant', ''],
    ['Tagihan', 'receipt', 'tenant/invoices', 'invoices'],
    ['Bayar', 'credit-card', 'tenant/payments', 'payments'],
    ['Keluhan', 'message-circle', 'tenant/complaints', 'complaints'],
    ['Profil', 'user', 'tenant/profile', 'profile'],
];
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Beranda') ?> · KosKu</title>
    <meta name="description" content="Portal Penghuni — KosKu">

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
    function tenantApp() {
        return {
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
                        + ' onclick="window.location.href=\'' + link + '\'">'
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
      x-data="tenantApp()"
      x-on:keydown.escape="notifOpen = false; profileOpen = false">

    <div x-data="{ toastVisible: false }" x-show="toastVisible" x-cloak
         class="fixed top-4 right-4 z-50 flex flex-col gap-2 pointer-events-none"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0">
    </div>

    <div class="flex min-h-screen flex-col">

        <!-- App bar atas -->
        <header class="sticky top-0 z-20 border-b border-neutral-200 bg-white/80 backdrop-blur shadow-sm">
            <div class="flex h-14 items-center gap-2 px-3 sm:px-4">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 font-bold text-white shadow-lg">
                    <i data-lucide="building-2" class="h-5 w-5"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold text-neutral-800 leading-tight"><?= esc($property['name'] ?? 'KosKu') ?></p>
                    <p class="truncate text-xs text-neutral-500 leading-tight">
                        Kamar <?= esc($room['room_number'] ?? '-') ?> · <?= esc($tenant['full_name']) ?>
                    </p>
                </div>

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
                        <button @click="profileOpen = !profileOpen" class="flex h-11 w-11 items-center justify-center rounded-lg hover:bg-neutral-100" aria-label="Profil">
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700 shadow-sm">
                                <?= esc(strtoupper(substr($tenant['full_name'] ?? ($u['name'] ?? '?'), 0, 1))) ?>
                            </div>
                        </button>
                        <div x-show="profileOpen" x-cloak
                             class="absolute right-0 mt-2 w-56 overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-2xl z-50"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100">
                            <div class="p-3 border-b border-neutral-100 bg-neutral-50">
                                <p class="text-sm font-bold text-neutral-800 leading-tight"><?= esc($tenant['full_name']) ?></p>
                                <p class="text-xs text-neutral-500 leading-tight capitalize"><?= esc($u['role'] ?? 'penghuni') ?></p>
                            </div>
                            <a href="<?= site_url('tenant/profile') ?>" class="flex w-full items-center gap-3 px-4 py-3 text-sm text-neutral-700 hover:bg-neutral-50 border-b border-neutral-100">
                                <i data-lucide="user" class="h-4 w-4 shrink-0 text-neutral-400"></i>
                                Profil &amp; Keamanan
                            </a>
                            <a href="<?= site_url('tenant/contracts') ?>" class="flex w-full items-center gap-3 px-4 py-3 text-sm text-neutral-700 hover:bg-neutral-50 border-b border-neutral-100">
                                <i data-lucide="file-text" class="h-4 w-4 shrink-0 text-neutral-400"></i>
                                Kontrak &amp; Deposit
                            </a>
                            <button type="button" onclick="document.getElementById('logout-form').submit()" class="flex w-full items-center gap-3 px-4 py-3 text-sm text-red-600 hover:bg-red-50">
                                <i data-lucide="log-out" class="h-4 w-4 shrink-0 text-red-500"></i>
                                Keluar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Halaman -->
        <main class="flex-1 p-4 lg:p-6 pb-28">
            <?= $this->renderSection('content') ?>
        </main>

        <!-- Navigasi bawah (sentuh ≥ 44px) -->
        <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-neutral-200 bg-white shadow-[0_-4px_12px_rgba(15,23,42,.06)]">
            <div class="mx-auto grid max-w-lg grid-cols-5">
                <?php foreach ($bottomNav as [$label, $icon, $url, $activeSeg]): ?>
                    <?php $active = $activeSeg === '' ? $isHome : ($seg2 === $activeSeg || ($activeSeg === 'profile' && $seg2 === 'contracts')); ?>
                    <a href="<?= site_url($url) ?>"
                       class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 px-1 py-1.5 text-[11px] leading-tight transition
                              <?php if ($active): ?>text-indigo-600 font-semibold<?php else: ?>text-neutral-500 hover:text-neutral-700<?php endif; ?>"
                       aria-label="<?= esc($label) ?>" <?= $active ? 'aria-current="page"' : '' ?>>
                        <i data-lucide="<?= esc($icon) ?>" class="h-5 w-5"></i>
                        <span class="truncate font-medium"><?= esc($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </nav>
    </div>

    <!-- Modal Global -->
    <div id="app-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-neutral-900/60 backdrop-blur-sm" onclick="window.closeModal()"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="flex items-center justify-between border-b border-neutral-100 px-5 py-4 bg-neutral-50">
                <h3 id="modal-title" class="text-base font-bold text-neutral-800">Formulir</h3>
                <button onclick="window.closeModal()" class="flex h-9 w-9 items-center justify-center rounded-lg text-neutral-400 hover:bg-neutral-100 hover:text-neutral-600 transition">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <div class="modal-body overflow-y-auto p-5"></div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="<?= asset('assets/js/app.js') ?>"></script>
    <script>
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
        lucide.createIcons();
    </script>
    <form id="logout-form" action="<?= site_url('logout') ?>" method="post" class="hidden"><?= csrf_field() ?></form>

    <?= $this->include('components/flash') ?>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
