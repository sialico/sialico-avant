<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('regulation_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained();
            $table->foreignId('source_id')->constrained('regulatory_sources');
            $table->string('title');
            $table->text('summary')->nullable();
            $table->text('content')->nullable();   // texto completo
            $table->string('agency_name')->nullable();
            $table->string('regulation_type')->nullable();
            $table->json('product_keywords')->nullable();
            $table->date('effective_date')->nullable();
            $table->string('link_to_source');
            $table->enum('impact_level',['informativo','importante','critico'])->default('informativo');
            $table->string('language');
            $table->unsignedTinyInteger('classification_confidence')->nullable(); // 0–100%
            $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('regulation_updates');
    }
};
