<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?= view('components/page_header', [
    'title'    => 'Meteran',
    'subtitle' => 'Pencatatan pemakaian listrik dan air per kamar per periode.',
    'action'   => '<button class="btn-primary" onclick="openModalForm({ title: \'Perekaman Meteran\', url: \'/manager/meter-readings/create\' })">+ Rekam Meteran</button>',
], ['saveData' => false]) ?>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/meter_readings') ?>">
            <thead>
                <tr>
                    <th>Kamar</th>
                    <th>Tipe</th>
                    <th>Periode</th>
                    <th class="text-right">Awal</th>
                    <th class="text-right">Akhir</th>
                    <th class="text-right">Pakai</th>
                    <th class="text-right">Biaya</th>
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
        { data: 'room', orderable: false },
        { data: 'type', orderable: false },
        { data: 'period', orderable: false },
        { data: 'previous', orderable: false, className: 'text-right' },
        { data: 'current', orderable: false, className: 'text-right' },
        { data: 'usage', orderable: false, className: 'text-right' },
        { data: 'amount', orderable: false, className: 'text-right' },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[2, 'desc']],
});
</script>
<?= $this->endSection() ?>
