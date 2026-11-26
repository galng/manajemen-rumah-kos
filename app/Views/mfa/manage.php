<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<div class="max-w-md mx-auto py-8">
    <div class="card p-6">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-neutral-800">Pengaturan MFA</h2>
            <a href="/mfa/verify" class="text-xs text-neutral-500 hover:text-neutral-700">Keluar</a>
        </div>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="mb-4 p-3 bg-emerald-50 border border-emerald-100 text-emerald-700 text-sm rounded-lg">
                <?= esc(session()->getFlashdata('success')) ?>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="mb-4 p-3 bg-red-50 border border-red-100 text-red-700 text-sm rounded-lg">
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <div class="mb-6 p-4 bg-neutral-50 rounded-lg border border-neutral-100">
            <p class="text-xs font-semibold text-neutral-600 uppercase mb-2">Status MFA</p>
            <div class="flex items-center justify-between">
                <span class="text-sm text-neutral-700">Multi-Factor Authentication</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                    <?= $totpEnabled ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>">
                    <?= $totpEnabled ? 'Aktif' : 'Nonaktif' ?>
                </span>
            </div>
        </div>

        <?php if ($totpEnabled): ?>
            <div class="space-y-3">
                <button onclick="if(confirm('Nonaktifkan MFA? Anda akan hanya memerlukan kata sandi untuk masuk.')){ disableMfa(); }" class="btn-danger w-full">Nonaktifkan MFA</button>
                <a href="/mfa/backup-codes" class="btn-secondary w-full">Lihat Kode Pemulihan</a>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <a href="/mfa/setup" class="btn-primary w-full">Aktifkan MFA</a>
            </div>
        <?php endif; ?>

        <p class="mt-6 text-xs text-neutral-400 text-center">
            MFA menambahkan lapisan keamanan tambahan pada akun Anda.
        </p>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function disableMfa() {
    fetch('/mfa/disable', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: 'code=' + encodeURIComponent(prompt('Masukkan kode verifikasi 6 digit:')) + '&<?= csrf_token() ?>=' + encodeURIComponent('<?= csrf_hash() ?>'),
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            window.location.reload();
        } else {
            alert(res.message || 'Gagal menonaktifkan MFA.');
        }
    })
    .catch(() => alert('Terjadi kesalahan.'));
}
</script>
<?= $this->endSection() ?>
