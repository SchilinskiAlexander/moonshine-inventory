<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\Listeners;

use SchilinskiAlexander\MoonShineInventory\StockService;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;
use SchilinskiAlexander\MoonShineShop\Events\OrderPurging;
use SchilinskiAlexander\MoonShineShop\Events\OrderStatusChanged;

/**
 * Hält den Bestand mit den Bestellungen synchron:
 * - neue Bestellung: Positionen ohne Buchung abbuchen (FIFO)
 * - Storno/Erstattung: verkaufte Mengen zurückbuchen
 * - Storno wieder aufgehoben: erneut abbuchen
 * - Bestellung gelöscht (Testbestellung): Bewegungen entfernen, Bestand zurück
 */
final readonly class SyncOrderStock
{
    public function __construct(private StockService $stock) {}

    public function placed(OrderPlaced $event): void
    {
        if (config('moonshine-inventory.consume_shop_orders', true)) {
            $this->stock->consumeOrder($event->order);
        }
    }

    public function statusChanged(OrderStatusChanged $event): void
    {
        if (\in_array($event->to, [OrderStatus::Cancelled, OrderStatus::Refunded, OrderStatus::Failed], true)) {
            $this->stock->restockOrder($event->order, $event->to->toString());

            return;
        }

        if (\in_array($event->from, [OrderStatus::Cancelled, OrderStatus::Failed], true)) {
            $this->stock->reconsumeOrder($event->order);
        }
    }

    public function purging(OrderPurging $event): void
    {
        $this->stock->purgeOrder($event->order);
    }
}
