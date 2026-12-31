<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\MoonShine\Resources;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Fields\Relationships\HasMany;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineInventory\Models\Batch;
use SchilinskiAlexander\MoonShineInventory\MoonShine\Resources\Pages\BatchFormPage;
use SchilinskiAlexander\MoonShineInventory\MoonShine\Resources\Pages\BatchIndexPage;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\Money;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\ProductResource;
use SchilinskiAlexander\MoonShineShop\Support\Price;

/**
 * Lagerbestand je Charge.
 *
 * @extends ModelResource<Batch>
 */
#[Group('moonshine-inventory::messages.menu', 'archive-box', translatable: true)]
#[Order(25)]
#[Icon('archive-box')]
class BatchResource extends ModelResource
{
    protected string $model = Batch::class;

    protected string $column = 'batch_number';

    protected array $with = ['product'];

    protected bool $columnSelection = true;

    public function getTitle(): string
    {
        return (string) __('moonshine-inventory::messages.batches');
    }

    protected function pages(): array
    {
        return [BatchIndexPage::class, BatchFormPage::class, DetailPage::class];
    }

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        return $builder->orderBy('product_id')->orderBy('id');
    }

    protected function search(): array
    {
        return ['batch_number', 'variant', 'product.sku', 'product.name'];
    }

    protected function indexFields(): iterable
    {
        $t = static fn (string $key): string => (string) __('moonshine-inventory::messages.fields.'.$key);

        return [
            BelongsTo::make($t('product'), 'product', static fn (Product $product): string => (string) $product->name, resource: ProductResource::class),
            Text::make($t('sku'), 'product.sku'),
            Text::make($t('variant'), 'variant'),
            Text::make($t('batch_number'), 'batch_number'),
            Text::make($t('effective_price'), 'price', static fn (Batch $batch): string => Price::format($batch->effectivePrice())),
            Number::make($t('quantity'), 'quantity')
                ->badge(static fn (mixed $value, Number $field): string => self::stockColor($field->getData()?->getOriginal())->value)
                ->sortable(),
            Text::make($t('unit'), 'unit'),
            Switcher::make($t('is_active'), 'is_active')->updateOnPreview(),
        ];
    }

    protected function detailFields(): iterable
    {
        $t = static fn (string $key): string => (string) __('moonshine-inventory::messages.fields.'.$key);

        return [
            ...$this->indexFields(),
            Number::make($t('low_stock_threshold'), 'low_stock_threshold'),
            Textarea::make($t('note'), 'note'),
            HasMany::make(__('moonshine-inventory::messages.movements'), 'movements', resource: MovementResource::class)
                ->creatable(false),
        ];
    }

    protected function formFields(): iterable
    {
        $t = static fn (string $key): string => (string) __('moonshine-inventory::messages.fields.'.$key);
        $units = (array) config('moonshine-inventory.units', ['Stück']);

        return [
            BelongsTo::make($t('product'), 'product', static fn (Product $product): string => $product->name.($product->sku !== null ? ' ('.$product->sku.')' : ''), resource: ProductResource::class)
                ->required()
                ->asyncSearch('sku', static fn (EloquentBuilder|Relation $query, string $term): EloquentBuilder|Relation => $query->where(static function (Builder $q) use ($term): void {
                    $q->where('sku', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%");
                })),
            Text::make($t('variant'), 'variant'),
            Text::make($t('batch_number'), 'batch_number'),
            Select::make($t('unit'), 'unit')->options(array_combine($units, $units))->default($units[0] ?? 'Stück'),
            Money::make($t('price'), 'price')->nullable()->hint($t('price_hint')),
            Number::make($t('quantity'), 'quantity')->default(0)->hint($t('quantity_hint')),
            Number::make($t('low_stock_threshold'), 'low_stock_threshold')->min(0)->nullable()->hint($t('low_stock_threshold_hint')),
            Switcher::make($t('is_active'), 'is_active')->default(true),
            Textarea::make($t('note'), 'note'),
        ];
    }

    public static function stockColor(mixed $batch): Color
    {
        if (! $batch instanceof Batch) {
            return Color::GRAY;
        }

        return match (true) {
            $batch->quantity <= 0 => Color::RED,
            $batch->isLow() => Color::YELLOW,
            default => Color::GREEN,
        };
    }
}
