<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->string('phone');
            $table->json('address_json')->nullable();
            $table->text('notes')->nullable();
            $table->string('prescription_file_path')->nullable();
            $table->enum('status', ['new', 'confirmed', 'delivered', 'cancelled'])->default('new');
            $table->decimal('total_estimated', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};