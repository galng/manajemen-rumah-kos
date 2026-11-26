<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Properti</h1>
        <p class="mt-1 text-sm text-slate-500">Daftar seluruh kos yang dikelola.</p>
    </div>
    <a href="<?= site_url('admin/properties/create') ?>" class="btn-primary">+ Tambah Properti</a>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full" data-url="<?= site_url('api/datatable/properties') ?>">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Kota</th>
                    <th>Telepon</th>
                    <th>Kamar</th>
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
        { data: 'code' },
        { data: 'name' },
        { data: 'city' },
        { data: 'phone' },
        { data: 'rooms' },
        { data: 'status' },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[1, 'asc']],
});
</script>
<?= $this->endSection() ?>
