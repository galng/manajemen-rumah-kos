<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Pengelola</h1>
        <p class="mt-1 text-sm text-slate-500">Akun pengelola beserta properti yang ditugaskan.</p>
    </div>
    <a href="<?= site_url('admin/managers/create') ?>" class="btn-primary">+ Tambah Pengelola</a>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full" data-url="<?= site_url('api/datatable/managers') ?>">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Properti</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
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
        { data: 'name', orderable: true },
        { data: 'email', orderable: true },
        { data: 'phone' },
        { data: 'properties' },
        { data: 'status' },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[0, 'asc']],
});

// Aksi dari tabel (DataTable menghasilkan .action-post dengan href POST)
</script>
<?= $this->endSection() ?>
