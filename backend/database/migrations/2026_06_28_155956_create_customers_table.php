<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->string('tax_id')->unique();
            $table->string('email');
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('country')->default('Portugal');
            $table->foreignId('price_list_id')->constrained()->restrictOnDelete();
            $table->decimal('credit_limit', 10, 2)->default(5000.00);
            $table->integer('payment_terms')->default(30); // days
            $table->boolean('active')->default(1);
            $table->timestamps();

            // Indexes
            $table->index('company_name');
            $table->index('tax_id');
            $table->index('price_list_id');
            $table->index('active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
