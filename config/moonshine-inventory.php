<?php

declare(strict_types=1);

return [
    /*
    | Ab diesem Bestand gilt eine Charge als „knapp“ (Badge gelb, Schnellfilter).
    | Je Charge überschreibbar.
    */
    'low_stock_threshold' => (int) env('INVENTORY_LOW_STOCK', 5),

    /*
    | Verkauf über den Bestand hinaus erlauben (Bestand wird negativ).
    | Aus: Kasse und StockService lehnen ab, wenn nicht genug da ist.
    | Online-Bestellungen ohne Charge werden immer gebucht (FIFO), da sie
    | nachträglich nicht abgelehnt werden können.
    */
    'allow_negative' => (bool) env('INVENTORY_ALLOW_NEGATIVE', false),

    /*
    | Bestellungen aus dem Shop-Checkout (ohne gewählte Charge) automatisch
    | vom Bestand abbuchen, älteste Charge zuerst.
    */
    'consume_shop_orders' => true,

    /*
    | Einheiten zur Auswahl an der Charge.
    */
    'units' => ['Stück', 'Set', 'Paar', 'Packung'],
];
