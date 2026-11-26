<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">Kontrak Sewa</h1>
        <p class="mt-1 text-sm text-slate-500">Kelola kontrak sewa penghuni, status aktif, dan perpanjangan.</p>
    </div>
    <button class="btn-primary" onclick="window.location.href = '/manager/contracts/create/wizard'">
        + Buat Kontrak Baru
    </button>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/contracts') ?>">
            <thead>
                <tr>
                    <th>Nomor Kontrak</th>
                    <th>Penghuni</th>
                    <th class="text-center">Kamar</th>
                    <th class="text-right min-w-[140px]">Sewa / Bln</th>
                    <th class="text-center">Periode</th>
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
        { data: 'contract_number', orderable: true },
        { data: 'tenant_name', orderable: false },
        { data: 'room', orderable: false, className: 'text-center' },
        { data: 'rent', orderable: false, className: 'text-right' },
        { data: 'period', orderable: false, className: 'text-center' },
        { data: 'status', orderable: false, className: 'text-center' },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[0, 'desc']],
});
</script>
<?= $this->endSection() ?>
