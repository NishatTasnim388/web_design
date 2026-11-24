<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('assigned_to')->constrained('users');
            $table->string('title', 150);
            $table->text('description');
            $table->date('due_date');
            $table->enum('status', ['To Do', 'In Progress', 'Submitted', 'Correction Needed', 'Approved'])->default('To Do');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->text('correction_note')->nullable();
            $table->timestamps();
        });

        // Extra database rule: progress is 0 to 100 (%). MySQL syntax, so skipped in the SQLite tests.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE tasks ADD CONSTRAINT tasks_progress_range CHECK (progress BETWEEN 0 AND 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
