<?php

namespace App\Libraries;

/**
 * Unggah berkas terkontrol: validasi MIME/ukuran, nama acak,
 * disimpan di writable/uploads/{folder}/ (tidak publik).
 */
class FileUploader
{
    /** Batas ukuran per jenis berkas (byte). */
    private const LIMITS = [
        'image'  => 2 * 1024 * 1024,   // 2 MB (foto KTP, kamar, keluhan)
        'receipt'=> 2 * 1024 * 1024,   // 2 MB (nota, bukti transfer)
        'doc'    => 5 * 1024 * 1024,   // 5 MB (PDF kontrak)
    ];

    private const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];
    private const DOC_MIMES   = ['application/pdf'];

    /**
     * @param array $file  Superglobal $_FILES['...'] yang sudah divalidasi isinya
     * @param string $folder  subfolder tujuan (payments, rooms, tenants, ...)
     * @param string $kind  image|receipt|doc
     * @return array{0:?string,1:?string} [nama_berkas, galat]
     */
    public function upload(array $file, string $folder, string $kind = 'image'): array
    {
        if (! isset($file['error']) || is_array($file['error'])) {
            return [null, 'Berkas tidak valid.'];
        }

        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            return [null, null]; // tidak ada berkas — bukan kesalahan
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [null, 'Unggahan gagal (kode ' . $file['error'] . ').'];
        }

        $limit  = self::LIMITS[$kind] ?? self::LIMITS['image'];
        if ($file['size'] > $limit) {
            return [null, 'Ukuran berkas maksimal ' . round($limit / 1024 / 1024) . ' MB.'];
        }

        $mime = mime_content_type($file['tmp_name']) ?: '';

        if ($kind === 'doc') {
            if (! in_array($mime, self::DOC_MIMES, true)) {
                return [null, 'Hanya berkas PDF yang diizinkan.'];
            }
            $ext = 'pdf';
        } else {
            if (! in_array($mime, self::IMAGE_MIMES, true)) {
                return [null, 'Hanya berkas gambar JPG, PNG, atau WebP.'];
            }
            $ext = match ($mime) {
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
                default      => 'jpg',
            };
        }

        if (! preg_match('#^[\w\-]+$#', $folder)) {
            return [null, 'Folder tujuan tidak valid.'];
        }

        $dir = WRITEPATH . 'uploads/' . $folder;
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $name = bin2hex(random_bytes(16)) . '.' . $ext;

        if (! move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            return [null, 'Gagal menyimpan berkas.'];
        }

        @chmod($dir . '/' . $name, 0644);

        return [$name, null];
    }

    /** Hapus berkas unggahan (abaikan bila tidak ada). */
    public static function delete(?string $folder, ?string $filename): void
    {
        if (! $folder || ! $filename || ! preg_match('#^[\w\-]+$#', $folder)) {
            return;
        }

        $filename = basename($filename);
        $path     = WRITEPATH . 'uploads/' . $folder . '/' . $filename;

        if (is_file($path)) {
            @unlink($path);
        }
    }
}
