<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<div class="max-w-md mx-auto py-8">
    <div class="card p-6 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-indigo-100 text-indigo-600 mb-6">
            <i data-lucide="shield-check" class="h-8 w-8"></i>
        </div>
        <h2 class="text-xl font-bold text-neutral-800 mb-2">Aktifkan Multi-Factor Authentication</h2>
        <p class="text-sm text-neutral-500 mb-6">
            Scan kode QR dengan aplikasi authenticator (Google Authenticator, Authy, dll.) untuk menambahkan akun KosKu.
        </p>

        <div class="mb-6">
            <div id="qr-code" class="mx-auto flex min-h-[200px] w-[200px] items-center justify-center"></div>
            <p id="qr-fallback" class="hidden mt-2 text-xs text-amber-600">
                QR gagal dimuat — salin kunci rahasia di bawah ke aplikasi authenticator secara manual.
            </p>
        </div>

        <div class="mb-6 p-4 bg-neutral-50 rounded-lg border border-neutral-100">
            <p class="text-xs font-semibold text-neutral-600 uppercase mb-2">Kunci Rahasia (Secret Key)</p>
            <p class="text-sm font-mono text-neutral-800 break-all mb-2"><?= esc($secret) ?></p>
            <p class="text-xs text-neutral-500">Salin kunci ini jika tidak dapat memindai kode QR.</p>
        </div>

        <div class="mb-6">
            <p class="text-xs font-semibold text-neutral-600 uppercase mb-2">Kode Verifikasi (6 digit)</p>
            <input type="text" id="mfa-code" class="input w-full text-center letter-spacing-widest" maxlength="6" placeholder="000000" autofocus>
        </div>

        <button onclick="verifyMfa()" class="btn-primary w-full">Aktifkan MFA</button>

        <p class="mt-4 text-xs text-neutral-400">
            Setelah diaktifkan, Anda akan diminta kode verifikasi setiap masuk ke admin/pengelola.
        </p>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs2@0.0.2/qrcode.min.js"></script>
<script>
(function () {
    var otpauth = <?= json_encode($otpauth, JSON_UNESCAPED_SLASHES) ?>;
    var el = document.getElementById('qr-code');

    if (window.QRCode) {
        try {
            new QRCode(el, {
                text: otpauth,
                width: 200,
                height: 200,
                correctLevel: QRCode.CorrectLevel.M,
            });
        } catch (e) {
            document.getElementById('qr-fallback').classList.remove('hidden');
        }
    } else {
        document.getElementById('qr-fallback').classList.remove('hidden');
    }
})();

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
