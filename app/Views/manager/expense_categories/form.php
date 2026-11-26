<form class="ajax-form" method="post" action="<?= site_url('manager/expense-categories' . (isset($row) && $row ? '/' . $row['id'] : '')) ?>">
    <div class="mb-4">
        <label class="label">Nama Kategori</label>
        <input class="input" type="text" name="name" value="<?= esc($row['name'] ?? '') ?>" required autofocus>
    </div>
    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary">Simpan</button>
    </div>
</form>
