<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Tipe Kamar</h1>
        <p class="mt-1 text-sm text-slate-500">Kelola tipe kamar, harga sewa, dan fasilitas standar per tipe.</p>
    </div>
    <button class="btn-primary" onclick="openModalForm({ title: 'Tambah Tipe Kamar', url: '/manager/room-types/create' })">
        + Tambah Tipe Kamar
    </button>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/room_types') ?>">
            <thead>
                <tr>
                    <th>Nama Tipe</th>
                    <th class="text-right min-w-[120px]">Harga / Bulan</th>
                    <th class="text-center w-20">Kapasitas</th>
                    <th class="text-center w-20">Kamar</th>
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
        { data: 'price', orderable: false, className: 'text-right' },
        { data: 'capacity', orderable: false, className: 'text-center' },
        { data: 'rooms', orderable: false, className: 'text-center' },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[0, 'asc']],
});
</script>
<?= $this->endSection() ?>
