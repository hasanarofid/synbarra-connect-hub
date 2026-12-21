<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('provider', 30);
            $table->string('client_id', 500)->nullable();
            $table->text('client_secret')->nullable();
            $table->text('api_key')->nullable();
            $table->string('model', 150)->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_credentials');
    }
};