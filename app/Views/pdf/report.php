<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?= esc($title) ?></title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        .meta { color: #6b7280; font-size: 10px; margin-bottom: 14px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 5px 6px; text-align: left; }
        th { background: #f3f4f6; font-size: 10px; }
        td.num, th.num { text-align: right; }
    </style>
</head>
<body>
    <h1><?= esc($title) ?></h1>
    <div class="meta">
        Cakupan: <?= esc($scope ?? 'Semua Properti') ?><br>
        Periode: <?= esc($range ?? '-') ?> &middot; Dicetak: <?= tanggal_id(date('Y-m-d')) ?>
    </div>

    <?php if (! empty($headers)): ?>
        <table>
            <thead>
                <tr>
                    <?php foreach ($headers as $h): ?>
                        <th><?= esc(is_array($h) ? ($h['label'] ?? '') : $h) ?></th>
                    <?php endforeach ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows ?? [] as $row): ?>
                    <tr>
                        <?php foreach (array_values($row) as $cell): ?>
                            <td><?= esc(is_array($cell) ? ($cell['value'] ?? '') : $cell) ?></td>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="<?= count($headers) ?>" style="text-align:center; color:#9ca3af;">Tidak ada data</td></tr>
                <?php endif ?>
            </tbody>
        </table>
    <?php endif ?>
</body>
</html>
