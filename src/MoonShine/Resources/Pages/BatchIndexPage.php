<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\MoonShine\Resources\Pages;

use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\QueryTags\QueryTag;
use SchilinskiAlexander\MoonShineInventory\MoonShine\Resources\BatchResource;

/**
 * Lagerbestand mit Schnellfiltern (auf Lager, knapp, ausverkauft, inaktiv).
 *
 * @extends IndexPage<BatchResource>
 */
class BatchIndexPage extends IndexPage
{
    /**
     * @return list<\MoonShine\Crud\QueryTags\QueryTag>
     */
    protected function queryTags(): array
    {
        $t = static fn (string $key): string => (string) __('moonshine-inventory::messages.filters.'.$key);
        $default = (int) config('moonshine-inventory.low_stock_threshold', 5);

        return [
            QueryTag::make($t('all'), static fn (Builder $query): Builder => $query)->default(),
            QueryTag::make($t('in_stock'), static fn (Builder $query): Builder => $query->where('quantity', '>', 0)),
            QueryTag::make($t('low'), static fn (Builder $query): Builder => $query
                ->where('is_active', true)
                ->where('quantity', '>', 0)
                ->whereRaw('quantity <= COALESCE(low_stock_threshold, ?)', [$default])),
            QueryTag::make($t('empty'), static fn (Builder $query): Builder => $query->where('quantity', '<=', 0)),
            QueryTag::make($t('inactive'), static fn (Builder $query): Builder => $query->where('is_active', false)),
        ];
    }
}
