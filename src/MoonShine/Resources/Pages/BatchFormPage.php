<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\MoonShine\Resources\Pages;

use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use SchilinskiAlexander\MoonShineInventory\Models\Batch;
use SchilinskiAlexander\MoonShineInventory\MoonShine\Resources\BatchResource;

/**
 * @extends FormPage<BatchResource, Batch>
 */
class BatchFormPage extends FormPage
{
    protected function rules(DataWrapperContract $item): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:shop_products,id'],
            'batch_number' => [
                'nullable', 'string', 'max:100',
                Rule::unique('inventory_batches', 'batch_number')
                    ->where('product_id', (int) request()->input('product_id'))
                    ->ignore($item->getKey()),
            ],
            'variant' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:30'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'quantity' => ['required', 'integer'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
