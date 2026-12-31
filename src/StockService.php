<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory;

use Illuminate\Support\Facades\DB;
use SchilinskiAlexander\MoonShineInventory\Enums\MovementType;
use SchilinskiAlexander\MoonShineInventory\Exceptions\InsufficientStock;
use SchilinskiAlexander\MoonShineInventory\Models\Batch;
use SchilinskiAlexander\MoonShineInventory\Models\Movement;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\OrderItem;

/**
 * Bestandsbuchungen mit Zeilensperre, damit zwei gleichzeitige Verkäufe
 * (z. B. zwei Handys am Stand) nicht denselben Bestand verkaufen.
 *
 * Gebucht wird über den Query-Builder, nicht über das Model: Die Model-Events
 * der Charge sind für manuelle Korrekturen im Admin reserviert.
 */
final class StockService
{
    /**
     * Prüft, ob die Menge verfügbar ist (ohne zu buchen).
     *
     * @throws InsufficientStock
     */
    public function ensureAvailable(Batch $batch, int $quantity): void
    {
        if (! $this->allowNegative() && $batch->quantity < $quantity) {
            throw new InsufficientStock($batch, $quantity);
        }
    }

    /**
     * Bucht einen Verkauf von einer bestimmten Charge ab.
     *
     * @throws InsufficientStock
     */
    public function sell(Batch $batch, int $quantity, ?Order $order = null, ?OrderItem $item = null, bool $force = false): Movement
    {
        return $this->book($batch, MovementType::Sale, -$quantity, $order, $item, null, $force || $this->allowNegative());
    }

    /**
     * Wareneingang auf eine Charge.
     */
    public function receive(Batch $batch, int $quantity, ?string $note = null): Movement
    {
        return $this->book($batch, MovementType::Receipt, $quantity, note: $note, allowNegative: true);
    }

    /**
     * Bucht die Positionen einer Bestellung ab, für die noch keine Bewegung
     * existiert (z. B. aus dem Online-Checkout), älteste Charge mit Bestand zuerst.
     * Produkte ohne Chargen werden nicht im Lager geführt und übersprungen.
     */
    public function consumeOrder(Order $order): void
    {
        $order->loadMissing('items');

        foreach ($order->items as $item) {
            if ($item->product_id === null || $item->quantity < 1) {
                continue;
            }

            if (Movement::query()->where('order_item_id', $item->id)->exists()) {
                continue;
            }

            $this->consumeFifo($order, $item);
        }
    }

    /**
     * Bucht nach Storno oder Erstattung alle verkauften Mengen der Bestellung
     * zurück. Mehrfach aufrufbar: zurückgebucht wird nur der offene Saldo je Charge.
     */
    public function restockOrder(Order $order, ?string $note = null): void
    {
        $groups = Movement::query()
            ->where('order_id', $order->id)
            ->groupBy('batch_id', 'order_item_id')
            ->selectRaw('batch_id, order_item_id, SUM(quantity) as net')
            ->get();

        foreach ($groups as $group) {
            $net = (int) $group->getAttribute('net');
            $batch = $net < 0 ? Batch::query()->find($group->getAttribute('batch_id')) : null;

            if ($batch !== null) {
                $item = $group->getAttribute('order_item_id') !== null
                    ? OrderItem::query()->find($group->getAttribute('order_item_id'))
                    : null;

                $this->book($batch, MovementType::Cancellation, -$net, $order, $item, $note, true);
            }
        }
    }

    /**
     * Bestellung wird gelöscht (Testbestellung): offenen Saldo je Charge
     * zurückbuchen und alle Bewegungen der Bestellung entfernen, als hätte
     * es den Verkauf nie gegeben.
     */
    public function purgeOrder(Order $order): void
    {
        DB::transaction(static function () use ($order): void {
            $groups = Movement::query()
                ->where('order_id', $order->id)
                ->groupBy('batch_id')
                ->selectRaw('batch_id, SUM(quantity) as net')
                ->get();

            foreach ($groups as $group) {
                $net = (int) $group->getAttribute('net');

                if ($net !== 0) {
                    Batch::query()->whereKey($group->getAttribute('batch_id'))->lockForUpdate()->first();
                    Batch::query()->whereKey($group->getAttribute('batch_id'))->update([
                        'quantity' => DB::raw('quantity - ('.$net.')'),
                        'updated_at' => now(),
                    ]);
                }
            }

            Movement::query()->where('order_id', $order->id)->delete();
        });
    }

