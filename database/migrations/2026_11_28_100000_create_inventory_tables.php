<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Charge (Partie) eines Produkts mit eigenem Bestand und optional eigenem Preis.
        Schema::create('inventory_batches', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->string('batch_number', 100)->nullable();
            $table->string('variant')->nullable();
            $table->string('unit', 30)->default('Stück');
            // Cent; leer = Produktpreis.
            $table->unsignedInteger('price')->nullable();
            $table->integer('quantity')->default(0);
            $table->unsignedInteger('low_stock_threshold')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'batch_number']);
            $table->index(['is_active', 'quantity']);
        });

        Schema::create('inventory_movements', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained('inventory_batches')->cascadeOnDelete();
            $table->string('type', 20)->index();
            // Vorzeichenbehaftet: + Zugang, − Abgang.
            $table->integer('quantity');
            $table->integer('balance');
            $table->foreignId('order_id')->nullable()->constrained('shop_orders')->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('shop_order_items')->nullOnDelete();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'batch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_batches');
    }
};
