<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\Exceptions;

use RuntimeException;
use SchilinskiAlexander\MoonShineInventory\Models\Batch;

final class InsufficientStock extends RuntimeException
{
    public function __construct(public readonly Batch $batch, public readonly int $requested)
    {
        parent::__construct((string) __('moonshine-inventory::messages.insufficient', [
            'item' => $batch->label(),
            'available' => $batch->quantity,
            'requested' => $requested,
        ]));
    }
}
