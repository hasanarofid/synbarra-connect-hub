<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('timezone')->default('Asia/Jakarta');
            $table->timestamps();
        });

        $organizationId = DB::table('organizations')->insertGetId([
            'name' => 'Synbarra Technologies', 'slug' => 'synbarra',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->constrained()->restrictOnDelete();
        });

        // Existing installation is a single internal workspace. New users require explicit assignment.
        DB::table('users')->whereNull('organization_id')->update(['organization_id' => $organizationId]);

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('slug', 120);
            $table->text('description')->nullable();
            $table->string('website', 500)->nullable();
            $table->string('logo_path')->nullable();
            $table->json('colors')->nullable();
            $table->text('tone_of_voice')->nullable();
            $table->text('target_audience')->nullable();
            $table->json('content_pillars')->nullable();
            $table->json('default_hashtags')->nullable();
            $table->text('default_cta')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'slug']);
        });

        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->string('platform', 30);
            $table->string('account_name', 120);
            $table->string('handle', 150);
            $table->string('profile_url', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['brand_id', 'platform', 'handle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
        Schema::dropIfExists('brands');
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('organization_id'));
        Schema::dropIfExists('organizations');
    }
};