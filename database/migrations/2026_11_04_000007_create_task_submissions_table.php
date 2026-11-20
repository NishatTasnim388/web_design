<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('submitted_by')->constrained('users');
            $table->text('note');
            $table->string('work_link');
            $table->timestamp('submitted_at')->useCurrent();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('task_submissions');
    }
};
