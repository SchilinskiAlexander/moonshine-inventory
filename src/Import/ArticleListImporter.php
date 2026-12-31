<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\Import;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineInventory\Models\Batch;
use SchilinskiAlexander\MoonShineShop\Enums\ProductStatus;
use SchilinskiAlexander\MoonShineShop\Enums\ProductType;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;

/**
 * Importiert eine Artikelstammliste (eine Zeile je Charge) in Produkte und Chargen.
 *
 * Erwartete Spalten (Kopfzeile, Reihenfolge egal): Artikelnummer, Charge,
 * Artikelbezeichnung, Produkteigenschaften, Variante, Verkaufspreis, Einheit,
 * Lagerbestand, Kommentar.
 *
 * - Ein Produkt je Artikelnummer, eine Charge je Zeile.
 * - Weicht der Preis einer Charge vom Produktpreis ab, bekommt die Charge einen eigenen Preis.
 * - Kommt dieselbe Kombination aus Artikelnummer und Charge mehrfach vor, ist das
 *   ein eigenes Produkt (Artikelnummer mit Suffix „-2“, „-3“ …) und eine Warnung.
 * - Mehrfach ausführbar: vorhandene Produkte/Chargen werden aktualisiert, der Bestand
 *   bleibt unverändert (außer mit `$updateStock`, dann als Korrektur gebucht).
 */
final class ArticleListImporter
{
    private const array COLUMNS = [
        'sku' => ['artikelnummer', 'sku', 'art.-nr'],
        'batch' => ['charge', 'partie', 'batch'],
        'name' => ['artikelbezeichnung', 'bezeichnung', 'name'],
        'properties' => ['produkteigenschaften', 'eigenschaften', 'beschreibung'],
        'variant' => ['variante'],
        'price' => ['verkaufspreis', 'preis'],
        'unit' => ['einheit'],
        'stock' => ['lagerbestand', 'bestand', 'menge'],
        'comment' => ['komment', 'bemerkung', 'notiz'],
    ];

    /** @var list<string> */
    public array $warnings = [];

    public int $productsCreated = 0;

    public int $productsUpdated = 0;

    public int $batchesCreated = 0;

    public int $batchesUpdated = 0;

    /** @var array<int, true> Produkte, die in diesem Lauf schon angelegt oder aktualisiert wurden */
    private array $touched = [];

    public function import(string $path, bool $updateStock = false, bool $dryRun = false): void
    {
        $rows = XlsxReader::rows($path);
        [$headerIndex, $map] = $this->header($rows);

        DB::beginTransaction();

        try {
            $this->ensureTaxClass();

            /** @var array<string, int> $occurrences */
            $occurrences = [];

            foreach (\array_slice($rows, $headerIndex + 1) as $offset => $cells) {
                $row = $this->mapRow($cells, $map);
                $line = $headerIndex + $offset + 2;

                if ($row['sku'] === '' || $row['name'] === '') {
                    $this->warnings[] = "Zeile {$line}: ohne Artikelnummer oder Bezeichnung übersprungen.";

                    continue;
                }

                $key = mb_strtolower($row['sku'].'|'.$row['batch']);
                $occurrences[$key] = ($occurrences[$key] ?? 0) + 1;
                $sku = $occurrences[$key] > 1 ? $row['sku'].'-'.$occurrences[$key] : $row['sku'];

                if ($occurrences[$key] > 1) {
                    $this->warnings[] = "Zeile {$line}: Artikelnummer {$row['sku']} mit Charge „{$row['batch']}“ kommt mehrfach vor. „{$row['name']}“ wird als eigenes Produkt {$sku} angelegt. Bitte Artikelnummer prüfen.";
                }

                $product = $this->product($sku, $row, $line);
                $this->batch($product, $row, $updateStock);
            }

            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }
    }

    /**
     * @param  array{sku: string, batch: string, name: string, properties: string, variant: string, price: int|null, unit: string, stock: int, comment: string}  $row
     */
    private function product(string $sku, array $row, int $line): Product
    {
        /** @var Product|null $product */
        $product = Product::withTrashed()->where('sku', $sku)->first();

        if ($product === null) {
            $product = new Product;
            $product->forceFill([
                'type' => ProductType::Simple,
                'status' => ProductStatus::Published,
                'name' => ['de' => $row['name']],
                'slug' => ['de' => Str::slug($row['name'].' '.$sku)],
                'short_description' => $row['properties'] !== '' ? ['de' => $row['properties']] : null,
                'sku' => $sku,
                'price' => $row['price'] ?? 0,
                'is_virtual' => false,
                'sold_individually' => false,
                'published_at' => now(),
            ])->save();

            $this->productsCreated++;
            $this->touched[$product->id] = true;

            return $product;
        }

        if ($product->trashed()) {
            $product->restore();
        }

        // Weitere Charge eines Produkts, das in diesem Lauf schon dran war: nicht erneut überschreiben.
        if (isset($this->touched[$product->id])) {
            if ((string) $product->name !== $row['name']) {
                $this->warnings[] = "Zeile {$line}: Bezeichnung „{$row['name']}“ weicht vom Produkt „{$product->name}“ ({$sku}) ab. Die Charge wird dem Produkt zugeordnet.";
            }

            return $product;
        }

        $product->forceFill([
            'name' => ['de' => $row['name']],
            'short_description' => $row['properties'] !== '' ? ['de' => $row['properties']] : $product->short_description,
            'price' => $row['price'] ?? $product->price,
        ])->save();

        $this->productsUpdated++;
        $this->touched[$product->id] = true;

        return $product;
    }

