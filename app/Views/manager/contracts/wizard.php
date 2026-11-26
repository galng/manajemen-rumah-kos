<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Buat Kontrak Baru</h1>
        <p class="mt-1 text-sm text-slate-500">Wizard 3 langkah: pilih penghuni → kamar & periode → ringkasan biaya.</p>
    </div>
    <a href="/manager/contracts" class="btn-secondary">← Kembali ke Daftar</a>
</div>

<div class="card overflow-hidden shadow-xl">
    <!-- Progress steps -->
    <div class="bg-neutral-50 border-b border-neutral-200 px-6 py-4">
        <div class="flex items-center gap-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">
            <div class="flex-1 flex items-center">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-indigo-600 text-white text-xs">1</span>
                <span class="ml-3">Penghuni</span>
            </div>
            <div class="h-px w-4 bg-neutral-300"></div>
            <div class="flex-1 flex items-center">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-neutral-200 text-neutral-400 text-xs">2</span>
                <span class="ml-3">Kamar & Periode</span>
            </div>
            <div class="h-px w-4 bg-neutral-300"></div>
            <div class="flex-1 flex items-center">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-neutral-200 text-neutral-400 text-xs">3</span>
                <span class="ml-3">Ringkasan Biaya</span>
            </div>
        </div>
    </div>

    <div class="p-6 lg:p-8">
        <form id="wizard-form" class="ajax-form" method="post" action="/manager/contracts">

            <!-- Step 1: Penghuni -->
            <div id="wizard-step-1" class="wizard-step space-y-4">
                <h2 class="text-base font-bold text-slate-800 mb-2">Langkah 1 — Pilih Penghuni</h2>
                <p class="text-sm text-slate-500">Pilih penghuni yang akan menandatangani kontrak. Jika belum terdaftar, tambahkan baru melalui menu Penghuni.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="label">Penghuni</label>
                        <select class="input" name="tenant_id" required>
                            <option value="">-- Pilih Penghuni --</option>
                        </select>
                        <p class="text-xs text-slate-400 mt-1">Cari dan pilih penghuni terdaftar di properti ini.</p>
                    </div>
                    <div class="flex items-end">
                        <button type="button" class="btn-primary" onclick="alert('Silakan tambah penghuni terlebih dahulu di menu Penghuni.')">+ Tambah Penghuni Baru</button>
                    </div>
                </div>
            </div>

            <!-- Step 2: Kamar & Periode -->
            <div id="wizard-step-2" class="wizard-step space-y-4 hidden">
                <h2 class="text-base font-bold text-slate-800 mb-2">Langkah 2 — Kamar & Periode Sewa</h2>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="label">Properti</label>
                        <select class="input" name="property_id" required>
                            <?php foreach ($properties ?? [] as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= ($defaultProperty == $p['id']) ? 'selected' : '' ?>>
                                    <?= esc($p['code']) ?> - <?= esc($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="label">Kamar</label>
                        <select class="input" name="room_id" required>
                            <option value="">-- Pilih Kamar --</option>
                        </select>
                        <p class="text-xs text-slate-400 mt-1">Hanya kamar tersedia yang ditampilkan.</p>
                    </div>
                    <div>
                        <label class="label">Tipe Sewa</label>
                        <select class="input" name="type" required>
                            <option value="bulanan">Bulanan</option>
                            <option value="tahunan">Tahunan</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Tanggal Mulai</label>
                        <input class="input" type="date" name="start_date" required>
                    </div>
                    <div>
                        <label class="label">Tanggal Akhir</label>
                        <input class="input" type="date" name="end_date" required>
                    </div>
                    <div>
                        <label class="label">Harga Sewa / Bulan (Rp)</label>
                        <input class="input" type="text" name="rent_amount" required placeholder="0">
                    </div>
                    <div>
                        <label class="label">Tanggal Tagihan (tiap bulan)</label>
                        <input class="input" type="number" name="billing_day" value="5" min="1" max="31">
                    </div>
                    <div>
                        <label class="label">Deposit (Rp)</label>
                        <input class="input" type="text" name="deposit_amount" value="0" placeholder="0">
                    </div>
                    <div>
                        <label class="label">Perpanjangan Otomatis</label>
                        <select class="input" name="auto_renew">
                            <option value="0">Tidak</option>
                            <option value="1">Ya</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Step 3: Ringkasan -->
            <div id="wizard-step-3" class="wizard-step space-y-4 hidden">
                <h2 class="text-base font-bold text-slate-800 mb-2">Langkah 3 — Ringkasan Biaya</h2>

                <div class="card p-4 bg-indigo-50 border border-indigo-100">
                    <h3 class="text-sm font-semibold text-indigo-800 mb-3">Biaya Awal Kontrak</h3>
                    <div class="space-y-2">
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-600">Sewa Pertama</span>
                            <span id="summary-rent" class="font-medium">Rp 0</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-600">Deposit</span>
                            <span id="summary-deposit" class="font-medium">Rp 0</span>
                        </div>
                        <div class="flex justify-between text-sm border-t border-indigo-200 pt-2">
                            <span class="text-slate-800 font-semibold">Total Awal</span>
                            <span id="summary-total" class="font-bold text-indigo-700">Rp 0</span>
                        </div>
                    </div>
                </div>

                <div class="bg-neutral-50 p-4 rounded-lg border border-neutral-100">
                    <h3 class="text-sm font-semibold text-slate-600 mb-3">Catatan</h3>
                    <p class="text-sm text-slate-500">Setelah disimpan, kontrak akan berstatus <strong>draft</strong>. Aktifkan kontrak setelah pembayaran pertama dan deposit terverifikasi.</p>
                </div>
            </div>

            <!-- Navigation -->
            <div class="mt-8 flex items-center justify-between gap-3">
                <button type="button" id="wizard-prev" class="btn-secondary" onclick="wizardPrev()" disabled>Sebelumnya</button>

                <div class="flex-1 flex justify-end">
                    <button type="button" id="wizard-next" class="btn-primary" onclick="wizardNext()">Selanjutnya</button>
                    <button type="submit" id="wizard-submit" class="btn-primary ml-3 hidden">Simpan Kontrak</button>
                </div>
            </div>

            <input type="hidden" name="step" id="wizard-step-input" value="1">
            <?= csrf_field() ?>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
let currentStep = 1;
const totalSteps = 3;

function showStep(step) {
    currentStep = step;
    document.querySelectorAll('.wizard-step').forEach(el => el.classList.add('hidden'));
    document.getElementById('wizard-step-' + step).classList.remove('hidden');
    document.getElementById('wizard-step-input').value = step;
    document.getElementById('wizard-prev').disabled = step === 1;
    const isLast = step === totalSteps;
    document.getElementById('wizard-next').classList.toggle('hidden', isLast);
    document.getElementById('wizard-submit').classList.toggle('hidden', !isLast);
}

function wizardNext() {
    if (currentStep < totalSteps) showStep(currentStep + 1);
}

function wizardPrev() {
    if (currentStep > 1) showStep(currentStep - 1);
}

// Initialize
showStep(1);

// Simple summary calculation
const rentInput = document.querySelector('input[name="rent_amount"]');
const depositInput = document.querySelector('input[name="deposit_amount"]');
const summaryRent = document.getElementById('summary-rent');
const summaryDeposit = document.getElementById('summary-deposit');
const summaryTotal = document.getElementById('summary-total');

function updateSummary() {
    const rent = parseFloat(rentInput ? rentInput.value : 0) || 0;
    const deposit = parseFloat(depositInput ? depositInput.value : 0) || 0;
    summaryRent.textContent = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(rent);
    summaryDeposit.textContent = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(deposit);
    summaryTotal.textContent = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(rent + deposit);
}

[rentInput, depositInput].forEach(el => {
    if (el) el.addEventListener('input', updateSummary);
});
updateSummary();

// Room selection based on property (placeholder - would fetch via AJAX in production)
document.querySelector('select[name="property_id"]')?.addEventListener('change', function() {
    const roomSelect = document.querySelector('select[name="room_id"]');
    roomSelect.innerHTML = '<option value="">-- Memuat kamar tersedia --</option>';
    // In production, fetch /api/rooms/available?property_id=X
});
</script>
<?= $this->endSection() ?>
