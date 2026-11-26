<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<div class="text-center mb-8">
    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 mb-4">
        <i data-lucide="key-round" class="h-7 w-7"></i>
    </div>
    <h2 class="text-2xl font-bold text-neutral-800">Lupa Kata Sandi</h2>
    <p class="mt-2 text-sm text-neutral-500 leading-relaxed">
        Masukkan email akun Anda. Kami akan membuatkan tautan reset yang berlaku 1 jam.
    </p>
</div>

<form method="post" action="<?= site_url('forgot-password') ?>" class="space-y-5">
    <?= csrf_field() ?>

    <div class="space-y-2">
        <label class="label" for="email">Email</label>
        <div class="relative">
            <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-neutral-400 pointer-events-none"></i>
            <input class="input pl-10" type="email" id="email" name="email" placeholder="nama@email.com" required autofocus>
        </div>
    </div>

    <button type="submit" class="btn-primary w-full py-3">
        <span class="flex items-center justify-center gap-2">
            <i data-lucide="send" class="h-5 w-5"></i>
            <span>Kirim Tautan Reset</span>
        </span>
    </button>

    <a href="<?= site_url('login') ?>" class="block text-center text-sm font-medium text-indigo-600 hover:text-indigo-700">
        ← Kembali ke halaman masuk
    </a>
</form>

<script>lucide.createIcons();</script>

<?= $this->endSection() ?>
