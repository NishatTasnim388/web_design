<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the admin changed on a task, so the team member gets a notification.
 *   has_news   true until the member opens the task
 *   news_text  what the admin added or changed (shown on the task page)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->boolean('has_news')->default(false);
            $table->text('news_text')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['has_news', 'news_text']);
        });
    }
};
