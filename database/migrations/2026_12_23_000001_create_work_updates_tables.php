<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Work updates: the admin shows a finished task to the customer (e.g. the UI/UX design),
 * the customer answers "Looks good" or "Changes needed", and everyone can reply below it.
 *
 *   work_updates           one shared piece of work (task, message, link, the customer's answer)
 *   work_update_files      which files of the task were shared with the customer
 *   work_update_comments   the replies below a work update
 *
 * Also: a team member can hand in files and a note that only the admin sees.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shared_by')->constrained('users'); // the admin who showed it
            $table->text('message');                            // what the admin tells the customer
            $table->string('link')->nullable();                  // where to see it (design file, test site)
            $table->string('status')->default('Waiting');        // Waiting, Looks good, Changes needed
            $table->text('answer')->nullable();                  // the customer's words with the answer
            $table->timestamp('answered_at')->nullable();
            $table->timestamp('forwarded_at')->nullable();       // when the admin sent the changes to the team member
            $table->timestamps();
        });

        Schema::create('work_update_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_update_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::table('task_submissions', function (Blueprint $table) {
            $table->text('private_note')->nullable()->after('note'); // only the admin reads it
            $table->string('work_link')->nullable()->change();       // files alone are enough now
        });

        Schema::table('order_attachments', function (Blueprint $table) {
            // A file handed in with a submission (null = a brief file the admin gave with the task)
            $table->foreignId('task_submission_id')->nullable()->after('task_id')->constrained()->cascadeOnDelete();
            // A picture added to a reply below a work update
            $table->foreignId('work_update_comment_id')->nullable()->after('task_submission_id')->constrained()->cascadeOnDelete();
            // true = only the admin (and the team member) may open it, never the customer
            $table->boolean('admin_only')->default(false)->after('work_update_comment_id');
        });

        Schema::create('work_update_files', function (Blueprint $table) {
            $table->foreignId('work_update_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_attachment_id')->constrained()->cascadeOnDelete();
            $table->primary(['work_update_id', 'order_attachment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_update_files');

        Schema::table('order_attachments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('work_update_comment_id');
            $table->dropConstrainedForeignId('task_submission_id');
            $table->dropColumn('admin_only');
        });

        Schema::table('task_submissions', function (Blueprint $table) {
            $table->dropColumn('private_note');
        });

        Schema::dropIfExists('work_update_comments');
        Schema::dropIfExists('work_updates');
    }
};
