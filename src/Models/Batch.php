<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use SchilinskiAlexander\MoonShineInventory\Enums\MovementType;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Charge eines Produkts mit eigenem Bestand und optional eigenem Verkaufspreis.
 *
 * Bestandsänderungen über das Admin-Formular (Anlegen, Bestand ändern) werden
 * automatisch als Wareneingang bzw. Korrektur protokolliert. Verkäufe und
 * Rückbuchungen laufen über den StockService.
 *
 * @property int $id
 * @property int $product_id
 * @property string|null $batch_number
 * @property string|null $variant
 * @property string $unit
 * @property int|null $price
 * @property int $quantity
 * @property int|null $low_stock_threshold
 * @property bool $is_active
 * @property string|null $note
 * @property-read Product|null $product
 */
class Batch extends Model
{
    protected $table = 'inventory_batches';

    protected $guarded = ['id'];

    /**
     * Notiz für die automatisch angelegte Bewegung beim nächsten Speichern (z. B. „Import“).
     */
    public ?string $movementNote = null;

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::created(static function (Batch $batch): void {
            if ($batch->quantity !== 0) {
                $batch->recordMovement(MovementType::Receipt, $batch->quantity);
            }
        });

        static::updated(static function (Batch $batch): void {
            if ($batch->wasChanged('quantity')) {
                $delta = $batch->quantity - (int) $batch->getOriginal('quantity');
                $batch->recordMovement(MovementType::Correction, $delta);
            }
        });
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return HasMany<Movement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(Movement::class)->latest('id');
    }

    /**
     * Verkaufspreis in Cent: Preis der Charge, sonst aktueller Produktpreis.
     */
    public function effectivePrice(): int
    {
        return $this->price ?? (int) $this->product?->currentPrice();
    }

    public function threshold(): int
    {
        return $this->low_stock_threshold ?? (int) config('moonshine-inventory.low_stock_threshold', 5);
    }

    public function isLow(): bool
    {
        return $this->quantity > 0 && $this->quantity <= $this->threshold();
    }

    /**
     * Anzeigename, z. B. „Umhängetasche · Schwarz, 40 cm · Charge A-01“.
     */
    public function label(): string
    {
        return implode(' · ', array_filter([
            (string) ($this->product->name ?? ''),
            $this->variant,
            $this->batch_number !== null ? __('moonshine-inventory::messages.batch').' '.$this->batch_number : null,
        ], static fn (?string $part): bool => $part !== null && $part !== ''));
    }

    private function recordMovement(MovementType $type, int $quantity): void
    {
        $this->movements()->create([
            'type' => $type,
            'quantity' => $quantity,
            'balance' => $this->quantity,
            'admin_id' => auth('moonshine')->id(),
            'note' => $this->movementNote,
        ]);

        $this->movementNote = null;
    }
}
