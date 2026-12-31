<?php

declare(strict_types=1);

return [
    'menu' => 'Inventory',
    'batches' => 'Stock',
    'movements' => 'Stock movements',
    'batch' => 'Batch',
    'insufficient' => '":item": only :available left (requested: :requested).',

    'fields' => [
        'product' => 'Product',
        'sku' => 'SKU',
        'batch_number' => 'Batch',
        'variant' => 'Variant',
        'unit' => 'Unit',
        'price' => 'Price',
        'price_hint' => 'Leave empty to use the product price. Only fill in if this batch has a different price.',
        'effective_price' => 'Sales price',
        'quantity' => 'Stock',
        'quantity_hint' => 'Changes are recorded as a correction in the stock movements.',
        'low_stock_threshold' => 'Reorder level',
        'low_stock_threshold_hint' => 'Empty = default from the configuration.',
        'is_active' => 'Active (selectable at the point of sale)',
        'note' => 'Note',
        'type' => 'Type',
        'movement_quantity' => 'Quantity',
        'balance' => 'Stock afterwards',
        'order' => 'Order',
        'admin' => 'By',
        'date' => 'Date',
    ],

    'filters' => [
        'all' => 'All',
        'in_stock' => 'In stock',
        'low' => 'Low',
        'empty' => 'Sold out',
        'inactive' => 'Inactive',
    ],

    'widget' => [
        'low_stock' => 'Low stock',
        'low_stock_count' => ':count batch|:count batches',
        'empty_count' => ':count sold out',
        'stock_threshold' => 'Stock / reorder level',
        'all_good' => 'All active batches are sufficiently in stock.',
    ],

    'movement_types' => [
        'receipt' => 'Goods receipt',
        'sale' => 'Sale',
        'correction' => 'Correction',
        'cancellation' => 'Reversal',
    ],
];
