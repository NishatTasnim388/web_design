<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The group a live website belongs to on the home and Portfolio pages,
 * e.g. "Online shops", "Food ordering", "Events and services". Empty (NULL) for services without a demo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('demo_category', 100)->nullable()->after('demo_image');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('demo_category');
        });
    }
};
