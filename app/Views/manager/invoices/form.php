<form class="ajax-form" method="post" action="/manager/invoices">
    <div class="mb-4">
        <label class="label">Kontrak</label>
        <select class="input" name="contract_id" required autofocus>
            <option value="">-- pilih kontrak --</option>
        </select>
        <p class="text-xs text-slate-500">Penghuni dan periode diisi otomatis dari kontrak.</p>
    </div>
    <div class="mb-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        <div>
            <label class="label">Penghuni</label>
            <input class="input" type="text" name="tenant_id_display" readonly>
            <input type="hidden" name="tenant_id">
        </div>
        <div>
            <label class="label">Bulan</label>
            <select class="input" name="period_month" required>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= (date('n') == $m ? 'selected' : '') ?>><?= ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$m - 1] ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label class="label">Tahun</label>
            <select class="input" name="period_year" required>
                <?php $y = (int) date('Y'); for ($i = $y - 1; $i <= $y + 1; $i++): ?>
                    <option value="<?= $i ?>" <?= ($i == $y ? 'selected' : '') ?>><?= $i ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label class="label">Jatuh Tempo</label>
            <input class="input" type="date" name="due_date" required>
        </div>
    </div>
    <div class="mb-4">
        <label class="label">Tanggal Terbit</label>
        <input class="input" type="date" name="issue_date" value="<?= date('Y-m-d') ?>" required>
    </div>
    <div class="mb-4">
        <label class="label">Status Awal</label>
        <select class="input" name="status">
            <option value="draft">Draft</option>
            <option value="terbit">Terbit (segera aktif)</option>
        </select>
    </div>

    <div class="border-t border-slate-200 pt-6">
        <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-3">Item Tagihan</h3>
        <div id="item-rows">
            <?php $emptyItem = ['item_type' => 'lainnya', 'description' => '', 'qty' => 1, 'unit_price' => 0]; ?>
            <div class="item-row mb-3 flex gap-2 items-end border border-slate-200 rounded p-3 bg-slate-50">
                <select class="input" name="item_type[]">
                    <option value="sewa">Sewa</option>
                    <option value="listrik">Listrik</option>
                    <option value="air">Air</option>
                    <option value="denda">Denda</option>
                    <option value="lainnya">Lainnya</option>
                </select>
                <input class="input flex-1" type="text" name="description[]" placeholder="Deskripsi item">
                <input class="input w-24" type="number" name="qty[]" value="1" min="0" step="0.01">
                <input class="input w-32" type="number" name="unit_price[]" value="0" min="0" step="0.01">
                <button type="button" class="btn-secondary remove-item">×</button>
                <input type="hidden" name="amount[]" value="0">
            </div>
        </div>
        <button type="button" class="btn-secondary mb-4" onclick="addItem()">+ Tambah Item</button>
        <div class="text-right font-semibold">Subtotal: <span id="subtotal">Rp0</span></div>
    </div>

    <div class="mb-4 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="label">Diskon</label>
            <input class="input text-right" type="number" name="discount" value="0" min="0" step="0.01">
        </div>
        <div>
            <label class="label">Denda</label>
            <input class="input text-right" type="number" name="late_fee" value="0" min="0" step="0.01">
        </div>
        <div>
            <label class="label">Total</label>
            <input class="input text-right font-bold" type="text" name="total_display" readonly>
        </div>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-primary">Simpan Tagihan</button>
    </div>
</form>

<script>
function addItem() {
    const html = `
    <div class="item-row mb-3 flex gap-2 items-end border border-slate-200 rounded p-3 bg-slate-50">
        <select class="input" name="item_type[]">
            <option value="sewa">Sewa</option>
            <option value="listrik">Listrik</option>
            <option value="air">Air</option>
            <option value="denda">Denda</option>
            <option value="lainnya">Lainnya</option>
        </select>
        <input class="input flex-1" type="text" name="description[]" placeholder="Deskripsi item">
        <input class="input w-24" type="number" name="qty[]" value="1" min="0" step="0.01">
        <input class="input w-32" type="number" name="unit_price[]" value="0" min="0" step="0.01">
        <button type="button" class="btn-secondary remove-item">×</button>
        <input type="hidden" name="amount[]" value="0">
    </div>`;
    $('#item-rows').append(html);
    updateTotals();
}
$(document).on('click', '.remove-item', function () {
    $(this).closest('.item-row').remove();
    updateTotals();
});
$(document).on('input', '.item-row input, .item-row select', updateTotals);
$(document).on('input', 'input[name="discount"], input[name="late_fee"]', updateTotals);

function updateTotals() {
    let sub = 0;
    $('#item-rows .item-row').each(function () {
        const $row = $(this);
        const qty  = parseFloat($row.find('input[name="qty[]"]').val()) || 0;
        const prc  = parseFloat($row.find('input[name="unit_price[]"]').val()) || 0;
        const amt  = qty * prc;
        $row.find('input[name="amount[]"]').val(amt.toFixed(2));
        sub += amt;
    });
    const disc = parseFloat($('input[name="discount"]').val()) || 0;
    const fee  = parseFloat($('input[name="late_fee"]').val()) || 0;
    const total = Math.max(0, sub - disc + fee);
    $('#subtotal').text('Rp' + sub.toLocaleString('id-ID', {minimumFractionDigits:0}));
    $('input[name="total_display"]').val(total.toLocaleString('id-ID', {minimumFractionDigits:0}));
}

// Pilih kontrak → isi penghuni & periode dari data-demo (fallback kosong)
$('select[name="contract_id"]').on('change', function () {
    // Diisi via AJAX di lampiran berikutnya bila diperlukan; saat ini kosong.
    $('input[name="tenant_id_display"]').val('');
    $('input[name="tenant_id"]').val('');
});

updateTotals();
</script>