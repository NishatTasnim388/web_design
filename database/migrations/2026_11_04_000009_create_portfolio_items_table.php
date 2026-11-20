<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders');
            $table->string('title', 150);
            $table->text('description');
            $table->string('image');
            $table->string('live_link')->nullable();
            $table->timestamp('published_at')->useCurrent();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_items');
    }
};
