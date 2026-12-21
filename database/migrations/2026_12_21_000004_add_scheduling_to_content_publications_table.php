<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_publications', function (Blueprint $table) {
            $table->foreignId('social_account_id')->nullable()->after('platform')->constrained('social_accounts')->nullOnDelete();
            $table->dateTime('scheduled_at')->nullable()->after('cta')->index();
            $table->string('publish_status', 30)->default('draft')->after('scheduled_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('content_publications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('social_account_id');
            $table->dropIndex(['scheduled_at']);
            $table->dropIndex(['publish_status']);
            $table->dropColumn(['scheduled_at', 'publish_status']);
        });
    }
};
