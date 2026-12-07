<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('icon_name', 60)->default('checkroom');
            $table->integer('sort_order')->default(0)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('collections', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 140);
            $table->string('slug', 150)->unique();
            $table->string('eyebrow', 80)->nullable();
            $table->string('subtitle', 255)->nullable();
            $table->string('rule_type', 30)->default('manual'); // manual | category | tag
            $table->string('rule_value', 120)->nullable();
            $table->string('banner_image_path')->nullable();
            $table->string('promo_poster_path')->nullable();
            $table->boolean('is_featured_coverflow')->default(false)->index();
            $table->boolean('is_curated_strip')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('legacy_id')->nullable()->unique();
            $table->string('title', 255);
            $table->string('slug', 160)->unique();
            $table->string('media_slug', 120)->unique();
            $table->string('sku', 80)->index();
            $table->text('short_description')->nullable();
            $table->longText('description_html')->nullable();
            $table->text('story')->nullable();
            $table->string('fabric', 180)->default('100% Pure Combed Cotton');
            $table->string('gsm', 40)->nullable();
            $table->string('fit', 80)->default('Oversized')->index();
            $table->string('neck', 80)->default('Classic Round Neck');
            $table->string('print_side', 60)->default('Front & Back');
            $table->text('care_instructions')->nullable();
            $table->string('hsn_code', 20)->default('6109');
            $table->decimal('regular_price', 10, 2)->default(0);
            $table->decimal('sale_price', 10, 2)->default(0);
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->string('badge', 30)->nullable()->index(); // NEW, Bestseller, Limited
            $table->boolean('is_hanging_rack')->default(false)->index();
            $table->string('rack_image_webp')->nullable();
            $table->string('rack_image_avif')->nullable();
            $table->string('video_mp4')->nullable();
            $table->string('video_webm')->nullable();
            $table->string('video_poster')->nullable();
            $table->string('tags_csv', 255)->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->integer('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('category_product', function (Blueprint $table): void {
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->primary(['category_id', 'product_id']);
        });

        Schema::create('collection_product', function (Blueprint $table): void {
            $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('sort_order')->default(0);
            $table->primary(['collection_id', 'product_id']);
        });

        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('legacy_variation_id')->nullable()->index();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('size', 16)->index(); // S, M, L, XL, XXL
            $table->string('color', 60)->default('Black')->index();
            $table->string('color_hex', 20)->default('#111111');
            $table->string('sku', 100)->index();
            $table->decimal('regular_price', 10, 2)->default(0);
            $table->decimal('sale_price', 10, 2)->default(0);
            $table->integer('stock_qty')->default(25);
            $table->string('stock_status', 30)->default('instock');
            $table->unsignedInteger('weight_grams')->default(260);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['product_id', 'size', 'color']);
        });

        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('color', 60)->nullable()->index();
            $table->string('role', 40)->default('gallery'); // main | gallery | variant
            $table->boolean('is_primary')->default(false)->index();
            $table->integer('sort_order')->default(0);
            $table->unsignedInteger('width')->default(0);
            $table->unsignedInteger('height')->default(0);
            $table->text('blur_data_uri')->nullable();
            $table->string('webp_320')->nullable();
            $table->string('avif_320')->nullable();
            $table->string('webp_640')->nullable();
            $table->string('avif_640')->nullable();
            $table->string('webp_1080')->nullable();
            $table->string('avif_1080')->nullable();
            $table->string('webp_1600')->nullable();
            $table->string('avif_1600')->nullable();
            $table->timestamps();
        });

        Schema::create('size_charts', function (Blueprint $table): void {
            $table->id();
            $table->string('fit_type', 80)->index(); // Oversized Unisex, Regular Fit
            $table->string('size', 16);
            $table->decimal('chest_in', 5, 2)->nullable();
            $table->decimal('length_in', 5, 2)->nullable();
            $table->decimal('shoulder_in', 5, 2)->nullable();
            $table->string('notes', 255)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['fit_type', 'size']);
        });

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->integer('delta');
            $table->integer('balance_after');
            $table->string('reason', 40); // import, order, cancel_restore, return, manual
            $table->string('reference_type', 80)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('size_charts');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('collection_product');
        Schema::dropIfExists('category_product');
        Schema::dropIfExists('products');
        Schema::dropIfExists('collections');
        Schema::dropIfExists('categories');
    }
};
