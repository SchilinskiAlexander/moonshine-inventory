<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\Import;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Minimaler Leser für das erste Blatt einer .xlsx-Datei (Werte, keine Formeln
 * oder Formate). Genügt für Artikellisten und spart eine Abhängigkeit.
 */
final class XlsxReader
{
    /**
     * @return list<array<string, string>> Zeilen als Spaltenbuchstabe => Wert
     */
    public static function rows(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException("Datei kann nicht geöffnet werden: {$path}");
        }

        try {
            $shared = self::sharedStrings($zip);
            $sheet = self::firstSheetPath($zip);
            $xml = $zip->getFromName($sheet);

            if ($xml === false) {
                throw new RuntimeException('Tabellenblatt nicht gefunden.');
            }

            $document = self::load($xml);
            $rows = [];

            foreach ($document->sheetData->row as $row) {
                $cells = [];

                foreach ($row->c as $cell) {
                    $column = preg_replace('/\d+/', '', (string) $cell['r']) ?? '';
                    $cells[$column] = trim(self::value($cell, $shared));
                }

                if (array_filter($cells, static fn (string $v): bool => $v !== '') !== []) {
                    $rows[] = $cells;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  list<string>  $shared
     */
    private static function value(SimpleXMLElement $cell, array $shared): string
    {
        return match ((string) $cell['t']) {
            's' => $shared[(int) $cell->v] ?? '',
            'inlineStr' => self::text($cell->is),
            default => (string) $cell->v,
        };
    }

    /**
     * @return list<string>
     */
    private static function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $strings = [];

        foreach (self::load($xml)->si as $item) {
            $strings[] = self::text($item);
        }

        return $strings;
    }

    private static function text(?SimpleXMLElement $node): string
    {
        if ($node === null) {
            return '';
        }

        $text = isset($node->t) ? (string) $node->t : '';

        foreach ($node->r as $run) {
            $text .= (string) $run->t;
        }

        return $text;
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbook === false || $rels === false) {
            return 'xl/worksheets/sheet1.xml';
        }

        $sheet = self::load($workbook)->sheets->sheet[0] ?? null;
        $relationId = $sheet?->attributes('r', true)['id'] ?? null;

        foreach (self::load($rels)->Relationship as $relationship) {
            if ((string) $relationship['Id'] === (string) $relationId) {
                $target = ltrim((string) $relationship['Target'], '/');

                return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function load(string $xml): SimpleXMLElement
    {
        $document = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET);

        if ($document === false) {
            throw new RuntimeException('Ungültige XLSX-Datei.');
        }

        return $document;
    }
}
