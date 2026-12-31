<?php

declare(strict_types=1);

return [
    'menu' => 'Склад',
    'batches' => 'Складские остатки',
    'movements' => 'Движения товаров',
    'batch' => 'Партия',
    'insufficient' => '«:item»: доступно только :available (запрошено: :requested).',

    'fields' => [
        'product' => 'Товар',
        'sku' => 'Артикул',
        'batch_number' => 'Партия',
        'variant' => 'Вариант',
        'unit' => 'Единица',
        'price' => 'Цена',
        'price_hint' => 'Оставьте пустым, чтобы использовать цену товара. Заполняйте, только если цена этой партии отличается.',
        'effective_price' => 'Цена продажи',
        'quantity' => 'Остаток',
        'quantity_hint' => 'Изменения записываются в движения товаров как корректировка.',
        'low_stock_threshold' => 'Минимальный остаток',
        'low_stock_threshold_hint' => 'Пусто = значение по умолчанию из конфигурации.',
        'is_active' => 'Активна (доступна для выбора на кассе)',
        'note' => 'Заметка',
        'type' => 'Тип',
        'movement_quantity' => 'Количество',
        'balance' => 'Остаток после',
        'order' => 'Заказ',
        'admin' => 'Кем',
        'date' => 'Дата',
    ],

    'filters' => [
        'all' => 'Все',
        'in_stock' => 'В наличии',
        'low' => 'Заканчиваются',
        'empty' => 'Распроданы',
        'inactive' => 'Неактивные',
    ],

    'widget' => [
        'low_stock' => 'Заканчивается на складе',
        'low_stock_count' => ':count партия|:count партии|:count партий',
        'empty_count' => 'распродано: :count',
        'stock_threshold' => 'Остаток / минимальный остаток',
        'all_good' => 'Все активные партии есть на складе в достаточном количестве.',
    ],

    'movement_types' => [
        'receipt' => 'Поступление',
        'sale' => 'Продажа',
        'correction' => 'Корректировка',
        'cancellation' => 'Возврат на склад',
    ],
];
