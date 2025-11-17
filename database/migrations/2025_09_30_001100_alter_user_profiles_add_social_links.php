<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_profiles') && !Schema::hasColumn('user_profiles', 'social_links')) {
            Schema::table('user_profiles', function (Blueprint $table) {
                $table->json('social_links')->nullable()->after('avatar');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('user_profiles') && Schema::hasColumn('user_profiles', 'social_links')) {
            Schema::table('user_profiles', function (Blueprint $table) {
                $table->dropColumn('social_links');
            });
        }
    }
};


