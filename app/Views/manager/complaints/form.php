<form class="ajax-form" method="post" action="/manager/complaints/<?= $row['id'] ?>">
    <div class="mb-4">
        <label class="label">Status</label>
        <select class="input" name="status" required autofocus>
            <option value="baru" <?= (!isset($row) || $row['status'] === 'baru') ? 'selected' : '' ?>>Baru</option>
            <option value="diproses" <?= (isset($row) && $row['status'] === 'diproses') ? 'selected' : '' ?>>Diproses</option>
            <option value="selesai" <?= (isset($row) && $row['status'] === 'selesai') ? 'selected' : '' ?>>Selesai</option>
            <option value="ditolak" <?= (isset($row) && $row['status'] === 'ditolak') ? 'selected' : '' ?>>Ditolak</option>
            <option value="ditutup" <?= (isset($row) && $row['status'] === 'ditutup') ? 'selected' : '' ?>>Ditutup</option>
        </select>
    </div>
    <div class="mb-4">
        <label class="label">Prioritas</label>
        <select class="input" name="priority" required>
            <option value="rendah" <?= (!isset($row) || $row['priority'] === 'rendah') ? 'selected' : '' ?>>Rendah</option>
            <option value="sedang" <?= (isset($row) && $row['priority'] === 'sedang') ? 'selected' : '' ?>>Sedang</option>
            <option value="tinggi" <?= (isset($row) && $row['priority'] === 'tinggi') ? 'selected' : '' ?>>Tinggi</option>
            <option value="darurat" <?= (isset($row) && $row['priority'] === 'darurat') ? 'selected' : '' ?>>Darurat</option>
        </select>
    </div>
    <div class="mb-4">
        <label class="label">Catatan</label>
        <textarea class="input" name="message" rows="3"></textarea>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary">Simpan</button>
    </div>
</form>