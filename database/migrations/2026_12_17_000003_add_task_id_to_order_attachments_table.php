<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Files the admin attaches to a task (a PDF brief, a design, a picture). They are for the admin and the team member
 * of the task only: order_attachments.task_id is set, and the customer never sees them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_attachments', function (Blueprint $table) {
            $table->foreignId('task_id')->nullable()->constrained('tasks')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_attachments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('task_id');
        });
    }
};
