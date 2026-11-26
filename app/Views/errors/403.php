<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mx-auto max-w-lg py-20 text-center">
    <p class="text-7xl font-bold text-primary-600">403</p>
    <h1 class="mt-4 text-2xl font-bold text-slate-800">Akses ditolak</h1>
    <p class="mt-2 text-sm text-slate-500">Anda tidak memiliki izin untuk membuka halaman ini.</p>
    <a href="<?= site_url('/') ?>" class="btn-primary mt-6 inline-flex">Kembali ke beranda</a>
</div>

<?= $this->endSection() ?>
