<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();

            // creator (corporate/moderator)
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // linked client (optional)
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();

            // currency optional
            $table->foreignId('currency_id')->nullable()->constrained('currencies')->nullOnDelete();

            $table->string('quote_number')->unique();
            $table->string('client_name');
            $table->string('client_email')->nullable();
            $table->string('client_address')->nullable();

            $table->json('items'); // [{name, qty, price}, ...]
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);

            $table->json('custom_fields')->nullable();
            $table->json('style')->nullable(); // quote-specific style overrides
            $table->unsignedBigInteger('converted_invoice_id')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotes');
    }
};
