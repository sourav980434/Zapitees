<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hanging_rack_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('title', 180);
            $table->string('rack_image_webp');
            $table->string('rack_image_avif')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(100)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hanging_rack_items');
    }
};
