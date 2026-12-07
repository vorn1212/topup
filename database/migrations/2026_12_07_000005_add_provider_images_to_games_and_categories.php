<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->string('provider_image_url', 2048)->nullable()->after('provider_category_id');
        });

        Schema::table('provider_categories', function (Blueprint $table) {
            $table->string('image_url', 2048)->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('provider_categories', function (Blueprint $table) {
            $table->dropColumn('image_url');
        });

        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('provider_image_url');
        });
    }
};
