<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_layouts', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. "Classic", "Modern", "Minimal"
            $table->string('preview_image')->nullable(); // optional preview thumbnail
            $table->string('template'); // Blade template name: 'classic', 'modern' ...
            $table->json('style')->nullable(); // background, colors, font, etc.
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_layouts');
    }
};
