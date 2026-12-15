<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A customer's rating (1 to 5 stars) and comment after the website was delivered. One review per order. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete(); // unique: one review per order
            $table->foreignId('user_id')->constrained('users');
            $table->unsignedTinyInteger('rating');            // 1 to 5
            $table->text('comment')->nullable();
            $table->boolean('is_public')->default(false);     // the customer allows it on the website
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
