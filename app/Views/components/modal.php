<?php
/**
 * Komponen: Modal Form (wrapper modal yang dimuat via AJAX).
 *
 * Parameter:
 *   - $id       : string id elemen modal (default 'app-modal')
 *   - $title    : string judul modal
 *   - $body     : string isi body modal (HTML form)
 *   - $show     : bool apakah modal langsung ditampilkan (default false)
 */
?>
<div id="<?= esc($id ?? 'app-modal') ?>"
     class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 md:p-8"
     <?= ! empty($show) ? 'x-show="true"' : '' ?>>
    <div class="fixed inset-0 bg-neutral-900/60 backdrop-blur-sm" onclick="window.closeModal()"></div>
    <div class="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between border-b border-neutral-100 px-5 py-4 bg-neutral-50">
            <h3 id="modal-title" class="text-base font-bold text-neutral-800">
                <?= esc($title ?? 'Formulir') ?>
            </h3>
            <button onclick="window.closeModal()"
                class="flex h-9 w-9 items-center justify-center rounded-lg text-neutral-400 hover:bg-neutral-100 hover:text-neutral-600 transition">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
        <div class="p-6 overflow-y-auto max-h-[70vh]">
            <?= $body ?? '' ?>
        </div>
    </div>
</div>
