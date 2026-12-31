<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\Console;

use Illuminate\Console\Command;
use SchilinskiAlexander\MoonShineInventory\Import\ArticleListImporter;

final class ImportArticles extends Command
{
    protected $signature = 'inventory:import
        {file : Pfad zur Artikelstammliste (.xlsx)}
        {--update-stock : Bestand vorhandener Chargen auf den Wert der Liste setzen (als Korrektur gebucht)}
        {--dry-run : Nur prüfen, nichts speichern}';

    protected $description = 'Artikelstammliste (eine Zeile je Charge) in Produkte und Chargen importieren';

    public function handle(): int
    {
        $file = (string) $this->argument('file');

        if (! is_file($file)) {
            $this->error("Datei nicht gefunden: {$file}");

            return self::FAILURE;
        }

        $importer = new ArticleListImporter;
        $importer->import($file, (bool) $this->option('update-stock'), (bool) $this->option('dry-run'));

        $this->table(['', 'neu', 'aktualisiert'], [
            ['Produkte', $importer->productsCreated, $importer->productsUpdated],
            ['Chargen', $importer->batchesCreated, $importer->batchesUpdated],
        ]);

        foreach ($importer->warnings as $warning) {
            $this->warn($warning);
        }

        if ($this->option('dry-run')) {
            $this->info('Testlauf: nichts gespeichert.');
        }

        return self::SUCCESS;
    }
}
