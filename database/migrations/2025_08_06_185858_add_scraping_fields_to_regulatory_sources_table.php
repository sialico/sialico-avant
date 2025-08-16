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
        Schema::table('regulatory_sources', function (Blueprint $table) {
    $table->enum('source_type', ['web','rss','api'])->default('web')->change();
    $table->string('item_selector')->nullable();       // CSS selector para cada noticia
    $table->string('title_selector')->nullable();      // dentro de item
    $table->string('link_selector')->nullable();       // dentro de item
    $table->string('date_selector')->nullable();       // opcional
    $table->string('summary_selector')->nullable();    // opcional
    $table->string('rss_feed_url')->nullable();        // si es RSS
    $table->string('api_endpoint')->nullable();        // si es API
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('regulatory_sources', function (Blueprint $table) {
            //
        });
    }
};
