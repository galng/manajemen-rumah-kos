<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?= view('components/page_header', [
    'title'    => 'Inventaris',
    'subtitle' => 'Aset per kamar/properti, kuantitas, kondisi, dan mutasi stok.',
    'action'   => '<button class="btn-primary" onclick="openModalForm({ title: \'Tambah Inventaris\', url: \'/manager/inventory/create\' })">+ Tambah Barang</button>',
], ['saveData' => false]) ?>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/inventory') ?>">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Kamar</th>
                    <th class="text-right">Qty</th>
                    <th class="text-center">Kondisi</th>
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
        { data: 'code', orderable: false },
        { data: 'name', orderable: false },
        { data: 'category', orderable: false },
        { data: 'room', orderable: false },
        { data: 'quantity', orderable: false, className: 'text-right' },
        { data: 'condition', orderable: false, className: 'text-center' },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[0, 'asc']],
});
</script>
<?= $this->endSection() ?>
