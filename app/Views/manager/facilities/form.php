<form class="ajax-form" method="post" action="/manager/facilities<?= isset($row) && $row ? '/' . $row['id'] : '' ?>">
    <div class="mb-4 grid grid-cols-1 md:grid-cols-3 gap-3">
        <div>
            <label class="label">Nama Fasilitas</label>
            <input class="input" type="text" name="name"
                value="<?= esc($row['name'] ?? '') ?>" required autofocus>
        </div>
        <div>
            <label class="label">Kategori</label>
            <select class="input" name="category" required>
                <option value="kamar" <?= (!isset($row) || $row['category'] === 'kamar') ? 'selected' : '' ?>>Kamar</option>
                <option value="umum" <?= (isset($row) && $row['category'] === 'umum') ? 'selected' : '' ?>>Umum</option>
            </select>
        </div>
        <div>
            <label class="label">Icon (opsional)</label>
            <input class="input" type="text" name="icon"
                value="<?= esc($row['icon'] ?? '') }}" placeholder="WiFi">
        </div>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary"><?= isset($row) ? 'Simpan Perubahan' : 'Simpan Fasilitas' ?></button>
    </div>
</form>