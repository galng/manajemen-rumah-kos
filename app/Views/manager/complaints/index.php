<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?= view('components/page_header', [
    'title'    => 'Keluhan',
    'subtitle' => 'Laporan keluhan penghuni dan timeline penanganan.',
], ['saveData' => false]) ?>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/complaints') ?>">
            <thead>
                <tr>
                    <th>Tiket</th>
                    <th>Judul</th>
                    <th>Penghuni</th>
                    <th>Kamar</th>
                    <th>Kategori</th>
                    <th class="text-center">Prioritas</th>
                    <th class="text-center">Status</th>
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
        { data: 'ticket', orderable: false },
        { data: 'title', orderable: false },
        { data: 'tenant_name', orderable: false },
        { data: 'room', orderable: false },
        { data: 'category', orderable: false },
        { data: 'priority', orderable: false, className: 'text-center' },
        { data: 'status', orderable: false, className: 'text-center' },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[0, 'desc']],
});
</script>
<?= $this->endSection() ?>
