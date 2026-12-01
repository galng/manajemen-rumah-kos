<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6">
    <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Lisensi Aplikasi</h1>
    <p class="mt-1 text-sm text-slate-500">
        Status lisensi instalasi, aktivasi kunci, & penerbitan kode untuk pembeli berbayar.
        Ketentuan lengkap: <code class="text-xs">docs/LISENSI.md</code>.
    </p>
</div>

<!-- Status lisensi -->
<?php if ($status['valid'] && ! empty($status['row'])): ?>
    <div class="card mb-6 border border-emerald-200 bg-emerald-50">
        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Lisensi Aktif</p>
        <p class="mt-1 font-mono text-lg font-bold text-slate-800"><?= esc($status['row']['license_key']) ?></p>
        <p class="mt-2 text-sm text-slate-600">
            Pelanggan: <span class="font-semibold"><?= esc($status['row']['customer_name'] ?? '—') ?></span>
            · Berlaku s/d <span class="font-semibold"><?= $status['row']['expires_at'] !== null ? tanggal_id($status['row']['expires_at']) : 'selamanya' ?></span>
            · Diaktifkan <?= tanggal_id($status['row']['activated_at'], true) ?>
        </p>
    </div>
<?php elseif ($status['valid']): ?>
    <div class="card mb-6 border border-slate-200 bg-slate-50">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Gerbang Lisensi Nonaktif</p>
        <p class="mt-1 text-sm text-slate-600">Mode pengembangan (<code class="text-xs">License.enabled = false</code>) — semua halaman terbuka.</p>
    </div>
<?php else: ?>
    <div class="card mb-6 border border-red-200 bg-red-50">
        <p class="text-xs font-semibold uppercase tracking-wide text-red-600">Lisensi Belum Aktif</p>
        <p class="mt-1 text-lg font-bold text-slate-800"><?= esc($reasonText) ?></p>
        <p class="mt-2 text-sm text-slate-600">
            Aplikasi terkunci sampai kode lisensi diaktifkan. Belum punya kode?
            Hubungi pembuat aplikasi: <a class="font-semibold text-primary-600 hover:underline" href="<?= esc($contact) ?>" target="_blank" rel="noopener"><?= esc($contact) ?></a>
        </p>
    </div>
<?php endif ?>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
    <!-- Aktivasi -->
    <form class="ajax-form card" method="post" action="<?= site_url('admin/licenses/activate') ?>">
        <?= csrf_field() ?>
        <h2 class="mb-1 font-semibold text-slate-700">Aktifkan Kunci Lisensi</h2>
        <p class="mb-4 text-xs text-slate-500">Tempel kode yang Anda terima setelah pembayaran (format <code>LIC-…</code>).</p>
        <label class="label">Kode Lisensi <span class="text-red-500">*</span></label>
        <input class="input font-mono" type="text" name="license_key" required
               placeholder="LIC-XXXXX-XXXXX-XXXXX-XXXXX-XXXX" autocomplete="off" spellcheck="false">
        <div class="mt-4 flex justify-end">
            <button type="submit" class="btn-primary">Aktifkan Lisensi</button>
        </div>
    </form>

    <!-- Penerbitan (untuk penjual) -->
    <form class="ajax-form card" method="post" action="<?= site_url('admin/licenses') ?>">
        <?= csrf_field() ?>
        <h2 class="mb-1 font-semibold text-slate-700">Terbitkan Kode Lisensi Baru</h2>
        <p class="mb-4 text-xs text-slate-500">Setelah pembayaran diterima: terbitkan kunci, lalu kirim ke pembeli (template email di <code>docs/LISENSI.md</code>).</p>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="label">Nama Pelanggan <span class="text-red-500">*</span></label>
                <input class="input" type="text" name="customer_name" required maxlength="120" placeholder="CV. Kos Sejahtera">
            </div>
            <div>
                <label class="label">Email Pembeli</label>
                <input class="input" type="email" name="customer_email" maxlength="160" placeholder="pembeli@contoh.id">
            </div>
            <div>
                <label class="label">Masa Berlaku (hari)</label>
                <input class="input" type="number" name="days" min="0" max="200000" value="365">
                <p class="mt-1 text-xs text-slate-400">0 = selamanya.</p>
            </div>
            <div>
                <label class="label">Catatan</label>
                <input class="input" type="text" name="notes" maxlength="255" placeholder="No. invoice pembayaran">
            </div>
        </div>
        <div class="mt-4 flex justify-end">
            <button type="submit" class="btn-primary">Terbitkan Kode</button>
        </div>
    </form>
