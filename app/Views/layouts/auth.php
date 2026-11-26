<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Masuk') ?> · KosKu</title>
    <meta name="description" content="Masuk ke sistem manajemen rumah kos KosKu">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-neutral-50">
    <div class="flex min-h-screen flex-col lg:flex-row">
        <!-- Panel kiri (branding) -->
        <div class="hidden w-1/2 bg-indigo-600 lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="flex items-center gap-3 text-white mb-8">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/20 text-lg font-bold">
                    <i data-lucide="building-2" class="h-5 w-5"></i>
                </div>
                <span class="text-xl font-bold tracking-tight">KosKu</span>
            </div>
            <div>
                <h1 class="text-3xl font-bold leading-snug text-white">Kelola rumah kos Anda dalam satu sistem.</h1>
                <p class="mt-4 max-w-lg text-indigo-100 leading-relaxed">
                    Kamar, penghuni, kontrak, tagihan, pembayaran, deposit, keluhan, inventaris, dan laporan — untuk satu atau banyak properti sekaligus.
                </p>
            </div>
            <div class="flex items-center gap-3 text-indigo-100 text-sm mt-auto">
                <i data-lucide="shield-check" class="h-4 w-4"></i>
                <span>Data terenkripsi dan terlindungi</span>
            </div>
            <p class="text-indigo-200 text-sm">&copy; <?= date('Y') ?> KosKu · Manajemen Rumah Kos</p>
        </div>

        <!-- Panel kanan (form login) -->
        <div class="flex flex-1 items-center justify-center p-6 lg:p-12">
            <div class="w-full max-w-md">
                <div class="mb-8 flex items-center justify-between">
                    <div class="flex items-center gap-3 lg:hidden">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-600 text-lg font-bold text-white">
                            <i data-lucide="building-2" class="h-5 w-5"></i>
                        </div>
                        <span class="text-xl font-bold text-neutral-800">KosKu</span>
                    </div>
                    <a href="<?= site_url('/') ?>" class="hidden lg:flex items-center gap-2 text-sm font-medium text-neutral-500 hover:text-neutral-700 transition">
                        <i data-lucide="arrow-left" class="h-4 w-4"></i>
                        Kembali ke beranda
                    </a>
                </div>

                <div class="card p-7 shadow-xl">
                    <div class="text-center mb-7">
                        <h2 class="text-2xl font-bold text-neutral-800">Masuk</h2>
                        <p class="text-sm text-neutral-500 mt-1">Selamat datang kembali. Silakan masuk ke akun Anda.</p>
                    </div>

                    <?= $this->renderSection('content') ?>

                    <div class="mt-6 text-center text-sm text-neutral-600">
                        Belum memiliki akun? <a href="#" class="text-indigo-600 hover:text-indigo-700 font-medium">Hubungi pengelola</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php if ($error ?? null): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Gagal masuk',
            text: <?= json_encode($error) ?>,
            confirmButtonColor: '#4f46e5',
            customClass: { confirmButton: 'btn btn-primary' }
        });
    </script>
    <?php endif; ?>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
