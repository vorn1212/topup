<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique(); // always upper case
            $table->string('type', 10);
            $table->decimal('value', 18, 4);
            $table->decimal('min_price', 18, 4)->nullable();
            $table->foreignId('game_id')->nullable()->constrained()->cascadeOnDelete(); // null = every game
            $table->unsignedInteger('max_uses')->nullable();          // null = no limit
            $table->unsignedInteger('max_uses_per_user')->nullable(); // null = no limit; a limit needs an account
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // orders.selling_price stays "what the customer paid". The code is copied, so it survives a deleted promo.
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('discount_amount', 18, 4)->default(0)->after('profit');
            $table->foreignId('promo_code_id')->nullable()->after('discount_amount')->constrained()->nullOnDelete();
            $table->string('promo_code', 32)->nullable()->after('promo_code_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_code_id');
            $table->dropColumn(['promo_code', 'discount_amount']);
        });

        Schema::dropIfExists('promo_codes');
    }
};
