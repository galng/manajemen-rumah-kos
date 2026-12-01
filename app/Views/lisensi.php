<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lisensi · KosKu</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #1e1b4b 0%, #312e81 55%, #4338ca 100%);
            color: #0f172a; padding: 24px;
        }
        .card {
            background: #fff; border-radius: 16px; max-width: 520px; width: 100%;
            padding: 32px; box-shadow: 0 25px 50px -12px rgba(0,0,0,.35);
        }
        .badge {
            display: inline-block; font-size: 12px; font-weight: 700; letter-spacing: .06em;
            text-transform: uppercase; padding: 4px 12px; border-radius: 999px; margin-bottom: 12px;
        }
        .ok   { background: #d1fae5; color: #047857; }
        .lock { background: #fee2e2; color: #b91c1c; }
        h1 { font-size: 22px; margin: 0 0 8px; }
        p  { font-size: 14.5px; line-height: 1.65; color: #475569; margin: 8px 0; }
        code { background: #f1f5f9; padding: 2px 6px; border-radius: 6px; font-size: 13px; }
        .actions { margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap; }
        a.btn {
            display: inline-block; text-decoration: none; font-size: 14px; font-weight: 600;
            padding: 10px 18px; border-radius: 10px;
        }
        .primary { background: #4f46e5; color: #fff; }
        .primary:hover { background: #4338ca; }
        .ghost { background: #f1f5f9; color: #334155; }
        .ghost:hover { background: #e2e8f0; }
        .foot { margin-top: 18px; font-size: 12.5px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="card">
        <?php if ($status['valid']): ?>
            <span class="badge ok">Lisensi Aktif</span>
            <h1>Aplikasi ini sudah diaktifkan</h1>
            <p>Tidak ada yang perlu dilakukan. Masuk untuk melanjutkan.</p>
            <div class="actions">
                <a class="btn primary" href="<?= site_url('/login') ?>">Masuk</a>
            </div>
        <?php else: ?>
            <span class="badge lock">Lisensi Belum Aktif</span>
            <h1>Aplikasi terkunci</h1>
            <p><strong><?= esc($reasonText) ?></strong></p>
            <p>
                Aplikasi ini memerlukan kode lisensi. Dapatkan kode tersebut dari pembuat aplikasi
                setelah pembayaran, lalu minta administrator memasukkannya di halaman lisensi.
            </p>
            <p>Hubungi pembuat: <code><?= esc($contact) ?></code></p>
            <div class="actions">
                <?php if ($isAdmin): ?>
                    <a class="btn primary" href="<?= site_url('admin/licenses') ?>">Buka Halaman Lisensi</a>
                <?php endif ?>
                <a class="btn ghost" href="<?= site_url('/login') ?>">Ke Halaman Masuk</a>
            </div>
        <?php endif ?>
        <p class="foot">KosKu · Manajemen Rumah Kos — lisensi diatur oleh berkas LICENSE dan docs/LISENSI.md.</p>
    </div>
</body>
</html>
