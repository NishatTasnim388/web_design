<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A service can show a live example website we built, e.g. the grocery shop "Green Basket".
 * Such services are featured on the home page ("Recent work") and on the Portfolio page.
 * All three are empty (NULL) for services without a demo.
 *
 *   demo_url    the live website
 *   demo_name   the shop's name, e.g. "Green Basket"
 *   demo_image  a screenshot in public/, e.g. images/work/green-basket.jpg
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('demo_url', 255)->nullable()->after('description');
            $table->string('demo_name', 100)->nullable()->after('demo_url');
            $table->string('demo_image', 255)->nullable()->after('demo_name');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['demo_url', 'demo_name', 'demo_image']);
        });
    }
};
