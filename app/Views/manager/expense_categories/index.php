<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?= view('components/page_header', [
    'title'    => 'Kategori Pengeluaran',
    'subtitle' => 'Kelompokkan pengeluaran operasional per kategori.',
    'action'   => '<button class="btn-primary" onclick="openModalForm({ title: \'Tambah Kategori\', url: \'/manager/expense-categories/create\' })">+ Tambah Kategori</button>',
], ['saveData' => false]) ?>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/expense_categories') ?>">
            <thead>
                <tr>
                    <th>Nama Kategori</th>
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
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[0, 'asc']],
});
</script>
<?= $this->endSection() ?>
