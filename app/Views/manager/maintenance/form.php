<form class="ajax-form" method="post" action="/manager/maintenance<?= isset($row) && $row ? '/' . $row['id'] : '' ?>">
    <div class="mb-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        <div>
            <label class="label">Tipe Perawatan</label>
            <select class="input" name="type" required autofocus>
                <option value="korektif" <?= (!isset($row) || $row['type'] === 'korektif') ? 'selected' : '' ?>>Korektif</option>
                <option value="preventif" <?= (isset($row) && $row['type'] === 'preventif') ? 'selected' : '' ?>>Preventif</option>
            </select>
        </div>
        <div>
            <label class="label">Judul</label>
            <input class="input" type="text" name="title"
                value="<?= esc($row['title'] ?? '') ?>" required>
        </div>
        <div>
            <label class="label">Kamar</label>
            <select class="input" name="room_id">
                <option value="">-- seluruh properti --</option>
                <?php foreach ($rooms as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (isset($row) && (int) $row['room_id'] === (int) $r['id'] ? 'selected' : '') ?>>
                        <?= esc($r['room_number']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="label">Tanggal Terjadwal</label>
            <input class="input" type="date" name="scheduled_date"
                value="<?= esc($row['scheduled_date'] ?? date('Y-m-d')) ?>" required>
        </div>
    </div>
    <div class="mb-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        <div>
            <label class="label">Teknisi</label>
            <input class="input" type="text" name="technician"
                value="<?= esc($row['technician'] ?? '') ?>">
        </div>
        <div>
            <label class="label">Biaya</label>
            <input class="input text-right" type="number" name="cost"
                value="<?= esc($row['cost'] ?? 0) ?>" min="0" step="0.01">
        </div>
        <div>
            <label class="label">Status</label>
            <select class="input" name="status" required>
                <option value="terjadwal" <?= (!isset($row) || $row['status'] === 'terjadwal') ? 'selected' : '' ?>>Terjadwal</option>
                <option value="dikerjakan" <?= (isset($row) && $row['status'] === 'dikerjakan') ? 'selected' : '' ?>>Dikerjakan</option>
                <option value="selesai" <?= (isset($row) && $row['status'] === 'selesai') ? 'selected' : '' ?>>Selesai</option>
            </select>
        </div>
        <div>
            <label class="label">Tanggal Selesai</label>
            <input class="input" type="date" name="completed_date"
                value="<?= esc($row['completed_date'] ?? '') ?>">
        </div>
    </div>
    <div class="mb-4">
        <label class="label">Catatan</label>
        <textarea class="input" name="notes" rows="2"><?= esc($row['notes'] ?? '') ?></textarea>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary"><?= isset($row) ? 'Simpan Perubahan' : 'Jadwalkan' ?></button>
    </div>
</form>