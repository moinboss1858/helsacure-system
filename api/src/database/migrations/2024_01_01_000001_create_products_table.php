<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('vendor')->nullable();
            $table->string('vendor_sku')->nullable();
            $table->string('name');
            $table->string('strength')->nullable();
            $table->string('full_name');
            $table->string('category')->nullable();
            $table->string('sub_category')->nullable();
            $table->decimal('mrp', 10, 2)->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->boolean('prescription_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('slug')->nullable();
            $table->timestamps();
            $table->index('full_name');
            $table->index(['vendor', 'vendor_sku']);
            $table->index(['category', 'sub_category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};