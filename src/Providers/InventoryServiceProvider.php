<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineInventory\Providers;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;
use SchilinskiAlexander\MoonShineAnalytics\Contracts\DashboardWidget;
use SchilinskiAlexander\MoonShineInventory\Console\ImportArticles;
use SchilinskiAlexander\MoonShineInventory\Listeners\SyncOrderStock;
use SchilinskiAlexander\MoonShineInventory\Models\Batch;
use SchilinskiAlexander\MoonShineInventory\MoonShine\Resources\BatchResource;
use SchilinskiAlexander\MoonShineInventory\MoonShine\Resources\MovementResource;
use SchilinskiAlexander\MoonShineInventory\MoonShine\Widgets\LowStockWidget;
use SchilinskiAlexander\MoonShineInventory\StockService;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;
use SchilinskiAlexander\MoonShineShop\Events\OrderPurging;
use SchilinskiAlexander\MoonShineShop\Events\OrderStatusChanged;
use SchilinskiAlexander\MoonShineShop\Models\Product;

final class InventoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/moonshine-inventory.php', 'moonshine-inventory');

        $this->app->singleton(StockService::class);

        // Baustein für die Übersicht, nur wenn moonshine-analytics installiert ist.
        if (interface_exists(DashboardWidget::class)) {
            $this->app->tag([LowStockWidget::class], 'moonshine-analytics.dashboard');
        }
    }

    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'moonshine-inventory');

        // Chargen am Produkt, ohne das Shop-Model anzupassen.
        Product::resolveRelationUsing('inventoryBatches', static fn (Product $product): HasMany => $product->hasMany(Batch::class));

        Event::listen(OrderPlaced::class, [SyncOrderStock::class, 'placed']);
        Event::listen(OrderStatusChanged::class, [SyncOrderStock::class, 'statusChanged']);
        Event::listen(OrderPurging::class, [SyncOrderStock::class, 'purging']);

        if ($this->app->runningInConsole()) {
            $this->commands([ImportArticles::class]);

            $this->publishes([
                __DIR__.'/../../config/moonshine-inventory.php' => config_path('moonshine-inventory.php'),
            ], 'moonshine-inventory-config');

            $this->publishes([
                __DIR__.'/../../lang' => $this->app->langPath('vendor/moonshine-inventory'),
            ], 'moonshine-inventory-lang');
        }

        $core->resources([
            BatchResource::class,
            MovementResource::class,
        ]);
    }
}
