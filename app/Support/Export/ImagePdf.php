<?php

namespace App\Support\Export;

use InvalidArgumentException;

/**
 * Builds a PDF whose pages are JPEG pictures of our HTML documents (drawn by the web view).
 *
 * Pure PHP — no extension or library — so it works inside the app on the phone.
 * The pictures are the exact page design (fonts, logo, signature, stamp), each fills one page.
 */
class ImagePdf
{
    /** Page sizes in PDF points (1/72 inch). */
    public const SIZES = [
        'A4' => [595.28, 841.89],
        'A4-landscape' => [841.89, 595.28],
        'A5' => [419.53, 595.28],
        'A5-landscape' => [595.28, 419.53],
    ];

    /** @var array<int, array{jpeg:string, w:int, h:int, size:string}> */
    protected array $pages = [];

    public function __construct(protected string $title = '', protected string $author = '') {}

    public function addJpeg(string $jpeg, string $size = 'A4'): static
    {
        if (! isset(static::SIZES[$size])) {
            throw new InvalidArgumentException("Unknown page size {$size}");
        }
        $info = @getimagesizefromstring($jpeg);
        if (! $info || ($info[2] ?? null) !== IMAGETYPE_JPEG) {
            throw new InvalidArgumentException('Page image is not a JPEG');
        }
        $this->pages[] = ['jpeg' => $jpeg, 'w' => (int) $info[0], 'h' => (int) $info[1], 'size' => $size, 'channels' => (int) ($info['channels'] ?? 3)];

        return $this;
    }

    public function pageCount(): int
    {
        return count($this->pages);
    }

    public function output(): string
    {
        if ($this->pages === []) {
            throw new InvalidArgumentException('A PDF needs at least one page');
        }

        $objects = [];   // index => body (object numbers start at 1)
        $add = function (string $body) use (&$objects): int {
            $objects[] = $body;

            return count($objects);
        };

        $catalog = $add('');          // filled in below
        $pagesObj = $add('');
        $kids = [];

        foreach ($this->pages as $i => $p) {
            [$pw, $ph] = static::SIZES[$p['size']];
            $colour = $p['channels'] === 1 ? '/DeviceGray' : ($p['channels'] === 4 ? '/DeviceCMYK' : '/DeviceRGB');
            $img = $add("<< /Type /XObject /Subtype /Image /Width {$p['w']} /Height {$p['h']} /ColorSpace {$colour} /BitsPerComponent 8 /Filter /DCTDecode /Length ".strlen($p['jpeg'])." >>\nstream\n".$p['jpeg']."\nendstream");
            $draw = sprintf("q %.2F 0 0 %.2F 0 0 cm /Im%d Do Q", $pw, $ph, $i);
            $content = $add('<< /Length '.strlen($draw)." >>\nstream\n{$draw}\nendstream");
            $kids[] = $add(sprintf('<< /Type /Page /Parent %d 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /XObject << /Im%d %d 0 R >> >> /Contents %d 0 R >>', $pagesObj, $pw, $ph, $i, $img, $content));
        }

        $objects[$pagesObj - 1] = '<< /Type /Pages /Kids ['.implode(' ', array_map(fn ($k) => "{$k} 0 R", $kids)).'] /Count '.count($kids).' >>';
        $objects[$catalog - 1] = "<< /Type /Catalog /Pages {$pagesObj} 0 R >>";
        $info = $add('<< /Title '.static::text($this->title).' /Author '.static::text($this->author).' /Producer (Alqasr Almalaky Calendar) /CreationDate (D:'.gmdate('YmdHis')."Z) >>");

        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $n => $body) {
            $offsets[$n + 1] = strlen($out);
            $out .= ($n + 1)." 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $out .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $out .= 'trailer << /Size '.(count($objects) + 1)." /Root {$catalog} 0 R /Info {$info} 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $out;
    }

    /** A PDF text string in UTF-16BE (so Arabic titles show in PDF viewers). */
    protected static function text(string $s): string
    {
        return '<FEFF'.strtoupper(bin2hex(mb_convert_encoding($s, 'UTF-16BE', 'UTF-8'))).'>';
    }
}
