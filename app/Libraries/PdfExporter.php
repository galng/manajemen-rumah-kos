<?php

namespace App\Libraries;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Ekspor PDF berkop properti (A4).
 */
class PdfExporter
{
    private Dompdf $dompdf;

    public function __construct()
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $this->dompdf = new Dompdf($options);
    }

    /**
     * Render HTML view ke PDF dan unduh.
     *
     * @param string $view  view path (mis. 'pdf/invoice')
     * @param array $data   data untuk view
     * @param string $filename nama berkas tanpa ekstensi
     */
    public function download(string $view, array $data, string $filename): void
    {
        $html = view($view, $data);

        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper('A4', 'portrait');
        $this->dompdf->render();

        $this->dompdf->stream($filename . '.pdf', ['Attachment' => true]);
        exit;
    }

    /** Render ke PDF lalu kembalikan path berkas sementara (untuk disimpan/disematkan). */
    public function toFile(string $view, array $data, string $relativePath): string
    {
        $html = view($view, $data);

        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper('A4', 'portrait');
        $this->dompdf->render();

        $path = WRITEPATH . $relativePath;
        $dir  = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($path, $this->dompdf->output());

        return $path;
    }
}
