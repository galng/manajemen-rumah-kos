<form class="ajax-form" method="post" action="<?= site_url('manager/rooms' . (isset($row) && $row ? '/' . $row['id'] : '')) ?>">
    <div class="mb-4">
        <label class="label">Tipe Kamar</label>
        <select class="input" name="room_type_id" required autofocus>
            <option value="">-- pilih tipe --</option>
            <?php foreach ($roomTypes as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= (isset($row) && (int) $row['room_type_id'] === (int) $t['id'] ? 'selected' : '') ?>>
                    <?= esc($t['name']) ?> (<?= rupiah($t['price_monthly']) ?>/bln)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-4 grid grid-cols-2 md:grid-cols-4 gap-3">
        <div>
            <label class="label">Nomor Kamar</label>
            <input class="input" type="text" name="room_number"
                value="<?= esc($row['room_number'] ?? '') ?>" placeholder="101" required>
        </div>
        <div>
            <label class="label">Lantai</label>
            <input class="input" type="number" name="floor"
                value="<?= esc($row['floor'] ?? 1) ?>" min="1" required>
        </div>
        <div>
            <label class="label">Harga Tambahan</label>
            <input class="input" type="text" name="price_override"
                value="<?= esc($row['price_override'] ?? '') ?>" placeholder="0">
            <p class="text-xs text-slate-500">Kosongkan = gunakan harga tipe kamar.</p>
        </div>
        <div>
            <label class="label">Status</label>
            <select class="input" name="status">
                <option value="tersedia" <?= (!isset($row) || $row['status'] === 'tersedia') ? 'selected' : '' ?>>Tersedia</option>
                <option value="terisi" <?= (isset($row) && $row['status'] === 'terisi') ? 'selected' : '' ?>>Terisi</option>
                <option value="perawatan" <?= (isset($row) && $row['status'] === 'perawatan') ? 'selected' : '' ?>>Perawatan</option>
                <option value="nonaktif" <?= (isset($row) && $row['status'] === 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
    </div>
    <div class="mb-4">
        <label class="label">Catatan</label>
        <textarea class="input" name="notes" rows="3"><?= esc($row['notes'] ?? '') ?></textarea>
    </div>
    <div class="mb-4">
        <label class="label">Foto Kamar</label>
        <input class="input" type="file" name="photo" accept="image/*">
        <p class="text-xs text-slate-500">Maks 2 MB. Kosongkan = tidak diubah.</p>
    </div>
    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary"><?= isset($row) ? 'Simpan Perubahan' : 'Simpan Kamar' ?></button>
    </div>
</form>
