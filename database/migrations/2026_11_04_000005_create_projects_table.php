<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders'); // one project per order
            $table->string('title', 150);
            $table->date('start_date');
            $table->timestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
