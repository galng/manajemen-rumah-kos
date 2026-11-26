<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Pengaturan Sistem</h1>
<p class="mt-1 mb-6 text-sm text-slate-500">Konfigurasi global aplikasi untuk seluruh properti.</p>

<form class="ajax-form card max-w-3xl space-y-6" method="post" action="<?= site_url('admin/settings') ?>">
    <?= csrf_field() ?>

    <div>
        <h2 class="mb-3 border-b border-slate-100 pb-2 font-semibold text-slate-700">Umum</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="label">Nama Aplikasi</label>
                <input class="input" type="text" name="app_name" value="<?= esc($settings['app_name'] ?? 'KosKu') ?>">
            </div>
            <div>
                <label class="label">Tanggal Jatuh Tempo Tagihan</label>
                <input class="input" type="number" name="invoice_due_day" min="1" max="28"
                       value="<?= esc($settings['invoice_due_day'] ?? 5) ?>">
                <p class="mt-1 text-xs text-slate-500">1–28 (hari dalam bulan).</p>
            </div>
        </div>
    </div>

    <div>
        <h2 class="mb-3 border-b border-slate-100 pb-2 font-semibold text-slate-700">Denda Keterlambatan</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="label">Status Denda</label>
                <select class="input" name="late_fee_enabled">
                    <option value="0" <?= ($settings['late_fee_enabled'] ?? '0') === '0' ? 'selected' : '' ?>>Nonaktif</option>
                    <option value="1" <?= ($settings['late_fee_enabled'] ?? '0') === '1' ? 'selected' : '' ?>>Aktif</option>
                </select>
            </div>
            <div>
                <label class="label">Tipe Denda</label>
                <select class="input" name="late_fee_type">
                    <option value="none"    <?= ($settings['late_fee_type'] ?? 'none') === 'none' ? 'selected' : '' ?>>Tanpa denda</option>
                    <option value="flat"    <?= ($settings['late_fee_type'] ?? '') === 'flat' ? 'selected' : '' ?>>Nominal tetap</option>
                    <option value="percent" <?= ($settings['late_fee_type'] ?? '') === 'percent' ? 'selected' : '' ?>>Persen per bulan</option>
                </select>
            </div>
            <div>
                <label class="label">Nilai Denda</label>
                <input class="input" type="number" step="0.01" min="0" name="late_fee_value"
                       value="<?= esc($settings['late_fee_value'] ?? 0) ?>">
            </div>
        </div>
    </div>

    <div>
        <h2 class="mb-3 border-b border-slate-100 pb-2 font-semibold text-slate-700">Format Nomor Dokumen</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="label">Tagihan</label>
                <input class="input font-mono text-sm" type="text" name="doc_format_invoice"
                       value="<?= esc($settings['doc_format_invoice'] ?? 'INV/{YYYY}/{MM}/{SEQ}') ?>">
            </div>
            <div>
                <label class="label">Kontrak</label>
                <input class="input font-mono text-sm" type="text" name="doc_format_contract"
                       value="<?= esc($settings['doc_format_contract'] ?? 'KTR/{YYYY}/{MM}/{SEQ}') ?>">
            </div>
            <div>
                <label class="label">Tiket Keluhan</label>
                <input class="input font-mono text-sm" type="text" name="doc_format_ticket"
                       value="<?= esc($settings['doc_format_ticket'] ?? 'TKT-{SEQ}') ?>">
            </div>
        </div>
        <p class="mt-2 text-xs text-slate-500">Placeholder: {YYYY}, {MM}, {SEQ}.</p>
    </div>

    <div>
        <h2 class="mb-3 border-b border-slate-100 pb-2 font-semibold text-slate-700">Notifikasi</h2>
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="email_notifications" value="1"
                   <?= ($settings['email_notifications'] ?? '0') === '1' ? 'checked' : '' ?>>
            Kirim notifikasi email ke penghuni (butuh SMTP aktif)
        </label>
    </div>

    <div class="flex gap-2 pt-2">
        <button type="submit" class="btn-primary">Simpan Pengaturan</button>
    </div>
</form>

<?= $this->endSection() ?>
