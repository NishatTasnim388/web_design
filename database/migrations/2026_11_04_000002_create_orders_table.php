<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users');
            $table->foreignId('service_id')->constrained('services');
            $table->text('requirements');
            $table->text('reference_links')->nullable();
            $table->string('budget_idea', 100)->nullable();
            $table->decimal('price', 10, 2)->nullable();   // set when the admin approves
            $table->date('deadline')->nullable();          // set when the admin approves
            $table->enum('status', [
                'Pending', 'Offered', 'Accepted', 'Advance Paid', 'Preview Sent',
                'Preview Approved', 'Fully Paid', 'Completed', 'Rejected', 'Cancelled',
            ])->default('Pending');
            $table->text('rejection_reason')->nullable();
            $table->string('preview_link')->nullable();
            $table->string('delivery_link')->nullable();
            $table->boolean('portfolio_permission')->default(false);
            $table->timestamps();
        });

        // Extra database rule: a price, when set, must be more than 0.
        // This "ALTER TABLE ... ADD CONSTRAINT" is MySQL syntax. The tests use SQLite, which cannot add
        // a rule to an existing table, so there it is skipped (the price rule is still checked by
        // ApproveOrderRequest: 'min:1').
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_price_positive CHECK (price IS NULL OR price > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
