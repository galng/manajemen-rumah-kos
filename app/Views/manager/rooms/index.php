<?= $this->extend('layouts/manager') ?>
<?= $this->section('content') ?>

<?= view('components/page_header', [
    'title'    => 'Kamar',
    'subtitle' => 'Kelola daftar kamar, denah per lantai, dan status ketersediaan.',
    'action'   => '<div class="flex gap-2">'
        . '<button class="btn-primary" onclick="openModalForm({ title: \'Tambah Kamar\', url: \'/manager/rooms/create\' })">+ Tambah Kamar</button>'
        . '<button class="btn-primary bg-orange-600 hover:bg-orange-700" onclick="openModalForm({ title: \'Tambah Massal\', html: bulkFormHtml() })">+ Tambah Massal</button>'
        . '</div>',
], ['saveData' => false]) ?>

<div class="card overflow-hidden">
    <div class="overflow-x-auto p-4">
        <table id="data-table" class="table-base w-full"
            data-url="<?= site_url('api/datatable/rooms') ?>">
            <thead>
                <tr>
                    <th>No. Kamar</th>
                    <th>Tipe</th>
                    <th>Lantai</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Harga / bln</th>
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
function bulkFormHtml() {
    return `
    <form class="ajax-form" method="post" action="/manager/rooms/bulk">
        <div class="mb-4">
            <label class="label">Tipe Kamar</label>
            <select class="input" name="room_type_id" required>
                <option value="">-- pilih tipe --</option>
            </select>
        </div>
        <div class="mb-4">
            <label class="label">Nomor Awal</label>
            <input class="input" type="text" name="start_number" value="101" required autofocus>
        </div>
        <div class="mb-4">
            <label class="label">Jumlah Kamar</label>
            <input class="input" type="number" name="count" value="5" min="1" max="100" required>
        </div>
        <div class="mb-4">
            <label class="label">Lantai</label>
            <input class="input" type="number" name="floor" value="1" min="1" required>
        </div>
        <div class="mb-4">
            <label class="label">Status Awal</label>
            <select class="input" name="status">
                <option value="tersedia">Tersedia</option>
                <option value="perawatan">Perawatan</option>
                <option value="nonaktif">Nonaktif</option>
            </select>
        </div>
        <div class="flex justify-end gap-2">
            <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
            <button type="submit" class="btn-primary">Buat Kamar</button>
        </div>
    </form>
    <script>
        $.get('/api/rooms/available', function (res) {
            const $sel = $('select[name="room_type_id"]');
            if (res.data) {
                res.data.forEach(function (t) {
                    $sel.append('<option value="' + t.id + '">' + t.name + '</option>');
                });
            }
        });
    <\/script>
    `;
}

initDataTable('#data-table', {
    columns: [
        { data: 'room_number', orderable: true },
        { data: 'type', orderable: true },
        { data: 'floor', orderable: true },
        {
            data: 'status', orderable: false, className: 'text-center',
            render: function (d, type, row) {
                const cls = {
                    tersedia: 'bg-emerald-100 text-emerald-700',
                    terisi:   'bg-blue-100 text-blue-700',
                    perawatan:'bg-yellow-100 text-yellow-700',
                    nonaktif: 'bg-slate-200 text-slate-600',
                }[(row.status_raw || '').toString()] || 'bg-slate-100 text-slate-600';
                return '<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ' + cls + '">' + (row.status_raw || '-').replace('_', ' ') + '</span>';
            },
        },
        { data: 'price', orderable: false, className: 'text-right' },
        {
            data: 'actions', orderable: false, className: 'text-right whitespace-nowrap',
            render: function (d, type, row) {
                let btn = `<a href="#" class="js-modal btn-icon" data-title="Detail Kamar" data-url="/manager/rooms/${row.id}" title="Detail">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-5 w-5 text-blue-600"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg></a>`;
                btn += ` <a href="#" class="js-edit btn-icon" data-title="Ubah Kamar" data-url="/manager/rooms/${row.id}/edit" title="Ubah">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-5 w-5 text-yellow-600"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg></a>`;
                if (row.status_raw !== 'terisi') {
                    btn += ` <button class="action-post btn-icon btn-danger" href="/manager/rooms/${row.id}/delete" data-confirm="Hapus kamar ini?" data-text="Kamar tidak boleh memiliki kontrak aktif.">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-5 w-5 text-red-600"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg></button>`;
                }
                return btn;
            },
        },
    ],
    order: [[0, 'asc']],
});
</script>
<?= $this->endSection() ?>
