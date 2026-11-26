<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<div class="text-center mb-8">
    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 mb-4">
        <i data-lucide="lock" class="h-7 w-7"></i>
    </div>
    <h2 class="text-2xl font-bold text-neutral-800">Atur Ulang Kata Sandi</h2>
    <p class="mt-2 text-sm text-neutral-500">Masukkan kata sandi baru Anda.</p>
</div>

<?php if (! empty($error)): ?>
<div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-100 text-red-700 flex items-start gap-3">
    <i data-lucide="alert-circle" class="h-5 w-5 shrink-0 mt-0.5"></i>
    <div class="text-sm leading-relaxed"><?= esc($error) ?></div>
</div>
<?php endif; ?>

<?php if (empty($error)): ?>
<form method="post" action="<?= site_url('reset-password') ?>" class="space-y-5">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= esc($token) ?>">

    <div class="space-y-2">
        <label class="label" for="password">Kata Sandi Baru</label>
        <div class="relative">
            <i data-lucide="lock" class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-neutral-400 pointer-events-none"></i>
            <input class="input pl-10" type="password" id="password" name="password" minlength="8" required autofocus
                   placeholder="Minimal 8 karakter">
        </div>
        <p class="text-xs text-neutral-400">Minimal 8 karakter.</p>
    </div>

    <div class="space-y-2">
        <label class="label" for="password_confirm">Ulangi Kata Sandi</label>
        <div class="relative">
            <i data-lucide="lock-keyhole" class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-neutral-400 pointer-events-none"></i>
            <input class="input pl-10" type="password" id="password_confirm" name="password_confirm" minlength="8" required
                   placeholder="Ulangi kata sandi">
        </div>
    </div>

    <button type="submit" class="btn-primary w-full py-3">
        <span class="flex items-center justify-center gap-2">
            <i data-lucide="check-circle" class="h-5 w-5"></i>
            <span>Simpan Kata Sandi</span>
        </span>
    </button>
</form>
<?php else: ?>
<a href="<?= site_url('login') ?>" class="btn-secondary w-full">← Kembali ke halaman masuk</a>
<?php endif; ?>

<script>lucide.createIcons();</script>

<?= $this->endSection() ?>
