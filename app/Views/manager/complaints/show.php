<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Keluhan <?= esc($row['ticket_number']) ?></h1>
        <p class="mt-1 text-sm text-slate-500">Detail laporan dan timeline penanganan.</p>
    </div>
    <a href="/manager/complaints" class="btn-secondary">← Kembali</a>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Informasi Keluhan</h3>
        <table class="w-full text-left text-sm">
            <tr><td class="w-1/3 text-slate-500">Nomor Tiket</td><td class="font-medium font-mono"><?= esc($row['ticket_number']) ?></td></tr>
            <tr><td class="text-slate-500">Judul</td><td class="font-medium"><?= esc($row['title']) ?></td></tr>
            <tr><td class="text-slate-500">Penghuni</td><td class="font-medium"><?= esc($row['tenant_name']) ?></td></tr>
            <tr><td class="text-slate-500">Kamar</td><td class="font-medium"><?= esc($row['room_number']) ?></td></tr>
            <tr><td class="text-slate-500">Kategori</td><td class="font-medium"><?= esc(ucfirst($row['category'])) ?></td></tr>
            <tr><td class="text-slate-500">Prioritas</td>
                <td><?= badge('priority', $row['priority']) ?></td>
            </tr>
            <tr><td class="text-slate-500">Status</td>
                <td><?= badge('complaint', $row['status']) ?></td>
            </tr>
            <tr><td class="text-slate-500">Ditugaskan Kepada</td>
                <td class="font-medium"><?= esc($row['assigned_name'] ?? '-') ?></td>
            </tr>
        </table>
    </div>

    <div class="card p-5">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Deskripsi</h3>
        <div class="whitespace-pre-line text-sm text-slate-700"><?= esc($row['description']) ?></div>
        <?php if (! empty($row['photo'])): ?>
            <div class="mt-3">
                <img src="<?= site_url('files/complaints/' . esc($row['photo'])) ?>" alt="Foto keluhan"
                    class="max-w-md rounded border border-slate-200">
            </div>
        <?php endif; ?>
    </div>

    <div class="card p-5 col-span-2 md:col-span-2">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Ubah Status</h3>
        <form class="ajax-form" method="post" action="/manager/complaints/<?= $row['id'] ?>/update">
            <div class="mb-3">
                <label class="label">Status Baru</label>
                <select class="input" name="status" required>
                    <option value="baru" <?= $row['status'] === 'baru' ? 'selected' : '' ?>>Baru</option>
                    <option value="diproses" <?= $row['status'] === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                    <option value="selesai" <?= $row['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                    <option value="ditolak" <?= $row['status'] === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                    <option value="ditutup" <?= $row['status'] === 'ditutup' ? 'selected' : '' ?>>Ditutup</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="label">Prioritas</label>
                <select class="input" name="priority" required>
                    <option value="rendah" <?= $row['priority'] === 'rendah' ? 'selected' : '' ?>>Rendah</option>
                    <option value="sedang" <?= $row['priority'] === 'sedang' ? 'selected' : '' ?>>Sedang</option>
                    <option value="tinggi" <?= $row['priority'] === 'tinggi' ? 'selected' : '' ?>>Tinggi</option>
                    <option value="darurat" <?= $row['priority'] === 'darurat' ? 'selected' : '' ?>>Darurat</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="label">Catatan Tanggapan</label>
                <textarea class="input" name="message" rows="2"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
                <button type="submit" class="btn-primary">Simpan</button>
            </div>
        </form>
    </div>

    <div class="card p-5 col-span-2 md:col-span-2">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Timeline</h3>
        <?php if ($updates): ?>
            <div class="space-y-3">
                <?php foreach ($updates as $u): ?>
                    <div class="flex gap-3">
                        <div class="w-8 h-8 rounded-full bg-primary-100 flex items-center justify-center text-primary-700 text-xs font-bold">
                            <?= strtoupper(substr($u['user_name'] ?? '?', 0, 1)) ?>
                        </div>
                        <div>
                            <div class="text-sm font-semibold"><?= esc($u['user_name'] ?? 'Sistem') ?></div>
                            <div class="text-xs text-slate-500"><?= tanggal_id($u['created_at'], true) ?></div>
                            <div class="text-sm text-slate-700 mt-1"><?= esc($u['message']) ?></div>
                            <div class="text-xs font-semibold text-emerald-700 mt-0.5">→ <?= esc($u['status_after']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-sm text-slate-500 italic">Belum ada riwayat penanganan.</p>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
