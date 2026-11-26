<form class="ajax-form" method="post" action="/manager/inventory<?= isset($row) && $row ? '/' . $row['id'] : '' ?>">
    <div class="mb-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        <div>
            <label class="label">Kode</label>
            <input class="input" type="text" name="code"
                value="<?= esc($row['code'] ?? '') ?>" required autofocus>
        </div>
        <div>
            <label class="label">Nama</label>
            <input class="input" type="text" name="name"
                value="<?= esc($row['name'] ?? '') ?>" required>
        </div>
        <div>
            <label class="label">Kategori</label>
            <input class="input" type="text" name="category"
                value="<?= esc($row['category'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Kamar</label>
            <select class="input" name="room_id">
                <option value="">-- gudang / seluruh properti --</option>
                <?php foreach ($rooms as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (isset($row) && (int) $row['room_id'] === (int) $r['id'] ? 'selected' : '') ?>>
                        <?= esc($r['room_number']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="mb-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        <div>
            <label class="label">Kuantitas</label>
            <input class="input text-right" type="number" name="quantity"
                value="<?= esc($row['quantity'] ?? 0) ?>" min="0" step="0.01" required>
        </div>
        <div>
            <label class="label">Satuan</label>
            <input class="input" type="text" name="unit"
                value="<?= esc($row['unit'] ?? 'pcs') ?>">
        </div>
        <div>
            <label class="label">Kondisi</label>
            <select class="input" name="condition" required>
                <option value="baik" <?= (!isset($row) || $row['condition'] === 'baik') ? 'selected' : '' ?>>Baik</option>
                <option value="rusak_ringan" <?= (isset($row) && $row['condition'] === 'rusak_ringan') ? 'selected' : '' ?>>Rusak Ringan</option>
                <option value="rusak_berat" <?= (isset($row) && $row['condition'] === 'rusak_berat') ? 'selected' : '' ?>>Rusak Berat</option>
            </select>
        </div>
        <div>
            <label class="label">Min Stok</label>
            <input class="input text-right" type="number" name="min_stock"
                value="<?= esc($row['min_stock'] ?? 0) ?>" min="0" step="0.01">
        </div>
    </div>
    <div class="mb-4 grid grid-cols-1 md:grid-cols-2 gap-3">
        <div>
            <label class="label">Tanggal Pembelian</label>
            <input class="input" type="date" name="purchase_date"
                value="<?= esc($row['purchase_date'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Harga Beli</label>
            <input class="input text-right" type="number" name="purchase_price"
                value="<?= esc($row['purchase_price'] ?? 0) ?>" min="0" step="0.01">
        </div>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary"><?= isset($row) ? 'Simpan Perubahan' : 'Simpan Inventaris' ?></button>
    </div>
</form>