<?= $this->extend('layouts/tenant') ?>
<?= $this->section('content') ?>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-lg font-bold text-slate-800">Keluhan <?= esc($row['ticket_number']) ?></h1>
        <p class="text-sm text-slate-500">Detail dan timeline penanganan keluhan Anda.</p>
    </div>
    <a href="/tenant/complaints" class="btn-secondary">← Kembali</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="lg:col-span-1 space-y-5">
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Informasi</h3>
            <table class="w-full text-left text-sm space-y-2">
                <tr><td class="w-1/3 text-slate-500">Tiket</td><td class="font-medium font-mono"><?= esc($row['ticket_number']) ?></td></tr>
                <tr><td class="text-slate-500">Judul</td><td class="font-medium"><?= esc($row['title']) ?></td></tr>
                <tr><td class="text-slate-500">Kategori</td><td class="font-medium"><?= esc(ucfirst($row['category'])) ?></td></tr>
                <tr><td class="text-slate-500">Prioritas</td><td><?= badge('priority', $row['priority']) ?></td></tr>
                <tr><td class="text-slate-500">Status</td><td><?= badge('complaint', $row['status']) ?></td></tr>
                <tr><td class="text-slate-500">Dibuat</td><td class="font-medium"><?= tanggal_id($row['created_at'], true) ?></td></tr>
            </table>
        </div>

        <div class="card p-5">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Deskripsi</h3>
            <div class="whitespace-pre-line text-sm text-slate-700 mb-3"><?= esc($row['description']) ?></div>
            <?php if (! empty($row['photo'])): ?>
                <img src="<?= site_url('files/complaints/' . esc($row['photo'])) ?>" alt="Foto keluhan"
                    class="w-full max-w-md rounded border border-slate-200">
            <?php endif; ?>
        </div>

        <?php if ($row['status'] === 'selesai'): ?>
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Berikan Rating</h3>
                <p class="text-sm text-slate-500 mb-3">Berikan penilaian terhadap penanganan keluhan ini.</p>
                <form class="ajax-form" method="post" action="/tenant/complaints/<?= $row['id'] ?>/rate">
                    <div class="flex gap-2">
                        <?php for ($r = 1; $r <= 5; $r++): ?>
                            <button type="button" class="rating-star flex h-10 w-10 items-center justify-center rounded-full border-2 border-slate-200 hover:border-amber-400 hover:bg-amber-50 text-amber-500" data-rating="<?= $r ?>">
                                ★
                            </button>
                        <?php endfor; ?>
                        <input type="hidden" name="rating" id="rating-input" value="" required>
                        <p class="mt-2 text-sm text-slate-500" id="rating-text">Pilih rating 1–5</p>
                    </div>
                    <div class="flex justify-end gap-2 mt-4">
                        <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
                        <button type="submit" class="btn-primary" id="rating-btn" disabled>Simpan & Tutup</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <div class="lg:col-span-1">
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-4">Timeline Penanganan</h3>
            <?php if ($updates): ?>
                <div class="space-y-4">
                    <?php foreach ($updates as $u): ?>
                    <div class="flex gap-3">
                        <div class="w-8 h-8 rounded-full bg-primary-100 flex items-center justify-center text-primary-700 text-xs font-bold">
                            <?= strtoupper(substr($u['user_name'] ?? '?', 0, 1)) ?>
                        </div>
                        <div>
                            <div class="text-sm font-semibold"><?= esc($u['user_name'] ?? 'Sistem') ?></div>
                            <div class="text-xs text-slate-500"><?= tanggal_id($u['created_at'], true) ?></div>
                            <div class="text-sm text-slate-700 mt-1"><?= esc($u['message']) ?></div>
                            <div class="text-xs font-semibold text-emerald-700 mt-0.5">→ <?= esc($u['status_after']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-sm text-slate-500 italic">Belum ada penanganan.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<script>
const stars = document.querySelectorAll('.rating-star');
const input = document.getElementById('rating-input');
const btn   = document.getElementById('rating-btn');
const text  = document.getElementById('rating-text');
let selected = 0;

stars.forEach((s, i) => {
    s.addEventListener('click', () => {
        selected = i + 1;
        input.value = selected;
        btn.disabled = false;
        text.textContent = 'Rating ' + selected + ' dari 5';
        stars.forEach((st, j) => {
            st.classList.toggle('text-amber-500', j < selected);
            st.classList.toggle('text-slate-300', j >= selected);
            st.classList.toggle('border-amber-400', j < selected);
            st.classList.toggle('border-slate-200', j >= selected);
            st.classList.toggle('bg-amber-50', j < selected);
        });
    });
});
</script>