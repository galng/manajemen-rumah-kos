<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?= view('components/page_header', [
    'title'    => 'Pembayaran',
    'subtitle' => 'Antrean pembayaran menunggu verifikasi dan riwayat transaksi.',
], ['saveData' => false]) ?>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/payments') ?>">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Penghuni</th>
                    <th>Tagihan</th>
                    <th class="text-right">Jumlah</th>
                    <th>Tanggal</th>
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
        { data: 'payment_number', orderable: true },
        { data: 'tenant_name', orderable: true },
        { data: 'invoice_number', orderable: false },
        { data: 'amount', orderable: false, className: 'text-right' },
        { data: 'paid_at', orderable: false },
        { data: 'status', orderable: false, className: 'text-center' },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[0, 'desc']],
    filters: {
        status: '#filter-status',
    },
});
</script>
<?= $this->endSection() ?>
