<form class="ajax-form" method="post" action="/manager/payments">
    <input type="hidden" name="invoice_id" value="<?= (int) $row['id'] ?>">
    <input type="hidden" name="tenant_id" value="<?= (int) ($row['tenant_id'] ?? 0) ?>">

    <div class="mb-4">
        <label class="label">Nominal Pembayaran</label>
        <div class="input-group flex items-center">
            <span class="flex-shrink-0 text-slate-500">Rp</span>
            <input class="input flex-1" type="number" name="amount" value="<?= number_format($sisa, 0, ',', '.') ?>" min="0" step="0.01" required autofocus>
            <span class="flex-shrink-0 text-xs text-slate-400">(sisa: <?= rupiah($sisa) ?>)</span>
        </div>
    </div>
    <div class="mb-4">
        <label class="label">Tanggal Pembayaran</label>
        <input class="input" type="datetime-local" name="paid_at" value="<?= date('Y-m-d\H:i') ?>" required>
    </div>
    <div class="mb-4">
        <label class="label">Metode</label>
        <select class="input" name="method" required>
            <option value="tunai">Tunai (langsung terverifikasi)</option>
            <option value="transfer">Transfer</option>
            <option value="ewallet">E-Wallet</option>
            <option value="lainnya">Lainnya</option>
        </select>
    </div>
    <div class="mb-4">
        <label class="label">Bukti Transfer</label>
        <input class="input" type="file" name="proof_file" accept="image/*,application/pdf">
        <p class="text-xs text-slate-500">Diperlukan untuk transfer / e-wallet. Maks 2 MB.</p>
    </div>
    <div class="mb-4">
        <label class="label">Catatan</label>
        <textarea class="input" name="notes" rows="2"></textarea>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary">Simpan Pembayaran</button>
    </div>
</form>
