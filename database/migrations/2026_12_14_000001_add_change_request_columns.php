<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Change requests: a customer can report a bug or ask for a design / content change on a project,
 * with screenshots, and the admin gives it to a team member (as a task).
 *
 *   revision_requests.type                  Bug, Design change, Content change, Other, or Preview feedback (the old kind)
 *   revision_requests.page_url              the page of the website the customer means (optional)
 *   tasks.revision_request_id               the request this task was made for
 *   order_attachments.revision_request_id   the screenshots of a request (empty for the files of the order itself)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('revision_requests', function (Blueprint $table) {
            $table->string('type', 30)->default('Preview feedback')->after('order_id');
            $table->string('page_url', 255)->nullable()->after('comments');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('revision_request_id')->nullable()->constrained('revision_requests')->nullOnDelete();
        });

        Schema::table('order_attachments', function (Blueprint $table) {
            $table->foreignId('revision_request_id')->nullable()->constrained('revision_requests')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_attachments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('revision_request_id');
        });
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('revision_request_id');
        });
        Schema::table('revision_requests', function (Blueprint $table) {
            $table->dropColumn(['type', 'page_url']);
        });
    }
};
