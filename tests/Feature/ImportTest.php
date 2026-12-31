<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineInventory\Models\Batch;
use SchilinskiAlexander\MoonShineShop\Models\Product;

beforeEach(fn () => $this->file = tempnam(sys_get_temp_dir(), 'liste').'.xlsx');
afterEach(fn () => @unlink($this->file));

/**
 * Kleinste gültige Tabelle mit Texten direkt in den Zellen.
 */
function articleList(string $file, array $rows): void
{
    $xml = '';

    foreach ($rows as $index => $row) {
        $cells = '';

        foreach ($row as $column => $value) {
            $cells .= '<c r="'.chr(65 + $column).($index + 1).'" t="inlineStr"><is><t>'.htmlspecialchars($value).'</t></is></c>';
        }

        $xml .= '<row r="'.($index + 1).'">'.$cells.'</row>';
    }

    $zip = new ZipArchive;
    $zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$xml.'</sheetData></worksheet>');
    $zip->close();
}

it('importiert Produkte und Chargen, wiederholt ohne Bestandsänderung', function (): void {
    $header = ['Artikelnummer', 'Charge', 'Artikelbezeichnung', 'Verkaufspreis', 'Lagerbestand'];
    articleList($this->file, [$header, ['T-1', 'A', 'Tasche', '7,50 €', '4'], ['T-1', 'B', 'Tasche', '9,00', '2']]);

    $this->artisan('inventory:import', ['file' => $this->file, '--dry-run' => true])->assertSuccessful();
    expect(Product::query()->count())->toBe(0);

    $this->artisan('inventory:import', ['file' => $this->file])->assertSuccessful();
    expect(Product::query()->sole()->price)->toBe(750)
        ->and(Batch::query()->orderBy('id')->get()->map(fn (Batch $b): array => [$b->batch_number, $b->quantity, $b->price])->all())
        ->toBe([['A', 4, null], ['B', 2, 900]]);

    articleList($this->file, [$header, ['T-1', 'A', 'Tasche', '7,50', '9']]);
    $this->artisan('inventory:import', ['file' => $this->file])->assertSuccessful();
    expect(Batch::query()->where('batch_number', 'A')->value('quantity'))->toBe(4);

    $this->artisan('inventory:import', ['file' => $this->file, '--update-stock' => true])->assertSuccessful();
    expect(Batch::query()->where('batch_number', 'A')->value('quantity'))->toBe(9);
});

it('meldet eine fehlende Datei', function (): void {
    $this->artisan('inventory:import', ['file' => '/gibt/es/nicht.xlsx'])->assertFailed();
});
