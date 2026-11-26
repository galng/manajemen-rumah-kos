<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>
<?php
    $errors   = $errors ?? [];
    $disabled = service('request')->getGet('disabled') !== null;
    $showDemo = ENVIRONMENT !== 'production'; // akun demo tidak tampil di server produksi

    // CAPTCHA adaptif: muncul setelah gagal login berulang
    $captchaRequired = session()->get('captcha_required') === true;
    $captchaCfg      = config('Captcha');
    $captchaChallenge = session()->get('captcha_challenge');
    $useTurnstile    = $captchaRequired && $captchaCfg->turnstileSiteKey !== '';
    $useChallenge    = $captchaRequired && ! $useTurnstile && is_array($captchaChallenge);
?>

<!-- Pesan galat umum -->
<?php if (! empty($error)): ?>
<div role="alert" class="mb-6 flex items-start gap-3 rounded-xl border border-red-100 bg-red-50 p-4 text-red-700">
    <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
    <p class="text-sm leading-relaxed"><?= esc($error) ?></p>
</div>
<?php endif; ?>

<!-- Akun dinonaktifkan -->
<?php if ($disabled): ?>
<div role="alert" class="mb-6 flex items-start gap-3 rounded-xl border border-amber-100 bg-amber-50 p-4 text-amber-800">
    <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0"></i>
    <p class="text-sm leading-relaxed">Akun Anda dinonaktifkan. Hubungi administrator untuk mengaktifkannya kembali.</p>
</div>
<?php endif; ?>

<form method="post" action="<?= site_url('login') ?>" class="space-y-5" id="form-login" novalidate>
    <?= csrf_field() ?>

    <!-- Email -->
    <div class="space-y-1.5">
        <label class="label" for="email">Email</label>
        <div class="relative">
            <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-neutral-400 pointer-events-none"></i>
            <input class="input pl-10 <?= isset($errors['email']) ? 'border-red-400 focus:ring-red-500' : '' ?>"
                   type="email" id="email" name="email"
                   placeholder="nama@email.com"
                   value="<?= esc(old('email')) ?>"
                   inputmode="email" enterkeyhint="next"
                   autocomplete="username" autocapitalize="none" spellcheck="false"
                   style="height:3rem;font-size:1rem;border-radius:.75rem"
                   required autofocus
                   <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>>
        </div>
        <?php if (isset($errors['email'])): ?>
            <p id="email-error" class="form-error flex items-center gap-1.5">
                <i data-lucide="circle-alert" class="h-4 w-4 shrink-0"></i><?= esc($errors['email']) ?>
            </p>
        <?php endif; ?>
    </div>

    <!-- Kata sandi -->
    <div class="space-y-1.5">
        <div class="flex items-center justify-between">
            <label class="label" for="password">Kata sandi</label>
            <a href="<?= site_url('forgot-password') ?>"
               class="rounded text-sm font-medium text-indigo-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                Lupa kata sandi?
            </a>
        </div>
        <div class="relative">
            <i data-lucide="lock" class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-neutral-400 pointer-events-none"></i>
            <input class="input pl-10 pr-12 <?= isset($errors['password']) ? 'border-red-400 focus:ring-red-500' : '' ?>"
                   type="password" id="password" name="password"
                   placeholder="Masukkan kata sandi"
                   enterkeyhint="go" autocomplete="current-password" required
                   style="height:3rem;font-size:1rem;border-radius:.75rem"
                   <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="password-error"' : '' ?>>
            <button type="button" id="toggle-password"
                    class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-xl text-neutral-400 transition hover:text-neutral-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                    aria-label="Tampilkan kata sandi" aria-pressed="false">
                <i data-lucide="eye-off" class="h-5 w-5" id="eye-icon"></i>
            </button>
        </div>
        <p id="caps-hint" class="hidden items-center gap-1.5 text-xs text-amber-600" role="status">
            <i data-lucide="arrow-big-up" class="h-4 w-4 shrink-0"></i>Caps Lock sedang aktif.
        </p>
        <?php if (isset($errors['password'])): ?>
            <p id="password-error" class="form-error flex items-center gap-1.5">
                <i data-lucide="circle-alert" class="h-4 w-4 shrink-0"></i><?= esc($errors['password']) ?>
            </p>
        <?php endif; ?>
    </div>

    <!-- Ingat saya -->
    <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-sm text-neutral-600">
        <input type="checkbox" name="remember" value="1"
               class="h-4 w-4 rounded border-neutral-300 text-indigo-600 focus:ring-indigo-500"
               style="width:1.25rem;height:1.25rem">
        <span>Ingat saya di perangkat ini</span>
    </label>

    <!-- CAPTCHA adaptif (muncul setelah gagal berulang) -->
    <?php if ($captchaRequired): ?>
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 space-y-3" id="captcha-box">
        <p class="flex items-center gap-2 text-sm font-medium text-amber-800">
            <i data-lucide="shield-alert" class="h-4 w-4 shrink-0"></i>
            Verifikasi tambahan diperlukan
        </p>
        <?php if ($useTurnstile): ?>
            <div class="cf-turnstile" data-sitekey="<?= esc($captchaCfg->turnstileSiteKey) ?>" data-theme="light"></div>
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        <?php elseif ($useChallenge): ?>
            <label for="captcha_answer" class="label">
                Berapa hasil dari <span class="font-semibold text-amber-900"><?= esc($captchaChallenge['q']) ?>?</span>
            </label>
            <input type="text" name="captcha_answer" id="captcha_answer" class="input w-full"
                   inputmode="numeric" autocomplete="off" maxlength="3"
                   placeholder="Jawaban" required>
        <?php else: ?>
            <p class="text-xs text-amber-700">Tantangan kedaluwarsa. Muat ulang halaman lalu coba lagi.</p>
        <?php endif ?>
    </div>
    <?php endif ?>

    <!-- Tombol masuk -->
    <button type="submit" id="btn-login"
            class="btn-primary w-full py-3 flex items-center justify-center gap-2"
            style="height:3rem;font-size:1rem;border-radius:.75rem">
        <i data-lucide="log-in" class="h-5 w-5" id="btn-icon"></i>
        <span id="btn-text">Masuk</span>
    </button>
