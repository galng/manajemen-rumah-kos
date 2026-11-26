<form class="ajax-form" method="post" action="/manager/deposits/<?= $row['id'] ?>/refund">
    <div class="mb-4">
        <label class="label">Tanggal Refund</label>
        <input class="input" type="date" name="refunded_at" value="<?= date('Y-m-d') ?>" required autofocus>
    </div>
    <div class="mb-4 p-3 bg-amber-50 rounded border border-amber-100">
        <p class="text-sm text-amber-800"><strong>Nominal yang akan dikembalikan:</strong> <?= rupiah((float) $row['refund_amount'] ?? 0) ?></p>
        <p class="text-xs text-amber-600 mt-1">Setelah ini, deposit ditandai <em>dikembalikan</em>, kontrak diakhiri, dan kamar kembali tersedia.</p>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary">Konfirmasi Refund</button>
    </div>
</form>