</div>

<!-- Daftar lisensi -->
<div class="card mt-6 overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="tabel-lisensi" class="table-base w-full">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Status</th>
                    <th>Berlaku s/d</th>
                    <th>Diaktifkan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="6" class="py-6 text-center text-sm text-slate-400">Belum ada lisensi diterbitkan atau diaktifkan.</td></tr>
                <?php endif ?>
                <?php foreach ($rows as $r): ?>
                    <?php
                    $expired = $r['expires_at'] !== null && strtotime($r['expires_at']) < time();
                    $badge = match (true) {
                        $r['status'] === 'aktif' && $expired => 'bg-amber-100 text-amber-700',
                        $r['status'] === 'aktif'  => 'bg-emerald-100 text-emerald-700',
                        $r['status'] === 'dicabut' => 'bg-red-100 text-red-700',
                        default => 'bg-slate-100 text-slate-600',
                    };
                    $label = match (true) {
                        $r['status'] === 'aktif' && $expired => 'kedaluwarsa',
                        default => $r['status'],
                    };
                    ?>
                    <tr>
                        <td>
                            <span class="font-mono text-xs"><?= esc($r['license_key']) ?></span>
                            <button type="button" class="ml-2 text-primary-600 hover:text-primary-700"
                                    onclick="salinKunci('<?= esc($r['license_key']) ?>')" title="Salin kode">Salin</button>
                        </td>
                        <td>
                            <?= esc($r['customer_name'] ?? '—') ?>
                            <?php if (! empty($r['customer_email'])): ?>
                                <br><span class="text-xs text-slate-400"><?= esc($r['customer_email']) ?></span>
                            <?php endif ?>
                        </td>
                        <td><span class="rounded-full px-2 py-0.5 text-xs font-semibold <?= $badge ?>"><?= esc($label) ?></span></td>
                        <td class="text-sm"><?= $r['expires_at'] !== null ? tanggal_id($r['expires_at']) : 'selamanya' ?></td>
                        <td class="text-sm"><?= tanggal_id($r['activated_at'], $r['activated_at'] !== null) ?></td>
                        <td class="whitespace-nowrap text-right text-sm">
                            <a href="<?= site_url('admin/licenses/' . $r['id'] . '/edit') ?>" class="font-medium text-primary-600 hover:text-primary-700">Ubah</a>
                            <?php if ($r['status'] !== 'dicabut'): ?>
                                <a href="<?= site_url('admin/licenses/' . $r['id'] . '/revoke') ?>" class="action-post ml-3 font-medium text-amber-600 hover:text-amber-700"
                                   data-confirm="Cabut lisensi ini?" data-text="Pengguna yang memakai kunci ini tidak akan bisa membuka aplikasi."
                                   data-confirm-label="Ya, cabut">Cabut</a>
                            <?php endif ?>
                            <a href="<?= site_url('admin/licenses/' . $r['id'] . '/delete') ?>" class="action-post ml-3 font-medium text-red-600 hover:text-red-700"
                               data-confirm="Hapus catatan lisensi?" data-text="Tindakan ini permanen dan tercatat di log aktivitas."
                               data-danger="true" data-confirm-label="Ya, hapus">Hapus</a>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function salinKunci(kunci) {
    const selesai = () => toastAlpine('success', 'Tersalin', 'Kode lisensi disalin ke papan klip.');
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(kunci).then(selesai).catch(() => window.prompt('Salin kode lisensi:', kunci));
    } else {
        window.prompt('Salin kode lisensi:', kunci);
    }
}
</script>
<?= $this->endSection() ?>
