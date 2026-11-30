<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?= view('components/page_header', [
    'title'    => 'Perawatan',
    'subtitle' => 'Jadwal dan catatan perawatan korektif & preventif per kamar.',
    'action'   => '<button class="btn-primary" onclick="openModalForm({ title: \'Jadwalkan Perawatan\', url: \'/manager/maintenance/create\' })">+ Jadwalkan Perawatan</button>',
], ['saveData' => false]) ?>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/maintenance') ?>">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Tipe</th>
                    <th>Kamar</th>
                    <th>Jadwal</th>
                    <th class="text-right">Biaya</th>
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
        { data: 'title', orderable: false },
        { data: 'type', orderable: false },
        { data: 'room', orderable: false },
        { data: 'scheduled', orderable: false },
        { data: 'cost', orderable: false, className: 'text-right' },
        { data: 'status', orderable: false, className: 'text-center' },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[3, 'asc']],
});
</script>
<?= $this->endSection() ?>
