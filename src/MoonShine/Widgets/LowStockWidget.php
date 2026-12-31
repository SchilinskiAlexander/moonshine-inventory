<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\MoonShine\Widgets;

use Illuminate\Database\Eloquent\Builder;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\FlexibleRender;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Column;
use MoonShine\UI\Components\Layout\Grid;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineAnalytics\Contracts\DashboardWidget;
use SchilinskiAlexander\MoonShineInventory\Models\Batch;
use SchilinskiAlexander\MoonShineInventory\MoonShine\Resources\BatchResource;

/**
 * Knappe und ausverkaufte Chargen auf der Übersicht (moonshine-analytics).
 */
final class LowStockWidget implements DashboardWidget
{
    public function position(): int
    {
        return 20;
    }

    /**
     * @return list<ComponentContract>
     */
    public function components(): array
    {
        $t = static fn (string $key, array $replace = []): string => (string) __('moonshine-inventory::messages.'.$key, $replace);
        $default = (int) config('moonshine-inventory.low_stock_threshold', 5);

        $low = static fn (): Builder => Batch::query()
            ->where('is_active', true)
            ->whereRaw('quantity <= COALESCE(low_stock_threshold, ?)', [$default]);

        $batches = $low()->with('product')->orderBy('quantity')->limit(8)->get();
        $empty = $low()->where('quantity', '<=', 0)->count();
        $total = $low()->count();

        $resource = app(BatchResource::class);

        $rows = $batches->map(static fn (Batch $batch): array => [
            'item' => '<a class="text-primary underline" href="'.e($resource->getFormPageUrl($batch->getKey())).'">'
                .e((string) ($batch->product->name ?? '–')).'</a>'
                .($batch->variant || $batch->batch_number
                    ? '<br><small>'.e(implode(' · ', array_filter([$batch->variant, $batch->batch_number]))).'</small>'
                    : ''),
            'stock' => '<span class="badge '.($batch->quantity <= 0 ? 'badge-error' : 'badge-warning').'">'
                .e((string) $batch->quantity).' / '.e((string) $batch->threshold()).'</span>',
        ])->all();

        $title = $t('widget.low_stock')
            .($total > 0 ? ' · '.trans_choice('moonshine-inventory::messages.widget.low_stock_count', $total, ['count' => $total]) : '')
            .($empty > 0 ? ' · '.$t('widget.empty_count', ['count' => $empty]) : '');

        return [
            Grid::make([
                Column::make([
                    Box::make($title, [
                        $rows === []
                            ? FlexibleRender::make('<p>'.e($t('widget.all_good')).'</p>')
                            : TableBuilder::make([
                                Text::make($t('fields.product'), 'item')->unescape(),
                                Text::make($t('widget.stock_threshold'), 'stock')->unescape(),
                            ], $rows)->simple()->preview(),
                        ActionButton::make($t('batches'), $resource->getIndexPageUrl())->icon('archive-box'),
                    ]),
                ]),
            ]),
        ];
    }
}
