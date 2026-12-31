<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\MoonShine\Resources;

use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineInventory\Enums\MovementType;
use SchilinskiAlexander\MoonShineInventory\Models\Batch;
use SchilinskiAlexander\MoonShineInventory\Models\Movement;
use SchilinskiAlexander\MoonShineShop\Models\Order as ShopOrder;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderResource;

/**
 * Lagerbewegungen (nur lesend), neueste zuerst.
 *
 * @extends ModelResource<Movement>
 */
#[Group('moonshine-inventory::messages.menu', 'archive-box', translatable: true)]
#[Order(26)]
#[Icon('arrows-right-left')]
class MovementResource extends ModelResource
{
    protected string $model = Movement::class;

    protected string $column = 'id';

    protected array $with = ['batch.product', 'order'];

    public function getTitle(): string
    {
        return (string) __('moonshine-inventory::messages.movements');
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->empty();
    }

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        return $builder->orderByDesc('id');
    }

    /**
     * @return list<FieldContract>
     */
    protected function filters(): iterable
    {
        $t = static fn (string $key): string => (string) __('moonshine-inventory::messages.fields.'.$key);

        return [
            Enum::make($t('type'), 'type')->attach(MovementType::class)->nullable(),
            BelongsTo::make(__('moonshine-inventory::messages.batch'), 'batch', static fn (Batch $batch): string => $batch->label(), resource: BatchResource::class)
                ->nullable()
                ->searchable(),
        ];
    }

    protected function indexFields(): iterable
    {
        $t = static fn (string $key): string => (string) __('moonshine-inventory::messages.fields.'.$key);

        return [
            Date::make($t('date'), 'created_at')->format('d.m.Y H:i'),
            Text::make(__('moonshine-inventory::messages.batch'), 'batch_id', static fn (Movement $movement): string => (string) $movement->batch?->label()),
            Enum::make($t('type'), 'type')->attach(MovementType::class),
            Number::make($t('movement_quantity'), 'quantity')
                ->badge(static fn (mixed $value): string => ((int) $value < 0 ? Color::RED : Color::GREEN)->value),
            Number::make($t('balance'), 'balance'),
            BelongsTo::make($t('order'), 'order', static fn (ShopOrder $order): string => (string) $order->number, resource: OrderResource::class)
                ->nullable(),
            Text::make($t('admin'), 'admin_id', static fn (Movement $movement): string => $movement->admin_id !== null
                ? (string) (MoonshineUser::query()->whereKey($movement->admin_id)->value('name') ?? '–')
                : '–'),
            Text::make($t('note'), 'note'),
        ];
    }

    protected function formFields(): iterable
    {
        return [];
    }
}
