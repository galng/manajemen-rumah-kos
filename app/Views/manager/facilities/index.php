<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Fasilitas</h1>
        <p class="mt-1 text-sm text-slate-500">Daftar fasilitas kamar dan umum yang tersedia.</p>
    </div>
    <button class="btn-primary" onclick="openModalForm({ title: 'Tambah Fasilitas', url: '/manager/facilities/create' })">
        + Tambah Fasilitas
    </button>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/facilities') ?>">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Kategori</th>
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
        { data: 'category', orderable: false },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[0, 'asc']],
});
</script>
<?= $this->endSection() ?>
