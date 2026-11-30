<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?= view('components/page_header', [
    'title'    => 'Penghuni',
    'subtitle' => 'Data penyewa, NIK, kontak darurat, dan akun portal.',
    'action'   => '<button class="btn-primary" onclick="openModalForm({ title: \'Tambah Penghuni\', url: \'/manager/tenants/create\' })">+ Tambah Penghuni</button>',
], ['saveData' => false]) ?>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/tenants') ?>">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>NIK</th>
                    <th>Kamar</th>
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
        { data: 'full_name', orderable: true },
        { data: 'nik', orderable: true },
        { data: 'room', orderable: false },
        { data: 'status', orderable: false },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[0, 'asc']],
});
</script>
<?= $this->endSection() ?>
