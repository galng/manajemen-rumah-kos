<?php
/**
 * Landing page publik — halaman utama aplikasi sebelum login.
 * Menampilkan fitur utama dan CTA menuju halaman login.
 */
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KosKu — Sistem Manajemen Rumah Kos</title>
    <meta name="description" content="Kelola kamar, penghuni, kontrak, tagihan, pembayaran, dan laporan rumah kos dalam satu sistem terpadu.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
        .hero-gradient {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #6366f1 100%);
        }
        .feature-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px -12px rgba(79, 70, 229, 0.15);
        }
        .feature-card { transition: all 0.3s ease; }
    </style>
</head>
<body class="bg-white text-neutral-900 antialiased">

    <!-- Navbar -->
    <nav class="sticky top-0 z-50 border-b border-neutral-100 bg-white/80 backdrop-blur-lg">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/25">
                    <i data-lucide="building-2" class="h-5 w-5"></i>
                </div>
                <span class="text-xl font-extrabold tracking-tight text-neutral-900">KosKu</span>
            </div>
            <div class="flex items-center gap-3">
                <a href="<?= site_url('login') ?>"
                   class="btn-secondary text-sm">
                    Masuk
                </a>
                <a href="<?= site_url('login') ?>"
                   class="btn-primary text-sm">
                    Coba Sekarang
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero -->
    <section class="hero-gradient relative overflow-hidden">
        <!-- Decorative elements -->
        <div class="absolute inset-0 overflow-hidden">
            <div class="absolute -top-40 -right-40 h-80 w-80 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute -bottom-40 -left-40 h-80 w-80 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute top-1/2 left-1/2 h-96 w-96 -translate-x-1/2 -translate-y-1/2 rounded-full bg-white/5 blur-3xl"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-32">
            <div class="mx-auto max-w-3xl text-center">
                <div class="mb-6 inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-2 text-sm font-medium text-white backdrop-blur">
                    <i data-lucide="sparkles" class="h-4 w-4"></i>
                    <span>Sistem Manajemen Rumah Kos Modern</span>
                </div>
                <h1 class="text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">
                    Kelola Rumah Kos<br>
                    <span class="text-indigo-200">Lebih Mudah & Terorganisir</span>
                </h1>
                <p class="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-indigo-100">
                    Satu sistem untuk mengelola kamar, penghuni, kontrak, tagihan, pembayaran,
                    deposit, keluhan, inventaris, dan laporan — untuk satu atau banyak properti sekaligus.
                </p>
                <div class="mt-10 flex flex-col items-center gap-4 sm:flex-row sm:justify-center">
                    <a href="<?= site_url('login') ?>"
                       class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-8 py-4 text-base font-bold text-indigo-700 shadow-xl shadow-indigo-900/20 transition hover:bg-indigo-50 sm:w-auto">
                        <i data-lucide="log-in" class="h-5 w-5"></i>
                        Mulai Kelola Sekarang
                    </a>
                    <a href="#fitur"
                       class="inline-flex w-full items-center justify-center gap-2 rounded-xl border-2 border-white/30 px-8 py-4 text-base font-semibold text-white backdrop-blur transition hover:bg-white/10 sm:w-auto">
                        Lihat Fitur
                        <i data-lucide="chevron-down" class="h-5 w-5"></i>
                    </a>
                </div>
            </div>

            <!-- Stats -->
            <div class="mx-auto mt-16 grid max-w-3xl grid-cols-3 gap-8 border-t border-white/20 pt-10">
                <div class="text-center">
                    <p class="text-3xl font-extrabold text-white">3</p>
                    <p class="mt-1 text-sm text-indigo-200">Role Pengguna</p>
                </div>
                <div class="text-center">
                    <p class="text-3xl font-extrabold text-white">15+</p>
                    <p class="mt-1 text-sm text-indigo-200">Modul Fitur</p>
                </div>
                <div class="text-center">
                    <p class="text-3xl font-extrabold text-white">100%</p>
                    <p class="mt-1 text-sm text-indigo-200">Responsive</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Fitur -->
    <section id="fitur" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">Fitur Unggulan</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-neutral-900 sm:text-4xl">
                Semua yang Anda Butuhkan
            </h2>
            <p class="mt-4 text-lg text-neutral-500">
                Dirancang khusus untuk pengelola rumah kos modern dengan fitur lengkap dan mudah digunakan.
            </p>
        </div>

        <div class="mt-16 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php
            $features = [
                ['layout-grid', 'Denah Kamar', 'Visualisasi denah kamar per lantai dengan status real-time: tersedia, terisi, perawatan, atau nonaktif.', 'bg-indigo-50 text-indigo-600'],
                ['users', 'Manajemen Penghuni', 'Data lengkap penghuni: identitas, kontak darurat, foto, dokumen, dan status keanggotaan.', 'bg-blue-50 text-blue-600'],
                ['file-text', 'Kontrak Digital', 'Buat, perpanjang, dan akhiri kontrak dengan otomatisasi nomor kontrak dan PDF.', 'bg-purple-50 text-purple-600'],
                ['receipt', 'Tagihan Otomatis', 'Generate tagihan bulanan otomatis dengan deduplikasi, diskon, denda, dan pembayaran sebagian.', 'bg-emerald-50 text-emerald-600'],
                ['credit-card', 'Pembayaran', 'Verifikasi pembayaran transfer, tunai, dan e-wallet dengan bukti pembayaran.', 'bg-amber-50 text-amber-600'],
                ['wallet', 'Deposit & Refund', 'Kelola deposit penghuni: terima, potong kerusakan, dan refund dengan perhitungan otomatis.', 'bg-rose-50 text-rose-600'],
                ['message-circle', 'Keluhan & Perawatan', 'Sistem tiket keluhan dengan update status, prioritas, dan tracking perawatan preventif/korektif.', 'bg-cyan-50 text-cyan-600'],
                ['zap', 'Meteran Listrik & Air', 'Pencatatan meteran per kamar per periode dengan perhitungan tagihan otomatis.', 'bg-orange-50 text-orange-600'],
                ['package', 'Inventaris', 'Tracking barang dengan kode unik, stok, kondisi, dan riwayat perpindahan.', 'bg-teal-50 text-teal-600'],
                ['bar-chart-3', 'Laporan & Ekspor', 'Laporan pendapatan, pengeluaran, okupansi, dan utilitas. Ekspor PDF dan CSV.', 'bg-indigo-50 text-indigo-600'],
                ['building-2', 'Multi-Properti', 'Kelola banyak rumah kos dengan switcher properti dan cakupan akses per pengelola.', 'bg-violet-50 text-violet-600'],
                ['shield-check', 'Keamanan Berlapis', 'Dua lapis otorisasi, proteksi IDOR, CSRF, session management, dan audit log lengkap.', 'bg-slate-50 text-slate-600'],
            ];
            foreach ($features as [$icon, $title, $desc, $color]): ?>
            <div class="feature-card group rounded-2xl border border-neutral-100 bg-white p-6">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl <?= $color ?> transition group-hover:scale-110">
                    <i data-lucide="<?= $icon ?>" class="h-6 w-6"></i>
                </div>
                <h3 class="mt-4 text-base font-bold text-neutral-900"><?= $title ?></h3>
                <p class="mt-2 text-sm leading-relaxed text-neutral-500"><?= $desc ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Role -->
    <section class="bg-neutral-50 py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">Untuk Siapa</p>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-neutral-900 sm:text-4xl">
                    Tiga Peran, Satu Sistem
                </h2>
            </div>

            <div class="mt-16 grid grid-cols-1 gap-8 md:grid-cols-3">
                <?php
                $roles = [
                    ['shield', 'Admin', 'Pemilik & Super Admin', 'Mengelola properti, pengelola, pengaturan sistem, laporan global, dan audit log.', 'bg-indigo-600'],
                    ['user-cog', 'Pengelola', 'Manajer Properti', 'Mengelola operasional harian: kamar, penghuni, kontrak, tagihan, pembayaran, dan keluhan.', 'bg-blue-600'],
                    ['user', 'Penghuni', 'Tenant / Penyewa', 'Akses portal untuk melihat tagihan, membayar, mengajukan keluhan, dan mengelola profil.', 'bg-emerald-600'],
                ];
                foreach ($roles as [$icon, $title, $subtitle, $desc, $color]): ?>
                <div class="rounded-2xl border border-neutral-200 bg-white p-8 text-center">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl <?= $color ?> text-white shadow-lg">
                        <i data-lucide="<?= $icon ?>" class="h-8 w-8"></i>
                    </div>
                    <h3 class="mt-5 text-xl font-bold text-neutral-900"><?= $title ?></h3>
                    <p class="mt-1 text-sm font-medium text-indigo-600"><?= $subtitle ?></p>
                    <p class="mt-3 text-sm leading-relaxed text-neutral-500"><?= $desc ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="hero-gradient relative overflow-hidden py-20">
        <div class="absolute inset-0 overflow-hidden">
            <div class="absolute -top-20 right-0 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute -bottom-20 left-0 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
        </div>
        <div class="relative mx-auto max-w-3xl px-4 text-center sm:px-6 lg:px-8">
            <h2 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                Siap Mengelola Rumah Kos Anda?
            </h2>
            <p class="mx-auto mt-4 max-w-xl text-lg text-indigo-100">
                Masuk ke akun Anda dan mulai kelola semua aspek rumah kos dalam satu dashboard terpadu.
            </p>
            <div class="mt-8 flex flex-col items-center gap-4 sm:flex-row sm:justify-center">
                <a href="<?= site_url('login') ?>"
                   class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-8 py-4 text-base font-bold text-indigo-700 shadow-xl shadow-indigo-900/20 transition hover:bg-indigo-50 sm:w-auto">
                    <i data-lucide="log-in" class="h-5 w-5"></i>
                    Masuk ke Akun
                </a>
                <a href="<?= site_url('forgot-password') ?>"
                   class="inline-flex w-full items-center justify-center gap-2 rounded-xl border-2 border-white/30 px-8 py-4 text-base font-semibold text-white backdrop-blur transition hover:bg-white/10 sm:w-auto">
                    Lupa Kata Sandi?
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="border-t border-neutral-200 bg-white py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col items-center justify-between gap-6 md:flex-row">
                <div class="flex items-center gap-3">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
                        <i data-lucide="building-2" class="h-4 w-4"></i>
                    </div>
                    <span class="font-bold text-neutral-900">KosKu</span>
                </div>
                <p class="text-sm text-neutral-400">
                    &copy; <?= date('Y') ?> KosKu · Sistem Manajemen Rumah Kos
                </p>
                <div class="flex items-center gap-4 text-sm text-neutral-400">
                    <span class="flex items-center gap-1.5">
                        <i data-lucide="shield-check" class="h-4 w-4 text-emerald-500"></i>
                        Aman & Terlindungi
                    </span>
                </div>
            </div>
        </div>
    </footer>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
