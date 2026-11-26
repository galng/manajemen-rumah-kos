<form class="ajax-form" method="post" action="/manager/deposits/<?= $row['id'] ?>/deduct">
    <div class="mb-4">
        <label class="label">Nominal Potongan</label>
        <input class="input" type="number" name="deduction_amount" min="0" step="0.01" required autofocus>
        <p class="text-xs text-slate-500">Sisa deposit: <?= rupiah((float) $row['amount'] - (float) $row['deduction_amount']) ?></p>
    </div>
    <div class="mb-4">
        <label class="label">Alasan Potongan</label>
        <textarea class="input" name="deduction_reason" rows="3" required></textarea>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary">Catat Potongan</button>
    </div>
</form>