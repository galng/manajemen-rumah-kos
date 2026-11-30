<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?= view('components/page_header', [
    'title'    => 'Deposit',
    'subtitle' => 'Dana jaminan penyewa per kontrak: terima, potong, dan kembalikan.',
], ['saveData' => false]) ?>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/deposits') ?>">
            <thead>
                <tr>
                    <th>Kontrak</th>
                    <th>Penghuni</th>
                    <th>Kamar</th>
                    <th class="text-right">Jumlah</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Potongan</th>
                    <th class="text-right">Refund</th>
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
        { data: 'contract', orderable: false },
        { data: 'tenant', orderable: false },
        { data: 'room', orderable: false },
        { data: 'amount', orderable: false, className: 'text-right' },
        { data: 'status', orderable: false, className: 'text-center' },
        { data: 'deduction', orderable: false, className: 'text-right' },
        { data: 'refund', orderable: false, className: 'text-right' },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[0, 'asc']],
});
</script>
<?= $this->endSection() ?>
