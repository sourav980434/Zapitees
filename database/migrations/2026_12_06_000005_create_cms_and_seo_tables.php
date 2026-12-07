<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table): void {
            $table->id();
            $table->string('slot', 40)->default('hero')->index(); // hero | announcement | collection_promo
            $table->string('eyebrow', 80)->nullable();
            $table->string('title_main', 140)->nullable();
            $table->string('title_script', 120)->nullable();
            $table->string('subtitle', 255)->nullable();
            $table->string('cta_text', 60)->nullable();
            $table->string('cta_url', 255)->nullable();
            $table->string('desktop_image')->nullable();
            $table->string('mobile_image')->nullable();
            $table->integer('sort_order')->default(0)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('lookbook_looks', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 140);
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('image_path');
            $table->decimal('hotspot_x', 5, 2)->default(52.00);
            $table->decimal('hotspot_y', 5, 2)->default(48.00);
            $table->integer('sort_order')->default(0)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('author_name', 120);
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('quote');
            $table->string('photo_path')->nullable();
            $table->boolean('is_verified_buyer')->default(true);
            $table->boolean('is_approved')->default(false)->index();
            $table->boolean('featured_on_home')->default(false)->index();
            $table->text('admin_reply')->nullable();
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 160);
            $table->string('slug', 160)->unique();
            $table->longText('content_html');
            $table->string('meta_title', 255)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 180)->unique();
            $table->timestamp('subscribed_at')->useCurrent();
        });

        Schema::create('redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('from_path', 255)->unique();
            $table->string('to_path', 255);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->unsignedBigInteger('hits')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('lookbook_looks');
        Schema::dropIfExists('banners');
    }
};
