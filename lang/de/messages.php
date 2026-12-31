<?php

declare(strict_types=1);

return [
    'menu' => 'Lager',
    'batches' => 'Lagerbestand',
    'movements' => 'Lagerbewegungen',
    'batch' => 'Charge',
    'insufficient' => '„:item“: nur noch :available verfügbar (angefragt: :requested).',

    'fields' => [
        'product' => 'Produkt',
        'sku' => 'Artikelnummer',
        'batch_number' => 'Charge',
        'variant' => 'Variante',
        'unit' => 'Einheit',
        'price' => 'Preis',
        'price_hint' => 'Leer lassen = Produktpreis. Nur ausfüllen, wenn diese Charge anders kostet.',
        'effective_price' => 'Verkaufspreis',
        'quantity' => 'Bestand',
        'quantity_hint' => 'Änderungen werden als Korrektur in den Lagerbewegungen protokolliert.',
        'low_stock_threshold' => 'Meldebestand',
        'low_stock_threshold_hint' => 'Leer = Standard aus der Konfiguration.',
        'is_active' => 'Aktiv (in der Kasse wählbar)',
        'note' => 'Notiz',
        'type' => 'Art',
        'movement_quantity' => 'Menge',
        'balance' => 'Bestand danach',
        'order' => 'Bestellung',
        'admin' => 'Von',
        'date' => 'Datum',
    ],

    'filters' => [
        'all' => 'Alle',
        'in_stock' => 'Auf Lager',
        'low' => 'Knapp',
        'empty' => 'Ausverkauft',
        'inactive' => 'Inaktiv',
    ],

    'widget' => [
        'low_stock' => 'Lager knapp',
        'low_stock_count' => ':count Charge|:count Chargen',
        'empty_count' => ':count ausverkauft',
        'stock_threshold' => 'Bestand / Meldebestand',
        'all_good' => 'Alle aktiven Chargen sind ausreichend auf Lager.',
    ],

    'movement_types' => [
        'receipt' => 'Wareneingang',
        'sale' => 'Verkauf',
        'correction' => 'Korrektur',
        'cancellation' => 'Rückbuchung',
    ],
];
