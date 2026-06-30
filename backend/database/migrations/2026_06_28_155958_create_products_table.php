<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('category', ['papel_a4', 'bobines', 'envelopes', 'outros']);
            $table->decimal('base_price', 10, 2);
            $table->string('unit')->default('unidade');
            $table->integer('stock_quantity')->default(0);
            $table->integer('min_stock_level')->default(10);
            $table->boolean('active')->default(1);
            $table->timestamps();

            // Indexes
            $table->index('sku');
            $table->index('category');
            $table->index('active');
            $table->index('name');

            // Fulltext index only for MySQL/MariaDB
            if (DB::connection()->getDriverName() === 'mysql') {
                $table->fullText(['name', 'description'], 'product_search');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
