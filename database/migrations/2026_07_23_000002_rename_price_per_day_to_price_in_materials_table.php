<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('materials', function (Blueprint $table) {
        if (Schema::hasColumn('materials', 'price_per_day')) {
            $table->renameColumn('price_per_day', 'price');
        }
    });
}

public function down()
{
    Schema::table('materials', function (Blueprint $table) {
        if (Schema::hasColumn('materials', 'price')) {
            $table->renameColumn('price', 'price_per_day');
        }
    });
}
};
