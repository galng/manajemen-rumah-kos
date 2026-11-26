<form class="ajax-form" method="post" action="/manager/expenses<?= isset($row) && $row ? '/' . $row['id'] : '' ?>">
    <div class="mb-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        <div>
            <label class="label">Kategori</label>
            <select class="input" name="category_id" required autofocus>
                <option value="">-- pilih kategori --</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (isset($row) && (int) $row['category_id'] === (int) $c['id'] ? 'selected' : '') ?>>
                        <?= esc($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="label">Tanggal</label>
            <input class="input" type="date" name="expense_date"
                value="<?= esc($row['expense_date'] ?? date('Y-m-d')) ?>" required>
        </div>
        <div>
            <label class="label">Jumlah</label>
            <input class="input text-right" type="number" name="amount"
                value="<?= esc($row['amount'] ?? 0) ?>" min="0" step="0.01" required>
        </div>
        <div>
            <label class="label">Vendor</label>
            <input class="input" type="text" name="vendor"
                value="<?= esc($row['vendor'] ?? '') ?>">
        </div>
    </div>
    <div class="mb-4">
        <label class="label">Deskripsi</label>
        <input class="input" type="text" name="description"
            value="<?= esc($row['description'] ?? '') ?>" required>
    </div>
    <div class="mb-4">
        <label class="label">Bukti / Nota</label>
        <input class="input" type="file" name="receipt_file" accept="image/*,application/pdf">
        <p class="text-xs text-slate-500">Maks 2 MB.</p>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary"><?= isset($row) ? 'Simpan Perubahan' : 'Catat Pengeluaran' ?></button>
    </div>
</form>