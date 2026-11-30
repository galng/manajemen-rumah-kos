<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?php $propName = $property['name'] ?? 'Properti Anda'; $propCode = $property['code'] ?? '-'; ?>

<?= view('components/page_header', [
    'title'    => 'Dashboard Pengelola',
    // page_header men-escape subtitle → kirim teks polos, bukan HTML
    'subtitle' => 'Ringkasan ' . $propName . ' (' . $propCode . ') · ' . tanggal_id(date('Y-m-d')),
    'action'   => '',
], ['saveData' => false]) ?>

<!-- Kartu ringkasan -->
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <?= view('components/stat_card', [
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" /></svg>',
        'label'      => 'Total Kamar Aktif',
        'value'      => (int) $activeRooms,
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
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
        'label'      => 'Pendapatan Bulan Ini',
        'value'      => rupiah($income),
        'valueClass' => 'text-emerald-600',
        'bgClass'    => 'bg-emerald-100 text-emerald-700',
    ], ['saveData' => false]) ?>
    <?= view('components/stat_card', [
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.625c0-.621.504-1.125 1.125-1.125h1.5c.621 0 1.125.504 1.125 1.125v1.875c0 .621-.504 1.125-1.125 1.125h-1.5A1.125 1.125 0 013.375 10.5v-1.875zM3.375 8.25h17.25c.621 0 1.125-.504 1.125-1.125V6.375c0-1.14-.926-2.063-2.063-2.063h-1.5A2.063 2.063 0 0017.25 4.312v-.187c0-.621-.504-1.125-1.125-1.125h-1.5a1.125 1.125 0 00-1.125 1.125v.187c0 1.14-.926 2.063-2.063 2.063h-.375M3.375 15.75c1.14 0 2.063.926 2.063 2.063 0 1.139-.926 2.062-2.063 2.062H2.25c-.621 0-1.125-.504-1.125-1.125 0-1.14.926-2.063 2.063-2.063h1.125zM20.625 8.25h-1.5A1.125 1.125 0 0118 7.125V5.25a1.125 1.125 0 00-1.125-1.125h-1.5A1.125 1.125 0 0014.25 5.25v1.875c0 .621.504 1.125 1.125 1.125h1.5M20.625 15.75h-1.5a1.125 1.125 0 00-1.125-1.125v1.875c0 .621.504 1.125 1.125 1.125h1.5a1.125 1.125 0 001.125-1.125v-1.875a1.125 1.125 0 00-1.125-1.125z" /></svg>',
        'label'      => 'Pengeluaran Bulan Ini',
        'value'      => rupiah($expense),
        'valueClass' => 'text-red-600',
        'bgClass'    => 'bg-red-100 text-red-700',
    ], ['saveData' => false]) ?>
    <?= view('components/stat_card', [
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>',
        'label'      => 'Total Tunggakan',
        'value'      => rupiah($overdue),
        'valueClass' => 'text-red-600',
        'bgClass'    => 'bg-red-100 text-red-700',
    ], ['saveData' => false]) ?>
    <?= view('components/stat_card', [
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12h-3.75m0 3.75h7.5m-7.5-3.75h18" /></svg>',
        'label'      => 'Pembayaran Menunggu',
        'value'      => (int) $pendingPayments,
        'valueClass' => 'text-slate-800',
        'subLabel'   => 'diproses',
        'bgClass'    => 'bg-amber-100 text-amber-700',
    ], ['saveData' => false]) ?>
    <?= view('components/stat_card', [
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.76 9.76 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" /></svg>',
        'label'      => 'Keluhan Baru',
        'value'      => (int) $newComplaints,
        'bgClass'    => 'bg-blue-100 text-blue-700',
    ], ['saveData' => false]) ?>
    <?= view('components/stat_card', [
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
        'label'      => 'Keluhan Darurat',
        'value'      => (int) $emergencyComplaints,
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
            <div class="border-t border-slate-100 pt-4 flex items-center justify-between">
                <span class="text-sm text-slate-500">Tunggakan</span>
                <span class="font-semibold text-red-600"><?= rupiah($overdue) ?></span>
            </div>
        </div>

        <h3 class="mb-3 mt-6 font-semibold text-slate-700">Okupansi Properti</h3>
        <div class="rounded-lg bg-slate-50 px-3 py-2">
            <div class="flex items-center justify-between">
                <span class="text-sm">
                    <span class="font-mono text-xs text-slate-500"><?= esc($propCode) ?></span>
                    <?= esc($propName) ?>
                </span>
                <span class="text-sm font-semibold text-slate-700"><?= $occupancy ?>%</span>
            </div>
            <div class="mt-2 h-2 w-full rounded-full bg-slate-200">
                <div class="h-2 rounded-full bg-primary-600" style="width: <?= (float) $occupancy ?>%"></div>
            </div>
            <p class="mt-2 text-xs text-slate-500"><?= (int) $filledRooms ?> dari <?= (int) $activeRooms ?> kamar terisi</p>
        </div>
    </div>
</div>

<!-- Kontrak, keluhan prioritas, perawatan -->
<div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
    <!-- Kontrak mau berakhir -->
    <div class="card p-5">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-semibold text-slate-700">Kontrak Berakhir ≤ 30 Hari</h2>
            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700"><?= count($expiringContracts) ?></span>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base w-full">
                <thead>
                    <tr><th>Penghuni</th><th>Kamar</th><th>Selesai</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($expiringContracts as $c): ?>
                    <tr>
                        <td><?= esc($c['full_name']) ?></td>
                        <td class="font-mono text-xs"><?= esc($c['room_number']) ?></td>
                        <td class="whitespace-nowrap text-xs <?= strtotime($c['end_date']) <= strtotime('+7 days') ? 'font-semibold text-red-600' : '' ?>">
                            <?= tanggal_id($c['end_date']) ?>
                        </td>
                    </tr>
                    <?php endforeach ?>
                    <?php if ($expiringContracts === []): ?>
                    <tr><td colspan="3" class="py-6 text-center text-sm text-slate-400">Tidak ada kontrak yang mau berakhir.</td></tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Keluhan prioritas -->
    <div class="card p-5">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-semibold text-slate-700">Keluhan Prioritas</h2>
            <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700"><?= count($priorityComplaints) ?></span>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base w-full">
                <thead>
                    <tr><th>Tiket</th><th>Judul</th><th>Prioritas</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($priorityComplaints as $cm): ?>
                    <tr>
                        <td class="font-mono text-xs"><?= esc($cm['ticket_number']) ?></td>
                        <td>
                            <?= esc($cm['title']) ?>
                            <span class="block text-xs text-slate-400"><?= esc($cm['room_number'] ?? '-') ?> · <?= esc($cm['full_name']) ?></span>
                        </td>
                        <td><?= badge('priority', $cm['priority']) ?></td>
                        <td><?= badge('complaint', $cm['status']) ?></td>
                    </tr>
                    <?php endforeach ?>
                    <?php if ($priorityComplaints === []): ?>
                    <tr><td colspan="4" class="py-6 text-center text-sm text-slate-400">Tidak ada keluhan prioritas.</td></tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Perawatan terdekat -->
    <div class="card p-5">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-semibold text-slate-700">Perawatan Terdekat · 14 Hari</h2>
            <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700"><?= count($maintenance) ?></span>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base w-full">
                <thead>
                    <tr><th>Tanggal</th><th>Judul</th><th>Teknisi</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($maintenance as $m): ?>
                    <tr>
                        <td class="whitespace-nowrap text-xs <?= $m['scheduled_date'] < date('Y-m-d') ? 'font-semibold text-red-600' : '' ?>">
                            <?= tanggal_id($m['scheduled_date']) ?>
                        </td>
                        <td><?= esc($m['title'] ?? '-') ?></td>
                        <td class="text-xs"><?= esc($m['technician'] ?? '-') ?></td>
                        <td class="capitalize text-xs"><?= esc(str_replace('_', ' ', $m['status'])) ?></td>
                    </tr>
                    <?php endforeach ?>
                    <?php if ($maintenance === []): ?>
                    <tr><td colspan="4" class="py-6 text-center text-sm text-slate-400">Tidak ada perawatan terjadwal.</td></tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Aktivitas terbaru -->
<div class="card mt-6 p-5">
    <div class="mb-4 flex items-center justify-between">
        <h2 class="font-semibold text-slate-700">Aktivitas Terbaru</h2>
        <span class="text-sm text-slate-400">Properti <?= esc($propCode) ?></span>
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
                <?php endforeach ?>
                <?php if ($logs === []): ?>
                <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada aktivitas.</td></tr>
                <?php endif ?>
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
