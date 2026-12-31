<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use SchilinskiAlexander\MoonShineInventory\Enums\MovementType;
use SchilinskiAlexander\MoonShineInventory\Exceptions\InsufficientStock;
use SchilinskiAlexander\MoonShineInventory\Models\Batch;
use SchilinskiAlexander\MoonShineInventory\Models\Movement;
use SchilinskiAlexander\MoonShineInventory\StockService;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\Product;

beforeEach(function (): void {
    $this->product = Product::factory()->create(['price' => 1500]);
    $this->stock = app(StockService::class);
});

function batch(Product $product, int $quantity, array $attributes = []): Batch
{
    return Batch::query()->create(['product_id' => $product->id, 'unit' => 'Stück', 'quantity' => $quantity, 'is_active' => true, ...$attributes])->fresh();
}

function stockOrder(Product $product, int $quantity): Order
{
    $order = Order::factory()->create();
    $order->items()->create([
        'product_id' => $product->id, 'name' => $product->name, 'quantity' => $quantity, 'unit_price' => 1500,
        'subtotal' => 1500 * $quantity, 'discount' => 0, 'tax_rate' => 0, 'tax_amount' => 0, 'total' => 1500 * $quantity,
    ]);

    return $order;
}

it('protokolliert Anfangsbestand und Korrektur', function (): void {
    $batch = batch($this->product, 10);
    $batch->update(['quantity' => 7]);

    expect($batch->movements()->reorder('id')->get()->map(fn (Movement $m): array => [$m->type, $m->quantity, $m->balance])->all())
        ->toBe([[MovementType::Receipt, 10, 10], [MovementType::Correction, -3, 7]]);
});

it('verkauft nicht mehr als vorhanden, außer es ist erlaubt', function (): void {
    $batch = batch($this->product, 2);

    expect(fn () => $this->stock->sell($batch, 3))->toThrow(InsufficientStock::class)
        ->and($batch->fresh()->quantity)->toBe(2);

    config(['moonshine-inventory.allow_negative' => true]);
    $this->stock->sell($batch, 3);

    expect($batch->fresh()->quantity)->toBe(-1);
});

it('bucht Bestellungen von der ältesten Charge zuerst ab, aber nur einmal', function (): void {
    $old = batch($this->product, 2);
    $new = batch($this->product, 5);
    $order = stockOrder($this->product, 4);

    event(new OrderPlaced($order));
    event(new OrderPlaced($order));

    expect($old->fresh()->quantity)->toBe(0)->and($new->fresh()->quantity)->toBe(3);
});

it('bucht nach Storno zurück und nach Aufhebung erneut ab', function (): void {
    $batch = batch($this->product, 5);
    $order = stockOrder($this->product, 2);
    $this->stock->consumeOrder($order);

    $this->stock->restockOrder($order);
    $this->stock->restockOrder($order);
    expect($batch->fresh()->quantity)->toBe(5);

    $this->stock->reconsumeOrder($order);
    expect($batch->fresh()->quantity)->toBe(3);

    $this->stock->restockOrder($order);
    $this->stock->reconsumeOrder($order);
    expect($batch->fresh()->quantity)->toBe(3);
});

it('entfernt Bewegungen gelöschter Bestellungen und stellt den Bestand her', function (): void {
    $batch = batch($this->product, 5);
    $order = stockOrder($this->product, 2);
    $this->stock->consumeOrder($order);

    $this->stock->purgeOrder($order);

    expect($batch->fresh()->quantity)->toBe(5)
        ->and(Movement::query()->where('order_id', $order->id)->exists())->toBeFalse();
});

it('nutzt den Preis der Charge, sonst den Produktpreis', function (): void {
    expect(batch($this->product, 1)->effectivePrice())->toBe(1500)
        ->and(batch($this->product, 1, ['price' => 990])->effectivePrice())->toBe(990);
});

it('hat für jede deutsche Übersetzung eine englische', function (): void {
    $keys = static fn (string $locale): array => array_keys(Arr::dot(require __DIR__."/../../lang/{$locale}/messages.php"));

    expect($keys('en'))->toBe($keys('de'));
});
