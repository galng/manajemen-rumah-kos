<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<div class="text-center mb-8">
    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-600 mb-4">
        <i data-lucide="shield-alert" class="h-7 w-7"></i>
    </div>
    <h2 class="text-2xl font-bold text-neutral-800">Ganti Kata Sandi</h2>
    <p class="mt-2 text-sm text-neutral-500">Anda diminta mengganti kata sandi bawaan sebelum melanjutkan.</p>
</div>

<form method="post" action="<?= site_url('change-password') ?>" class="space-y-5">
    <?= csrf_field() ?>

    <div class="space-y-2">
        <label class="label" for="current_password">Kata Sandi Saat Ini</label>
        <div class="relative">
            <i data-lucide="lock" class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-neutral-400 pointer-events-none"></i>
            <input class="input pl-10" type="password" id="current_password" name="current_password" required autofocus
                   placeholder="Masukkan kata sandi saat ini">
        </div>
        <?php if (! empty($errors['current_password'])): ?>
            <p class="form-error"><?= esc($errors['current_password']) ?></p>
        <?php endif; ?>
    </div>

    <div class="space-y-2">
        <label class="label" for="password">Kata Sandi Baru</label>
        <div class="relative">
            <i data-lucide="key-round" class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-neutral-400 pointer-events-none"></i>
            <input class="input pl-10" type="password" id="password" name="password" minlength="8" required
                   placeholder="Minimal 8 karakter">
        </div>
        <p class="text-xs text-neutral-400">Minimal 8 karakter. Gunakan kombinasi huruf, angka, dan simbol.</p>
        <?php if (! empty($errors['password'])): ?>
            <p class="form-error"><?= esc($errors['password']) ?></p>
        <?php endif; ?>
    </div>

    <div class="space-y-2">
        <label class="label" for="password_confirm">Ulangi Kata Sandi Baru</label>
        <div class="relative">
            <i data-lucide="key-round" class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-neutral-400 pointer-events-none"></i>
            <input class="input pl-10" type="password" id="password_confirm" name="password_confirm" minlength="8" required
                   placeholder="Ulangi kata sandi baru">
        </div>
        <?php if (! empty($errors['password_confirm'])): ?>
            <p class="form-error"><?= esc($errors['password_confirm']) ?></p>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn-primary w-full py-3">
        <span class="flex items-center justify-center gap-2">
            <i data-lucide="check-circle" class="h-5 w-5"></i>
            <span>Simpan & Lanjutkan</span>
        </span>
    </button>
</form>

<script>lucide.createIcons();</script>

<?= $this->endSection() ?>