    /**
     * Storno aufgehoben: Positionen erneut von derselben Charge abbuchen wie
     * beim ersten Verkauf; Positionen ganz ohne Buchung per FIFO.
     */
    public function reconsumeOrder(Order $order): void
    {
        $order->loadMissing('items');

        foreach ($order->items as $item) {
            $movements = Movement::query()->where('order_item_id', $item->id)->orderBy('id')->get();

            if ($movements->isEmpty()) {
                if ($item->product_id !== null && $item->quantity > 0) {
                    $this->consumeFifo($order, $item);
                }

                continue;
            }

            if ((int) $movements->sum('quantity') !== 0) {
                continue;
            }

            // Mengen des ersten Verkaufs (bis zur ersten Rückbuchung), nicht die Summe aller Zyklen.
            $firstCycle = $movements->takeUntil(static fn (Movement $m): bool => $m->type === MovementType::Cancellation);

            foreach ($firstCycle->where('type', MovementType::Sale)->groupBy('batch_id') as $batchId => $sales) {
                $batch = Batch::query()->find($batchId);
                $quantity = (int) -$sales->sum('quantity');

                if ($batch !== null && $quantity > 0) {
                    $this->book($batch, MovementType::Sale, -$quantity, $order, $item, null, true);
                }
            }
        }
    }

    private function consumeFifo(Order $order, OrderItem $item): void
    {
        $batches = Batch::query()
            ->where('product_id', $item->product_id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($batches->isEmpty()) {
            return;
        }

        $remaining = $item->quantity;

        foreach ($batches as $batch) {
            if ($remaining === 0) {
                break;
            }

            $take = min($remaining, max(0, $batch->quantity));

            if ($take > 0) {
                $this->book($batch, MovementType::Sale, -$take, $order, $item, null, true);
                $remaining -= $take;
            }
        }

        // Nicht genug Bestand: Rest von der jüngsten Charge (Bestand wird negativ).
        if ($remaining > 0) {
            $this->book($batches->last(), MovementType::Sale, -$remaining, $order, $item, null, true);
        }
    }

    /**
     * @throws InsufficientStock
     */
    private function book(
        Batch $batch,
        MovementType $type,
        int $quantity,
        ?Order $order = null,
        ?OrderItem $item = null,
        ?string $note = null,
        bool $allowNegative = false,
    ): Movement {
        return DB::transaction(static function () use ($batch, $type, $quantity, $order, $item, $note, $allowNegative): Movement {
            $current = (int) Batch::query()->whereKey($batch->id)->lockForUpdate()->value('quantity');
            $balance = $current + $quantity;

            if ($quantity < 0 && $balance < 0 && ! $allowNegative) {
                $batch->quantity = $current;

                throw new InsufficientStock($batch, -$quantity);
            }

            Batch::query()->whereKey($batch->id)->update(['quantity' => $balance, 'updated_at' => now()]);

            // Model aktuell halten, ohne es als „geändert“ zu markieren.
            $batch->setRawAttributes([...$batch->getAttributes(), 'quantity' => $balance], true);

            /** @var Movement */
            return Movement::query()->create([
                'batch_id' => $batch->id,
                'type' => $type,
                'quantity' => $quantity,
                'balance' => $balance,
                'order_id' => $order?->id,
                'order_item_id' => $item?->id,
                'admin_id' => auth('moonshine')->id(),
                'note' => $note,
            ]);
        });
    }

    private function allowNegative(): bool
    {
        return (bool) config('moonshine-inventory.allow_negative', false);
    }
}
