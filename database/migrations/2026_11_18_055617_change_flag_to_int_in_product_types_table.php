<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. First, safely update any non-numeric or null flag values to 0 to prevent data truncation
        DB::table('product_types')->update(['flag' => 0]);

        // 2. Now alter the column type to integer
        Schema::table('product_types', function (Blueprint $table) {
            $table->integer('flag')->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_types', function (Blueprint $table) {
            $table->string('flag', 255)->nullable()->change();
        });
    }
};