<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            if (!Schema::hasColumn('materials', 'quantity')) {
                $table->integer('quantity')->default(1)->after('description');
            }
            if (!Schema::hasColumn('materials', 'image')) {
                $table->string('image')->nullable()->after('price_per_day');
            }
        });
    }

    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->dropColumn(['quantity', 'image']);
        });
    }
};