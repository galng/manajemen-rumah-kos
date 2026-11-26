<?= $this->extend('layouts/tenant') ?>
<?= $this->section('content') ?>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-lg font-bold text-slate-800">Buat Keluhan</h1>
        <p class="text-sm text-slate-500">Laporkan masalah kamar atau fasilitas kepada pengelola.</p>
    </div>
    <a href="/tenant/complaints" class="btn-secondary">← Kembali</a>
</div>

<div class="card p-5">
    <form class="ajax-form" method="post" action="/tenant/complaints" enctype="multipart/form-data">
        <div class="mb-4">
            <label class="label">Kategori</label>
            <select class="input" name="category" required autofocus>
                <option value="fasilitas">Fasilitas (AC, lampu, kamar mandi, dll)</option>
                <option value="kebersihan">Kebersihan</option>
                <option value="keamanan">Keamanan</option>
                <option value="kebisingan">Kebisingan</option>
                <option value="lainnya">Lainnya</option>
            </select>
        </div>
        <div class="mb-4">
            <label class="label">Prioritas</label>
            <select class="input" name="priority" required>
                <option value="rendah">Rendah</option>
                <option value="sedang">Sedang</option>
                <option value="tinggi">Tinggi</option>
                <option value="darurat">Darurat</option>
            </select>
        </div>
        <div class="mb-4">
            <label class="label">Judul</label>
            <input class="input" type="text" name="title" placeholder="Contoh: AC bocor menetes" required>
        </div>
        <div class="mb-4">
            <label class="label">Deskripsi</label>
            <textarea class="input" name="description" rows="4" placeholder="Ceritakan masalah yang Anda alami..." required></textarea>
        </div>
        <div class="mb-4">
            <label class="label">Foto (opsional)</label>
            <input class="input" type="file" name="photo" accept="image/*">
            <p class="text-xs text-slate-500">Foto membantu pengelola memahami masalah. Maks 2 MB.</p>
        </div>
        <div class="flex justify-end gap-2">
            <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
            <button type="submit" class="btn-primary">Kirim Keluhan</button>
        </div>
    </form>
</div>

<?= $this->endSection() ?>
