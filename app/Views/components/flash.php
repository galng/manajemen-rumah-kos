<?php
/**
 * Komponen: Flash Message (Toast SweetAlert2).
 *
 * Dipanggil setelah session flashdata di-set via controller (setFlashdata).
 * Tampilkan toast otomatis via JS di layouts.
 *
 * Parameter:
 *   - $flash : array flashdata dari session (key: success, error, warning, info)
 */
?>
<?php
$session = \Config\Services::session();
$flash   = $session->getFlashdata();
$hasFlash = ! empty($flash);
?>

<?php if ($hasFlash): ?>
<script>
// Flash toast otomatis (SweetAlert2)
const flashData = <?= json_encode($flash, JSON_UNESCAPED_UNICODE) ?>;
Object.entries(flashData).forEach(([type, msg]) => {
    const config = {
        success: { icon: 'success', title: 'Berhasil', timer: 3000 },
        error:   { icon: 'error',   title: 'Gagal',   timer: 5000 },
        warning: { icon: 'warning', title: 'Peringatan', timer: 5000 },
        info:    { icon: 'info',    title: 'Info',     timer: 4000 },
    }[type] ?? { icon: 'info', title: 'Info', timer: 4000 };

    if (typeof Swal !== 'undefined') {
        Swal.fire({ ...config, text: msg, toast: true, position: 'top-end', showConfirmButton: false, timerProgressBar: true });
    } else {
        alert(msg);
    }
});
</script>
<?php endif; ?>
