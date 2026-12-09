<?php

namespace App\Support;

/**
 * Minimal, dependency-free PDF 1.4 generator for Emerald Mint legal documents.
 */
class LegalDocumentPdf
{
    private const PAGE_WIDTH = 612;

    private const PAGE_HEIGHT = 792;

    private const MARGIN_X = 54;

    private const TOP_Y = 736;

    private const BOTTOM_Y = 64;

    /**
     * Build a multi-page PDF binary string for a legal document.
     *
     * @param  array<int, array{heading: string, lines: array<int, string>}>  $sections
     */
    public static function render(string $title, string $subtitle, string $version, array $sections): string
    {
        $pages = [];
        $commands = [];
        $y = self::TOP_Y;

        $flushPage = function () use (&$pages, &$commands): void {
            if ($commands !== []) {
                $pages[] = implode("\n", $commands);
                $commands = [];
            }
        };

        $ensureSpace = function (int $needed) use (&$y, $flushPage, &$commands, $title, $version): void {
            if ($y - $needed < self::BOTTOM_Y) {
                $flushPage();
                $y = self::TOP_Y;
                $commands[] = self::textCommand(self::MARGIN_X, $y, 9, 'F2', 'EMERALD MINT PAY  |  '.strtoupper($title).' (v'.$version.')');
                $y -= 10;
                $commands[] = self::ruleCommand(self::MARGIN_X, $y, self::PAGE_WIDTH - self::MARGIN_X);
                $y -= 24;
            }
        };

        // Cover / Document Header
        $commands[] = self::textCommand(self::MARGIN_X, $y, 9, 'F2', 'EMERALD MINT PAY  -  LEGAL & COMPLIANCE');
        $y -= 24;
        $commands[] = self::textCommand(self::MARGIN_X, $y, 20, 'F2', $title);
        $y -= 18;

        foreach (self::wrap($subtitle, 88) as $subLine) {
            $commands[] = self::textCommand(self::MARGIN_X, $y, 10, 'F1', $subLine);
            $y -= 14;
        }

        $commands[] = self::textCommand(self::MARGIN_X, $y, 9, 'F1', 'Document Version: '.$version.'   |   Status: Effective');
        $y -= 12;
        $commands[] = self::ruleCommand(self::MARGIN_X, $y, self::PAGE_WIDTH - self::MARGIN_X);
        $y -= 24;

        // Body Sections
        foreach ($sections as $section) {
            $ensureSpace(44);
            $commands[] = self::textCommand(self::MARGIN_X, $y, 12, 'F2', $section['heading']);
            $y -= 18;

            foreach ($section['lines'] as $paragraph) {
                foreach (self::wrap($paragraph, 88) as $line) {
                    $ensureSpace(16);
                    $commands[] = self::textCommand(self::MARGIN_X, $y, 10, 'F1', $line);
                    $y -= 14;
                }
                $y -= 6;
            }
            $y -= 8;
        }

        $flushPage();

        return self::compilePdf($pages);
    }

    /**
     * @return array<int, string>
     */
    private static function wrap(string $text, int $maxChars): array
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', $text));
        if ($clean === '') {
            return [];
        }

        return explode("\n", wordwrap($clean, $maxChars, "\n", true));
    }

    private static function escapePdfString(string $text): string
    {
        $ascii = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($ascii === false) {
            $ascii = $text;
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    private static function textCommand(int $x, int $y, int $size, string $font, string $text): string
    {
        return sprintf('BT /%s %d Tf %d %d Td (%s) Tj ET', $font, $size, $x, $y, self::escapePdfString($text));
    }

    private static function ruleCommand(int $x1, int $y, int $x2): string
    {
        return sprintf('0.8 w 0.82 0.85 0.88 RG %d %d m %d %d l S 0 0 0 RG', $x1, $y, $x2, $y);
    }

    /**
     * @param  array<int, string>  $pageStreams
     */
    private static function compilePdf(array $pageStreams): string
    {
        $objects = [];
        $pageCount = count($pageStreams);

        // 1: Catalog, 2: Pages, 3: Helvetica, 4: Helvetica-Bold
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $kidRefs = [];
        $nextId = 5;

        foreach ($pageStreams as $index => $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $kidRefs[] = $pageId.' 0 R';

            $footer = self::textCommand(
                self::MARGIN_X,
                34,
                8,
                'F1',
                sprintf('Emerald Mint Pay  -  Page %d of %d', $index + 1, $pageCount)
            );
            $fullStream = $stream."\n".$footer;

            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %d %d] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentId
            );
            $objects[$contentId] = sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($fullStream), $fullStream);
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kidRefs).'] /Count '.$pageCount.' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjects = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjects}\n0000000000 65535 f \n";

        for ($i = 1; $i < $totalObjects; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjects} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}

