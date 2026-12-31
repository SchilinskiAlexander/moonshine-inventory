<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SchilinskiAlexander\MoonShineInventory\Enums\MovementType;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Lagerbewegung (unveränderlich): Menge mit Vorzeichen und Bestand danach.
 *
 * @property int $id
 * @property int $batch_id
 * @property MovementType $type
 * @property int $quantity
 * @property int $balance
 * @property int|null $order_id
 * @property int|null $order_item_id
 * @property int|null $admin_id
 * @property string|null $note
 * @property-read Batch|null $batch
 * @property-read Order|null $order
 */
class Movement extends Model
{
    protected $table = 'inventory_movements';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'quantity' => 'integer',
            'balance' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