    /**
     * @param  array{sku: string, batch: string, name: string, properties: string, variant: string, price: int|null, unit: string, stock: int, comment: string}  $row
     */
    private function batch(Product $product, array $row, bool $updateStock): void
    {
        /** @var Batch|null $batch */
        $batch = Batch::query()
            ->where('product_id', $product->id)
            ->where('batch_number', $row['batch'] !== '' ? $row['batch'] : null)
            ->first();

        $attributes = [
            'variant' => $row['variant'] !== '' ? $row['variant'] : null,
            'unit' => $row['unit'] !== '' ? $row['unit'] : 'Stück',
            'price' => $row['price'] !== null && $row['price'] !== $product->price ? $row['price'] : null,
            'note' => $row['comment'] !== '' ? $row['comment'] : null,
        ];

        if ($batch === null) {
            $batch = new Batch([
                'product_id' => $product->id,
                'batch_number' => $row['batch'] !== '' ? $row['batch'] : null,
                'quantity' => $row['stock'],
                ...$attributes,
            ]);
            $batch->movementNote = 'Import Artikelstammliste';
            $batch->save();
            $this->batchesCreated++;

            return;
        }

        $batch->fill($attributes);

        if ($updateStock) {
            $batch->quantity = $row['stock'];
            $batch->movementNote = 'Import Artikelstammliste';
        }

        $batch->save();
        $this->batchesUpdated++;
    }

    /**
     * Steuerklasse für neue Produkte: ohne Standardklasse wird „Standard 19 %“ angelegt.
     */
    private function ensureTaxClass(): void
    {
        if (TaxClass::query()->where('is_default', true)->exists()) {
            return;
        }

        $class = new TaxClass;
        $class->forceFill(['name' => ['de' => 'Standard'], 'is_default' => true])->save();
        $class->rates()->create(['country' => null, 'rate' => 1900, 'name' => ['de' => 'MwSt. 19 %'], 'priority' => 0]);

        $this->warnings[] = 'Keine Standard-Steuerklasse vorhanden: „Standard“ mit 19 % angelegt (Shop-Einstellungen → Steuerklassen).';
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @return array{0: int, 1: array<string, string>}
     */
    private function header(array $rows): array
    {
        foreach ($rows as $index => $cells) {
            $map = [];

            foreach ($cells as $column => $value) {
                $normalized = mb_strtolower(trim($value));

                foreach (self::COLUMNS as $field => $aliases) {
                    foreach ($aliases as $alias) {
                        if (! isset($map[$field]) && str_starts_with($normalized, $alias)) {
                            $map[$field] = $column;
                        }
                    }
                }
            }

            if (isset($map['sku'], $map['name'])) {
                return [$index, $map];
            }
        }

        throw new \RuntimeException('Kopfzeile mit „Artikelnummer“ und „Artikelbezeichnung“ nicht gefunden.');
    }

    /**
     * @param  array<string, string>  $cells
     * @param  array<string, string>  $map
     * @return array{sku: string, batch: string, name: string, properties: string, variant: string, price: int|null, unit: string, stock: int, comment: string}
     */
    private function mapRow(array $cells, array $map): array
    {
        $get = static fn (string $field): string => isset($map[$field]) ? trim($cells[$map[$field]] ?? '') : '';
        $price = str_replace([' ', '€'], '', $get('price'));
        // „7,50“ und „7.5“ zulassen.
        $price = str_contains($price, ',') ? str_replace(['.', ','], ['', '.'], $price) : $price;

        return [
            'sku' => $get('sku'),
            'batch' => $get('batch'),
            'name' => $get('name'),
            'properties' => $get('properties'),
            'variant' => $get('variant'),
            'price' => is_numeric($price) ? (int) round((float) $price * 100) : null,
            'unit' => $get('unit'),
            'stock' => (int) round((float) str_replace(',', '.', $get('stock'))),
            'comment' => $get('comment'),
        ];
    }
}
