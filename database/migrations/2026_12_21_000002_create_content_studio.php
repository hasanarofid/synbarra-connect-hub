<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->string('topic')->nullable();
            $table->string('product')->nullable();
            $table->string('objective')->nullable();
            $table->string('pillar')->nullable();
            $table->string('language', 30)->default('id');
            $table->text('tone')->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('hook')->nullable();
            $table->longText('caption')->nullable();
            $table->json('hashtags')->nullable();
            $table->text('cta')->nullable();
            $table->text('image_prompt')->nullable();
            $table->text('video_script')->nullable();
            $table->timestamps();
            $table->index(['brand_id', 'status', 'created_at']);
        });

        Schema::create('content_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->string('platform', 30);
            $table->longText('caption')->nullable();
            $table->json('hashtags')->nullable();
            $table->text('cta')->nullable();
            $table->timestamps();
            $table->unique(['content_id', 'platform']);
        });

        Schema::create('media_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('name', 150);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->json('tags')->nullable();
            $table->timestamps();
            $table->index(['brand_id', 'created_at']);
        });

        Schema::create('content_media', function (Blueprint $table) {
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->primary(['content_id', 'media_asset_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_media');
        Schema::dropIfExists('media_assets');
        Schema::dropIfExists('content_publications');
        Schema::dropIfExists('contents');
    }
};