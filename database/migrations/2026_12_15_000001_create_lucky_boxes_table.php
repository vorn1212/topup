<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lucky boxes: the customer pays one fixed price and gets one of the game's packages, picked at random
 * after payment. Each prize has a weight; its chance is its weight divided by the total of the prizes on sale.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lucky_boxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('description', 500)->nullable();
            $table->decimal('price', 18, 4);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('lucky_box_prizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lucky_box_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('weight');
            $table->timestamps();
            $table->unique(['lucky_box_id', 'product_id']);
        });

        // The order keeps the box name, so it survives a deleted box. product_* is the prize that was won.
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('lucky_box_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->string('lucky_box_name', 120)->nullable()->after('lucky_box_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lucky_box_id');
            $table->dropColumn('lucky_box_name');
        });

        Schema::dropIfExists('lucky_box_prizes');
        Schema::dropIfExists('lucky_boxes');
    }
};
