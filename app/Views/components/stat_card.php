<?php
/**
 * Komponen: Stat Card (kartu angka ringkasan dashboard).
 *
 * Parameter yang diterima dari view pemanggil:
 *   - $icon       : string HTML ikon (Lucide SVG atau teks)
 *   - $label      : string label keterangan
 *   - $value      : string nilai besar (diformat pemanggil, mis. rupiah())
 *   - $valueClass : string kelas warna teks nilai (default text-slate-800)
 *   - $bgClass    : string kelas latar ikon (default bg-primary-100 text-primary-700)
 *   - $subLabel   : string|null label kecil di bawah nilai
 *   - $subValue   : string|null nilai kecil di samping subLabel
 */
?>
<div class="stat-card">
    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg
           <?= esc($bgClass ?? 'bg-primary-100 text-primary-700') ?>">
        <?= $icon ?? '' ?>
    </div>
    <div>
        <p class="text-sm text-slate-500"><?= esc($label ?? '') ?></p>
        <p class="mt-1 text-2xl font-bold
           <?= esc($valueClass ?? 'text-slate-800') ?>">
            <?= esc($value ?? '') ?>
        </p>
        <?php if (! empty($subLabel)): ?>
            <p class="text-xs text-slate-400 mt-0.5">
                <?= esc($subLabel) ?>
                <?= ! empty($subValue) ? '<span class="font-medium text-slate-500">' . esc($subValue) . '</span>' : '' ?>
            </p>
        <?php endif; ?>
    </div>
</div>
