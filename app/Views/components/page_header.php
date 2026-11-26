<?php
/**
 * Komponen: Page Header (header halaman konsisten).
 *
 * Parameter:
 *   - $title    : string judul halaman (h1)
 *   - $subtitle : string|null keterangan kecil di bawah judul
 *   - $action   : string|null HTML tombol aksi (kanan)
 */
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">
            <?= esc($title ?? '') ?>
        </h1>
        <?php if (! empty($subtitle)): ?>
            <p class="mt-1 text-sm text-slate-500"><?= esc($subtitle) ?></p>
        <?php endif; ?>
    </div>
    <?php if (! empty($action)): ?>
        <div class="flex gap-2">
            <?= $action ?>
        </div>
    <?php endif; ?>
</div>