</form>

<?php if ($showDemo): ?>
<!-- Akun demo: ketuk untuk mengisi otomatis (hanya di lingkungan non-produksi) -->
<details class="group mt-8 rounded-2xl border border-neutral-200 bg-neutral-50/60">
    <summary class="flex min-h-[48px] cursor-pointer list-none items-center justify-between gap-3 px-4 text-sm font-medium text-neutral-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 rounded-2xl">
        <span class="flex items-center gap-2"><i data-lucide="flask-conical" class="h-4 w-4"></i>Coba dengan akun demo</span>
        <i data-lucide="chevron-down" class="h-4 w-4 transition group-open:rotate-180"></i>
    </summary>
    <div class="grid grid-cols-1 gap-2 px-4 pb-4 sm:grid-cols-3">
        <button type="button" data-demo-email="admin@kos.local"
                class="rounded-xl border border-indigo-100 bg-indigo-50 p-3 text-left transition hover:border-indigo-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
            <span class="block text-sm font-semibold text-indigo-900">Admin</span>
            <span class="block truncate text-xs text-indigo-600">admin@kos.local</span>
        </button>
        <button type="button" data-demo-email="pengelola@kos.local"
                class="rounded-xl border border-blue-100 bg-blue-50 p-3 text-left transition hover:border-blue-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
            <span class="block text-sm font-semibold text-blue-900">Pengelola</span>
            <span class="block truncate text-xs text-blue-600">pengelola@kos.local</span>
        </button>
        <button type="button" data-demo-email="penghuni1@kos.local"
                class="rounded-xl border border-emerald-100 bg-emerald-50 p-3 text-left transition hover:border-emerald-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
            <span class="block text-sm font-semibold text-emerald-900">Penghuni</span>
            <span class="block truncate text-xs text-emerald-600">penghuni1@kos.local</span>
        </button>
        <p class="text-xs text-neutral-500 sm:col-span-3">Kata sandi semua akun demo: <code class="rounded bg-white px-1.5 py-0.5 text-neutral-700">password</code></p>
    </div>
</details>
<?php endif; ?>

<script>
(function () {
    var form   = document.getElementById('form-login');
    var email  = document.getElementById('email');
    var pass   = document.getElementById('password');
    var toggle = document.getElementById('toggle-password');
    var eye    = document.getElementById('eye-icon');
    var caps   = document.getElementById('caps-hint');
    var btn    = document.getElementById('btn-login');
    var btnTxt = document.getElementById('btn-text');
    var btnIco = document.getElementById('btn-icon');

    function icons() { if (window.lucide) { window.lucide.createIcons(); } }

    // Tampilkan / sembunyikan kata sandi
    toggle.addEventListener('click', function () {
        var show = pass.type === 'password';
        pass.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(show));
        toggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        eye.setAttribute('data-lucide', show ? 'eye' : 'eye-off');
        icons();
        pass.focus();
    });

    // Peringatan Caps Lock
    function checkCaps(e) {
        var on = e.getModifierState && e.getModifierState('CapsLock');
        caps.classList.toggle('hidden', !on);
        caps.classList.toggle('flex', !!on);
    }
    pass.addEventListener('keydown', checkCaps);
    pass.addEventListener('keyup', checkCaps);
    pass.addEventListener('blur', function () { caps.classList.add('hidden'); caps.classList.remove('flex'); });

    // Akun demo: isi email lalu fokus ke kata sandi
    document.querySelectorAll('[data-demo-email]').forEach(function (b) {
        b.addEventListener('click', function () {
            email.value = b.getAttribute('data-demo-email');
            pass.value = 'password';
            pass.focus();
        });
    });

    // Cegah kirim ganda + keadaan memuat
    form.addEventListener('submit', function (e) {
        if (!form.checkValidity()) { return; }
        if (btn.disabled) { e.preventDefault(); return; }
        btn.disabled = true;
        btn.setAttribute('aria-busy', 'true');
        btnTxt.textContent = 'Memproses...';
        btnIco.outerHTML = '<svg class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>';
    });

    // Kembalikan tombol bila halaman dipulihkan lewat tombol Kembali peramban
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) { window.location.reload(); }
    });

    icons();
})();
</script>

<?= $this->endSection() ?>