<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Files the customer adds to an order's requirements: PDF, Word (doc/docx) or pictures.
 * The file itself is saved in storage/app/private/order-attachments/{order id}/ (never public);
 * this table only remembers where it is, its real name and who uploaded it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->string('original_name', 255);  // the name on the customer's computer, e.g. "logo.png"
            $table->string('path', 255);           // where Laravel saved it (a random file name)
            $table->string('mime_type', 100);      // e.g. application/pdf, image/png
            $table->unsignedInteger('size');       // in bytes
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_attachments');
    }
};
