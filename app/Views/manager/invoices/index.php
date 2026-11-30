<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?= view('components/page_header', [
    'title'    => 'Tagihan',
    'subtitle' => 'Daftar tagihan per periode, status pelunasan, dan aksi pembayaran.',
    'action'   => '<div class="flex gap-2">'
        . '<button class="btn-primary" onclick="openModalForm({ title: \'Tagihan Manual\', url: \'/manager/invoices/create\' })">+ Buat Tagihan</button>'
        . '<button class="btn-primary bg-orange-600 hover:bg-orange-700" onclick="if(confirm(\'Jalankan penagihan otomatis untuk hari ini?\')){ $.post(\'/manager/invoices/generate\', function(r){ toast(r.status===\'success\'?\'success\':\'error\', r.message); $(\'#data-table\').DataTable().ajax.reload(); }); }">▶ Generate Otomatis</button>'
        . '</div>',
], ['saveData' => false]) ?>

<div class="mb-4 flex gap-3">
    <label class="label">Status</label>
    <select id="filter-status" class="input min-w-[160px]">
        <option value="">Semua</option>
        <option value="draft">Draft</option>
        <option value="terbit">Terbit</option>
        <option value="sebagian">Sebagian</option>
        <option value="lunas">Lunas</option>
        <option value="jatuh_tempo">Jatuh Tempo</option>
        <option value="batal">Batal</option>
    </select>
    <label class="label">Bulan</label>
    <select id="filter-month" class="input min-w-[120px]">
        <option value="">Semua</option>
        <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>"><?= ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$m - 1] ?></option>
        <?php endfor; ?>
    </select>
    <label class="label">Tahun</label>
    <select id="filter-year" class="input min-w-[120px]">
        <option value="">Semua</option>
        <?php $y = (int) date('Y'); for ($i = $y - 2; $i <= $y; $i++): ?>
            <option value="<?= $i ?>"><?= $i ?></option>
        <?php endfor; ?>
    </select>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/invoices') ?>">
            <thead>
                <tr>
                    <th>Nomor Tagihan</th>
                    <th>Penghuni</th>
                    <th>Kamar</th>
                    <th>Periode</th>
                    <th class="text-center">Jatuh Tempo</th>
                    <th class="text-right">Total</th>
                    <th class="text-right">Terbayar</th>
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
        { data: 'invoice_number', orderable: true },
        { data: 'tenant_name', orderable: true },
        { data: 'room_number', orderable: false },
        { data: 'period', orderable: false },
        { data: 'due_date', orderable: false },
        { data: 'total', orderable: false, className: 'text-right' },
        { data: 'paid', orderable: false, className: 'text-right' },
        { data: 'status', orderable: false, className: 'text-center' },
        { data: 'actions', orderable: false, className: 'text-right whitespace-nowrap' },
    ],
    order: [[0, 'desc']],
    filters: {
        status: '#filter-status',
        month: '#filter-month',
        year: '#filter-year',
    },
});
</script>
<?= $this->endSection() ?>
