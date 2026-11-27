<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Minimal PDF writer: Helvetica text only, enough for tabular and record
 * exports without pulling in a PDF library.
 */
final class PdfDocument
{
    private const MARGIN = 36.0;

    /** @var list<string> */
    private array $pages = [];
    private string $content = '';
    private float $y = 0.0;

    public function __construct(
        private readonly float $width = 842.0,
        private readonly float $height = 595.0
    ) {
        $this->newPage();
    }

    public function newPage(): void
    {
        if ($this->content !== '') {
            $this->pages[] = $this->content;
        }

        $this->content = '';
        $this->y = $this->height - self::MARGIN;
    }

    public function getY(): float
    {
        return $this->y;
    }

    public function setY(float $y): void
    {
        $this->y = $y;
    }

    public function space(float $dy): void
    {
        $this->y -= $dy;
    }

    public function writeAt(float $x, float $y, float $size, string $text): void
    {
        $this->content .= sprintf(
            "BT /F1 %.2f Tf 1 0 0 1 %.2f %.2f Tm (%s) Tj ET\n",
            $size,
            $x,
            $y,
            self::escape($text)
        );
    }

    /**
     * @param  list<string>  $cells
     * @param  list<float>  $widths
     */
    public function row(array $cells, array $widths, float $size = 8.0): void
    {
        if ($this->y < self::MARGIN + 10) {
            $this->newPage();
        }

        $x = self::MARGIN;

        foreach ($cells as $index => $cell) {
            $width = $widths[$index] ?? 60.0;
            $max = max(1, (int) floor($width / ($size * 0.5)));

            $this->writeAt($x, $this->y, $size, self::truncate((string) $cell, $max));
            $x += $width;
        }

        $this->y -= $size * 1.7;
    }

    public function paragraph(string $text, float $size = 9.0): void
    {
        $chars = max(20, (int) floor(($this->width - 2 * self::MARGIN) / ($size * 0.5)));

        foreach (explode("\n", wordwrap($text, $chars, "\n", true)) as $line) {
            if ($this->y < self::MARGIN + 10) {
                $this->newPage();
            }

            $this->writeAt(self::MARGIN, $this->y, $size, $line);
            $this->y -= $size * 1.5;
        }
    }

    public function output(): string
    {
        if ($this->content !== '') {
            $this->pages[] = $this->content;
            $this->content = '';
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';

        $kids = [];
        $id = 4;

        foreach ($this->pages as $page) {
            $pageId = $id++;
            $contentId = $id++;
            $kids[] = $pageId . ' 0 R';

            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '
                . $this->width . ' ' . $this->height
                . '] /Resources << /Font << /F1 3 0 R >> >> /Contents ' . $contentId . ' 0 R >>';

            $objects[$contentId] = "<< /Length " . strlen($page) . " >>\nstream\n" . $page . "endstream";
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $objectId => $object) {
            $offsets[$objectId] = strlen($pdf);
            $pdf .= $objectId . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;

        $pdf .= "xref\n0 " . $count . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($objectId = 1; $objectId < $count; $objectId++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$objectId] ?? 0);
        }

        $pdf .= "trailer\n<< /Size " . $count . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

        return $pdf;
    }

    private static function escape(string $text): string
    {
        $text = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private static function truncate(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        return mb_substr($text, 0, max(0, $max - 1)) . '~';
    }
}
