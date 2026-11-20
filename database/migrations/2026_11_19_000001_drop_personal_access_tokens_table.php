<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The website now uses Laravel's session login (Blade), not API tokens (Sanctum),
 * so the old token table is no longer needed.
 * dropIfExists: on a new, empty database the table was never made, so nothing happens.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('personal_access_tokens');
    }

    public function down(): void
    {
        // Nothing to undo: the token table is not used any more.
    }
};
