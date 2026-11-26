<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<div class="max-w-md mx-auto py-8">
    <div class="card p-6 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-indigo-100 text-indigo-600 mb-6">
            <i data-lucide="lock" class="h-8 w-8"></i>
        </div>
        <h2 class="text-xl font-bold text-neutral-800 mb-2">Verifikasi Setup MFA</h2>
        <p class="text-sm text-neutral-500 mb-6">
            Masukkan kode 6 digit dari aplikasi authenticator Anda untuk mengonfirmasi bahwa MFA berfungsi dengan benar.
        </p>

        <?php if (! empty($error)): ?>
            <div class="mb-4 p-3 bg-red-50 border border-red-100 text-red-700 text-sm rounded-lg">
                <?= esc($error) ?>
            </div>
        <?php endif; ?>

        <div class="mb-6">
            <p class="text-xs font-semibold text-neutral-600 uppercase mb-2">Kode Verifikasi (6 digit)</p>
            <input type="text" id="mfa-code" class="input w-full text-center letter-spacing-widest" maxlength="6" placeholder="000000" autofocus>
        </div>

        <button onclick="verifyMfa()" class="btn-primary w-full">Verifikasi & Aktifkan</button>

        <p class="mt-4 text-xs text-neutral-400">
            <a href="/mfa/setup" class="text-indigo-600 hover:text-indigo-700">Kembali ke setup</a>
        </p>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function verifyMfa() {
    const code = document.getElementById('mfa-code').value.trim();
    if (!/^\d{6}$/.test(code)) {
        alert('Masukkan kode 6 digit.');
        return;
    }

    fetch('/mfa/verify-setup', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: 'code=' + encodeURIComponent(code) + '&<?= csrf_token() ?>=' + encodeURIComponent('<?= csrf_hash() ?>'),
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            window.location.href = '/mfa/backup-codes';
        } else {
            alert(res.message || 'Kode verifikasi salah.');
        }
    })
    .catch(() => alert('Terjadi kesalahan.'));
}
</script>
<?= $this->endSection() ?>
