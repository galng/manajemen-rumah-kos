<?= $this->extend('layouts/tenant') ?>
<?= $this->section('content') ?>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-lg font-bold text-slate-800">Keluhan</h1>
        <p class="text-sm text-slate-500">Laporan keluhan dan status penanganan.</p>
    </div>
    <a href="/tenant/complaints/create" class="btn-primary">+ Buat Keluhan</a>
</div>

<?php if ($complaints === []): ?>
    <div class="card p-8 text-center">
        <p class="text-sm text-slate-500 italic">Belum ada keluhan.</p>
    </div>
<?php else: ?>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto p-4">
            <table class="table-base w-full">
                <thead>
                    <tr>
                        <th>Tiket</th>
                        <th class="text-left">Judul</th>
                        <th>Kategori</th>
                        <th class="text-center">Prioritas</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Dibuat</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($complaints as $c): ?>
                    <tr>
                        <td class="font-mono text-xs"><?= esc($c['ticket_number']) ?></td>
                        <td class="text-sm font-medium"><?= esc($c['title']) ?></td>
                        <td><?= esc(ucfirst($c['category'])) ?></td>
                        <td class="text-center"><?= badge('priority', $c['priority']) ?></td>
                        <td class="text-center"><?= badge('complaint', $c['status']) ?></td>
                        <td class="text-right text-sm"><?= tanggal_id($c['created_at'], true) ?></td>
                        <td class="text-right">
                            <a href="/tenant/complaints/<?= $c['id'] ?>" class="text-sm text-primary-600 hover:text-primary-800 font-semibold">Detail</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
