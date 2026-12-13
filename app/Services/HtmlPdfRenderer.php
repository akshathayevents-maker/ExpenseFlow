<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * HTML → PDF. Prefers headless Chrome (HarfBuzz shaping, so Tamil renders correctly);
 * falls back to dompdf when Chrome is not installed (Tamil shaping then degrades, English is fine).
 * Shared by the menu card and the purchase order PDF.
 */
class HtmlPdfRenderer
{
    public function render(string $html): string
    {
        $chrome = $this->chromeBin();
        if ($chrome) {
            try {
                return $this->renderWithChrome($chrome, $html);
            } catch (\RuntimeException $e) {
                Log::error('[HtmlPdf] Chrome failed — falling back to dompdf (Tamil shaping unavailable)', ['error' => mb_substr($e->getMessage(), 0, 1000)]);
            }
        } else {
            Log::warning('[HtmlPdf] Chrome not found — falling back to dompdf (Tamil shaping unavailable)');
        }

        return Pdf::loadHTML($html)->setPaper('a4', 'portrait')->output();
    }

    public function chromeBin(): ?string
    {
        foreach (['/usr/bin/google-chrome', '/usr/bin/chromium-browser', '/usr/bin/chromium', '/usr/local/bin/google-chrome'] as $bin) {
            if (is_executable($bin)) {
                return $bin;
            }
        }

        return null;
    }

    private function renderWithChrome(string $chrome, string $html): string
    {
        $htmlFile = tempnam(sys_get_temp_dir(), 'htmlpdf_').'.html';
        $pdfFile = sys_get_temp_dir().'/'.basename($htmlFile, '.html').'.pdf';
        // Chrome crashes at start without a writable home; the web server user (www-data) has none.
        $home = sys_get_temp_dir().'/htmlpdf_home_'.bin2hex(random_bytes(8));

        try {
            File::makeDirectory($home, 0700);
            file_put_contents($htmlFile, $html);
            $cmd = implode(' ', [
                'env', 'HOME='.escapeshellarg($home), 'XDG_CONFIG_HOME='.escapeshellarg($home), 'XDG_CACHE_HOME='.escapeshellarg($home),
                'timeout -k 5 60', escapeshellcmd($chrome), '--user-data-dir='.escapeshellarg($home.'/profile'), '--headless', '--disable-gpu', '--no-sandbox', '--disable-dev-shm-usage', '--disable-extensions',
                '--run-all-compositor-stages-before-draw', '--print-to-pdf-no-header', '--no-pdf-header-footer', '--allow-file-access-from-files',
                '--print-to-pdf='.escapeshellarg($pdfFile), '"file://'.$htmlFile.'"', '2>&1',
            ]);
            exec($cmd, $output, $exitCode);
            if (! file_exists($pdfFile) || filesize($pdfFile) < 100) {
                throw new \RuntimeException('Chrome PDF failed (exit '.$exitCode.'): '.implode("\n", $output));
            }

            return file_get_contents($pdfFile);
        } finally {
            @unlink($htmlFile);
            @unlink($pdfFile);
            File::deleteDirectory($home);
        }
    }
}
