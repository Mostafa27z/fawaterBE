<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('email')->nullable();
    $table->string('phone')->nullable();
    $table->string('address')->nullable();

    $table->foreignId('corporate_id')
          ->constrained('users')
          ->cascadeOnDelete();

    $table->unsignedBigInteger('added_by')->nullable();
    $table->foreign('added_by')
          ->references('id')
          ->on('users')
          ->nullOnDelete();

    $table->decimal('balance', 10, 2)->default(0);
    $table->boolean('active')->default(true);
    $table->timestamps();
});

    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
