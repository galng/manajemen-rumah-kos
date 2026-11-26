<form class="ajax-form" method="post" action="/manager/payments/<?= $row['id'] ?>">
    <div class="mb-4 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="label">Nominal</label>
            <input class="input text-right" type="number" name="amount"
                value="<?= number_format((float) $row['amount'], 2, ',', '.') ?>" min="0" step="0.01" required>
        </div>
        <div>
            <label class="label">Metode</label>
            <select class="input" name="method" required>
                <option value="tunai" <?= $row['method'] === 'tunai' ? 'selected' : '' ?>>Tunai</option>
                <option value="transfer" <?= $row['method'] === 'transfer' ? 'selected' : '' ?>>Transfer</option>
                <option value="ewallet" <?= $row['method'] === 'ewallet' ? 'selected' : '' ?>>E-Wallet</option>
                <option value="lainnya" <?= $row['method'] === 'lainnya' ? 'selected' : '' ?>>Lainnya</option>
            </select>
        </div>
        <div>
            <label class="label">Tanggal</label>
            <input class="input" type="datetime-local" name="paid_at"
                value="<?= $row['paid_at'] ? date('Y-m-d\H:i', strtotime($row['paid_at'])) : '' ?>" required>
        </div>
    </div>
    <div class="mb-4">
        <label class="label">Catatan</label>
        <textarea class="input" name="notes" rows="3"><?= esc($row['notes'] ?? '') ?></textarea>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary">Simpan Perubahan</button>
    </div>
</form>