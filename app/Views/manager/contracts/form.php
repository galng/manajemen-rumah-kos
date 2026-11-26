<form class="ajax-form" method="post" action="/manager/contracts<?= isset($row) && $row ? '/' . $row['id'] : '' ?>">
    <div class="mb-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        <div class="lg:col-span-2">
            <label class="label">Penghuni</label>
            <input class="input" type="text" name="tenant_name"
                value="<?= esc($row['full_name'] ?? $row['tenant_name'] ?? '') ?>" readonly>
            <input type="hidden" name="tenant_id" value="<?= esc($row['tenant_id'] ?? $row['id'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Kamar</label>
            <input class="input" type="text" name="room_number"
                value="<?= esc($row['room_number'] ?? '') ?>" readonly>
        </div>
        <div>
            <label class="label">Tipe Sewa</label>
            <select class="input" name="type" required>
                <option value="bulanan" <?= (($row['type'] ?? '') === 'bulanan') ? 'selected' : '' ?>>Bulanan</option>
                <option value="tahunan" <?= (($row['type'] ?? '') === 'tahunan') ? 'selected' : '' ?>>Tahunan</option>
            </select>
        </div>
        <div>
            <label class="label">Tanggal Mulai</label>
            <input class="input" type="date" name="start_date"
                value="<?= esc($row['start_date'] ?? '') ?>" required>
        </div>
        <div>
            <label class="label">Tanggal Akhir</label>
            <input class="input" type="date" name="end_date"
                value="<?= esc($row['end_date'] ?? '') ?>" required>
        </div>
        <div>
            <label class="label">Harga Sewa / Bulan (Rp)</label>
            <input class="input" type="text" name="rent_amount"
                value="<?= esc($row['rent_amount'] ?? '') ?>" required>
        </div>
        <div>
            <label class="label">Tanggal Tagihan (tiap bulan)</label>
            <input class="input" type="number" name="billing_day"
                value="<?= esc($row['billing_day'] ?? 5) ?>" min="1" max="31">
        </div>
        <div>
            <label class="label">Deposit (Rp)</label>
            <input class="input" type="text" name="deposit_amount"
                value="<?= esc($row['deposit_amount'] ?? 0) ?>">
        </div>
        <div>
            <label class="label">Perpanjangan Otomatis</label>
            <select class="input" name="auto_renew">
                <option value="0" <?= (($row['auto_renew'] ?? 0) == 0) ? 'selected' : '' ?>>Tidak</option>
                <option value="1" <?= (($row['auto_renew'] ?? 0) == 1) ? 'selected' : '' ?>>Ya</option>
            </select>
        </div>
    </div>

    <?php if (! empty($services)): ?>
        <div class="mb-4">
            <label class="label block mb-2">Biaya Tambahan (Contract Services)</label>
            <div class="space-y-2" id="services-list">
                <?php foreach ($services as $s): ?>
                    <div class="flex items-center gap-2 p-2 border rounded-lg bg-neutral-50">
                        <input type="hidden" name="services[<?= $s['id'] ?>][name]" value="<?= esc($s['name']) ?>">
                        <input type="hidden" name="services[<?= $s['id'] ?>][amount]" value="<?= esc($s['amount']) ?>">
                        <span class="flex-1 text-sm"><?= esc($s['name']) ?></span>
                        <span class="text-right w-24 text-sm font-mono"><?= rupiah((float) $s['amount']) ?></span>
                        <label class="flex items-center gap-1 text-sm">
                            <input type="checkbox" name="services[<?= $s['id'] ?>][recurring]" value="1" <?= $s['is_recurring'] ? 'checked' : '' ?>>
                            Berulang
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary"><?= isset($row) ? 'Simpan Perubahan' : 'Simpan Kontrak' ?></button>
    </div>
</form>
