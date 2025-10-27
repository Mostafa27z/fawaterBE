<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // creator (corporate/moderator)
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete(); // linked client
            $table->foreignId('currency_id')->nullable()->constrained('currencies')->nullOnDelete();
            $table->unsignedBigInteger('layout_id')->nullable();
    $table->foreign('layout_id')
          ->references('id')
          ->on('invoice_layouts')
          ->nullOnDelete();

            $table->string('invoice_number')->unique();
            $table->string('client_name');
            $table->string('client_email')->nullable();
            $table->string('client_address')->nullable();

            $table->json('items'); // [{name, qty, price}, ...]
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);

            $table->json('custom_fields')->nullable(); // dynamic fields
            $table->json('style')->nullable(); // overrides layout (colors, logo, etc.)

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
