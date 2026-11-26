<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Log Aktivitas</h1>
        <p class="mt-1 text-sm text-slate-500">Jejak tindakan penting pada seluruh sistem.</p>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full" data-url="<?= site_url('api/datatable/logs') ?>">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Modul</th>
                    <th>Aksi</th>
                    <th>Record</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
initDataTable('#data-table', {
    columns: [
        { data: 'time', orderable: true },
        { data: 'user' },
        { data: 'module' },
        { data: 'action' },
        { data: 'record_id' },
        { data: 'ip' },
    ],
    order: [[0, 'desc']],
});
</script>
<?= $this->endSection() ?>
