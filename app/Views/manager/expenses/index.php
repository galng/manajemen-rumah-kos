<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?= view('components/page_header', [
    'title'    => 'Pengeluaran',
    'subtitle' => 'Catatan pengeluaran operasional per properti dan kategori.',
    'action'   => '<button class="btn-primary" onclick="openModalForm({ title: \'Tambah Pengeluaran\', url: \'/manager/expenses/create\' })">+ Tambah Pengeluaran</button>',
], ['saveData' => false]) ?>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/expenses') ?>">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Deskripsi</th>
                    <th>Vendor</th>
                    <th class="text-right">Jumlah</th>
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
        { data: 'date', orderable: true },
        { data: 'category', orderable: true },
        { data: 'description', orderable: false },
        { data: 'vendor', orderable: false },
        { data: 'amount', orderable: false, className: 'text-right' },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[0, 'desc']],
});
</script>
<?= $this->endSection() ?>
