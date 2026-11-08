<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revision_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->text('comments');
            $table->enum('status', ['Open', 'Resolved'])->default('Open');
            $table->timestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('revision_requests');
    }
};
