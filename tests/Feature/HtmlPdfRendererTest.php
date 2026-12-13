<?php

use App\Services\HtmlPdfRenderer;

it('falls back to dompdf when Chrome is installed but fails', function () {
    $renderer = new class extends HtmlPdfRenderer
    {
        public function chromeBin(): ?string
        {
            return '/bin/false';
        }
    };

    expect($renderer->render('<p>Menu</p>'))->toStartWith('%PDF');
});

it('gives Chrome a private writable home and removes it afterwards', function () {
    $log = tempnam(sys_get_temp_dir(), 'fakechrome_log_');
    $bin = tempnam(sys_get_temp_dir(), 'fakechrome_');
    file_put_contents($bin, "#!/bin/sh\necho \"\$HOME\" > {$log}\ntest -w \"\$HOME\" || exit 1\nfor a in \"\$@\"; do case \"\$a\" in --print-to-pdf=*) { printf '%%PDF-fake'; head -c 200 /dev/zero; } > \"\${a#--print-to-pdf=}\";; esac; done\n");
    chmod($bin, 0700);
    $renderer = new class($bin) extends HtmlPdfRenderer
    {
        public function __construct(private string $bin) {}

        public function chromeBin(): ?string
        {
            return $this->bin;
        }
    };

    $pdf = $renderer->render('<p>Menu</p>');
    $home = trim(file_get_contents($log));
    unlink($log);
    unlink($bin);

    expect($pdf)->toStartWith('%PDF-fake')
        ->and($home)->toContain('htmlpdf_home_')
        ->and(is_dir($home))->toBeFalse();
});
