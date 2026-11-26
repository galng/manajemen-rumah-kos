<form class="ajax-form" method="post" action="/manager/meter-readings<?= isset($row) && $row ? '/' . $row['id'] : '' ?>">
    <div class="mb-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        <div>
            <label class="label">Kamar</label>
            <select class="input" name="room_id" required autofocus>
                <option value="">-- pilih kamar --</option>
                <?php foreach ($rooms as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (isset($row) && (int) $row['room_id'] === (int) $r['id'] ? 'selected' : '') ?>>
                        <?= esc($r['room_number']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="label">Tipe</label>
            <select class="input" name="type" required>
                <option value="listrik" <?= (!isset($row) || $row['type'] === 'listrik') ? 'selected' : '' ?>>Listrik</option>
                <option value="air" <?= (isset($row) && $row['type'] === 'air') ? 'selected' : '' ?>>Air</option>
            </select>
        </div>
        <div>
            <label class="label">Bulan</label>
            <select class="input" name="period_month" required>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= ((isset($row) ? (int) $row['period_month'] : date('n')) == $m ? 'selected' : '') ?>><?= ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$m - 1] ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label class="label">Tahun</label>
            <select class="input" name="period_year" required>
                <?php $y = (int) date('Y'); for ($i = $y - 1; $i <= $y + 1; $i++): ?>
                    <option value="<?= $i ?>" <?= ((isset($row) ? (int) $row['period_year'] : $y) == $i ? 'selected' : '') ?>><?= $i ?></option>
                <?php endfor; ?>
            </select>
        </div>
    </div>
    <div class="mb-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        <div>
            <label class="label">Nilai Sebelumnya</label>
            <input class="input text-right" type="number" name="previous_value"
                value="<?= esc($row['previous_value'] ?? 0) ?>" min="0" step="0.01" required>
        </div>
        <div>
            <label class="label">Nilai Sekarang</label>
            <input class="input text-right" type="number" name="current_value"
                value="<?= esc($row['current_value'] ?? 0) ?>" min="0" step="0.01" required>
        </div>
        <div>
            <label class="label">Tarif / unit</label>
            <input class="input text-right" type="number" name="rate"
                value="<?= esc($row['rate'] ?? 0) ?>" min="0" step="0.01" required>
        </div>
        <div>
            <label class="label">Biaya</label>
            <input class="input text-right font-bold" type="text" name="amount_display" readonly>
        </div>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary"><?= isset($row) ? 'Simpan Perubahan' : 'Simpan Pembacaan' ?></button>
    </div>
</form>

<script>
function hitung() {
    const prev = parseFloat($('input[name="previous_value"]').val()) || 0;
    const curr = parseFloat($('input[name="current_value"]').val()) || 0;
    const rate = parseFloat($('input[name="rate"]').val()) || 0;
    $('input[name="amount_display"]').val(Math.max(0, (curr - prev) * rate).toLocaleString('id-ID', {minimumFractionDigits:0}));
}
$('input[name="previous_value"], input[name="current_value"], input[name="rate"]').on('input', hitung);
hitung();
</script>