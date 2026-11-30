<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?= view('components/page_header', [
    'title'    => 'Dashboard Admin',
    'subtitle' => 'Ringkasan seluruh properti · ' . tanggal_id(date('Y-m-d')),
    'action'   => '',
], ['saveData' => false]) ?>

<!-- Kartu ringkasan -->
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <?= view('components/stat_card', [
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" /></svg>',
        'label'      => 'Total Properti',
        'value'      => (int) $totalProperties,
        'bgClass'    => 'bg-primary-100 text-primary-700',
    ], ['saveData' => false]) ?>
    <?= view('components/stat_card', [
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" /></svg>',
        'label'      => 'Total Kamar',
        'value'      => (int) $totalRooms,
        'valueClass' => 'text-slate-800',
        'subLabel'   => 'Terisi',
        'subValue'   => (int) $filledRooms . ' kamar',
        'bgClass'    => 'bg-blue-100 text-blue-700',
    ], ['saveData' => false]) ?>
    <?= view('components/stat_card', [
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
        'label'      => 'Tingkat Okupansi',
        'value'      => $occupancy . '%',
        'bgClass'    => 'bg-emerald-100 text-emerald-700',
    ], ['saveData' => false]) ?>
    <?= view('components/stat_card', [
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>',
        'label'      => 'Total Tunggakan',
        'value'      => rupiah($overdue),
        'valueClass' => 'text-red-600',
        'bgClass'    => 'bg-red-100 text-red-700',
    ], ['saveData' => false]) ?>
</div>

<!-- Pendapatan vs pengeluaran -->
<div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="card p-5 lg:col-span-2">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-semibold text-slate-700">Pendapatan vs Pengeluaran · 12 Bulan</h2>
        </div>
        <canvas id="chart-profit" height="120"></canvas>
    </div>

    <div class="card p-5">
        <h2 class="mb-4 font-semibold text-slate-700">Keuangan Bulan Ini</h2>
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <span class="text-sm text-slate-500">Pendapatan</span>
                <span class="font-semibold text-emerald-600"><?= rupiah($income) ?></span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-sm text-slate-500">Pengeluaran</span>
                <span class="font-semibold text-red-600"><?= rupiah($expense) ?></span>
            </div>
            <div class="border-t border-slate-100 pt-4 flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-700">Laba Bersih</span>
                <span class="font-bold <?= $profit >= 0 ? 'text-emerald-600' : 'text-red-600' ?>"><?= rupiah($profit) ?></span>
            </div>
        </div>

        <h3 class="mb-3 mt-6 font-semibold text-slate-700">Peringkat Properti</h3>
        <div class="space-y-2">
            <?php foreach ($ranking as $i => $r): ?>
            <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                <span class="text-sm">
                    <span class="mr-2 font-bold <?= $i === 0 ? 'text-amber-500' : 'text-slate-400' ?>"><?= $i + 1 ?></span>
                    <span class="font-mono text-xs text-slate-500"><?= esc($r['code']) ?></span>
                    <?= esc($r['name']) ?>
                </span>
                <span class="text-sm font-semibold text-slate-700"><?= rupiah($r['income']) ?></span>
            </div>
            <?php endforeach; ?>
            <?php if ($ranking === []): ?>
            <p class="text-sm text-slate-400">Belum ada properti.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Aktivitas terbaru -->
<div class="card mt-6 p-5">
    <div class="mb-4 flex items-center justify-between">
        <h2 class="font-semibold text-slate-700">Aktivitas Terbaru</h2>
        <a href="<?= site_url('admin/logs') ?>" class="text-sm font-medium text-primary-600 hover:text-primary-700">Lihat semua</a>
    </div>
    <div class="overflow-x-auto">
        <table class="table-base">
            <thead>
                <tr>
                    <th>Waktu</th><th>Pengguna</th><th>Modul</th><th>Aksi</th><th>ID</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td class="whitespace-nowrap text-xs"><?= tanggal_id($log['created_at'], true) ?></td>
                    <td><?= esc($log['user_name'] ?? 'Sistem') ?></td>
                    <td class="capitalize"><?= esc($log['module']) ?></td>
                    <td class="font-mono text-xs"><?= esc($log['action']) ?></td>
                    <td class="text-xs"><?= $log['record_id'] ? '#' . $log['record_id'] : '-' ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if ($logs === []): ?>
                <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada aktivitas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
fetch('/api/dashboard/stats').then(r => r.json()).then(res => {
    const d = res.data;
    new Chart(document.getElementById('chart-profit'), {
        type: 'line',
        data: {
            labels: d.chart_labels,
            datasets: [
                { label: 'Pendapatan', data: d.chart_income, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.12)', fill: true, tension: .35 },
                { label: 'Pengeluaran', data: d.chart_expense, borderColor: '#ef4444', backgroundColor: 'rgba(239,68,68,.10)', fill: true, tension: .35 },
            ],
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            scales: {
                y: { ticks: { callback: v => 'Rp' + (v / 1000000).toFixed(0) + ' jt' } },
            },
        },
    });
});
</script>
<?= $this->endSection() ?>
