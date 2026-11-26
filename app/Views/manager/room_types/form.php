<form class="ajax-form" method="post" action="/manager/room-types<?= isset($row) && $row ? '/' . $row['id'] : '' ?>">
    <div class="mb-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        <div class="md:col-span-2 lg:col-span-3">
            <label class="label">Nama Tipe Kamar</label>
            <input class="input" type="text" name="name"
                value="<?= esc($row['name'] ?? '') ?>" required autofocus>
        </div>
        <div>
            <label class="label">Harga Sewa / Bulan (Rp)</label>
            <input class="input" type="text" name="price_monthly"
                value="<?= esc($row['price_monthly'] ?? '') ?>" required>
        </div>
        <div>
            <label class="label">Harga / Tahun (Rp, opsional)</label>
            <input class="input" type="text" name="price_yearly"
                value="<?= esc($row['price_yearly'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Ukuran (m², opsional)</label>
            <input class="input" type="text" name="size_m2"
                value="<?= esc($row['size_m2'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Kapasitas (orang)</label>
            <input class="input" type="number" name="capacity"
                value="<?= esc($row['capacity'] ?? 1) ?>" min="1" required>
        </div>
        <div>
            <label class="label">Deposit Default (Rp, opsional)</label>
            <input class="input" type="text" name="deposit_default"
                value="<?= esc($row['deposit_default'] ?? '') ?>">
        </div>
        <div class="md:col-span-2 lg:col-span-3">
            <label class="label">Deskripsi</label>
            <textarea class="input" name="description" rows="3"><?= esc($row['description'] ?? '') ?></textarea>
        </div>
    </div>

    <div class="mb-4">
        <label class="label block mb-2">Fasilitas Standar</label>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2" id="facility-list">
            <?php foreach ($facilities ?? [] as $f): ?>
                <label class="flex items-center gap-2 p-2 border rounded-lg cursor-pointer hover:bg-indigo-50 transition">
                    <input type="checkbox" name="facilities[]" value="<?= $f['id'] ?>"
                        class="form-checkbox h-4 w-4 text-indigo-600"
                        <?= in_array($f['id'], $selected ?? [], true) ? 'checked' : '' ?>>
                    <span class="text-sm"><?= esc($f['name']) ?></span>
                    <span class="text-xs text-slate-400 block">[<?= esc(ucfirst($f['category'])) ?>]</span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary"><?= isset($row) ? 'Simpan Perubahan' : 'Simpan Tipe Kamar' ?></button>
    </div>
</form>
