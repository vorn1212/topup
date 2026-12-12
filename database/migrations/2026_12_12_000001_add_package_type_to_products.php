<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Packages are shown in two groups: "special" and "other". */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('package_type', 20)->default('other')->after('status');
        });

        // Sort the existing packages once by name: plain amounts ("86", "60 UC") stay "other", named packs
        // become "special". Same rule as App\Enums\PackageType::guess(), copied so this migration never changes.
        DB::table('products')->select(['id', 'name'])->chunkById(500, function ($products) {
            $special = $products
                ->reject(fn ($p) => preg_match('/^\d[\d\s.,]*[KM]?(\s+\p{L}+){0,2}$/u', trim($p->name)) === 1)
                ->pluck('id');

            DB::table('products')->whereIn('id', $special)->update(['package_type' => 'special']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('package_type');
        });
    }
};
