<form class="ajax-form" method="post" action="/manager/payments/<?= $row['id'] ?>/reject">
    <div class="mb-4">
        <label class="label">Alasan Penolakan</label>
        <textarea class="input" name="reason" rows="4" required autofocus></textarea>
        <p class="text-xs text-slate-500">Alasan akan dikirim sebagai notifikasi ke penghuni.</p>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary bg-red-600 hover:bg-red-700">Tolak Pembayaran</button>
    </div>
</form>