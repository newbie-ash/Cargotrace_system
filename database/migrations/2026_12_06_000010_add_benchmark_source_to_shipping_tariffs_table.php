<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipping_tariffs', function (Blueprint $table) {
            $table->string('benchmark_source', 150)->nullable()->after('service_name');
        });
    }

    public function down(): void
    {
        Schema::table('shipping_tariffs', function (Blueprint $table) {
            $table->dropColumn('benchmark_source');
        });
    }
};
