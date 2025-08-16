<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('regulatory_sources', function (Blueprint $table) {
            if (!Schema::hasColumn('regulatory_sources','country_id')) {
                $table->foreignId('country_id')->nullable()->constrained('countries');
            }
            if (!Schema::hasColumn('regulatory_sources','region')) $table->string('region')->nullable();
            if (!Schema::hasColumn('regulatory_sources','authority')) $table->string('authority')->nullable();
            if (!Schema::hasColumn('regulatory_sources','program')) $table->string('program')->nullable();
            if (!Schema::hasColumn('regulatory_sources','source_type')) $table->string('source_type')->nullable();
            if (!Schema::hasColumn('regulatory_sources','title')) $table->string('title')->nullable();
            if (!Schema::hasColumn('regulatory_sources','summary')) $table->text('summary')->nullable();
            if (!Schema::hasColumn('regulatory_sources','url')) $table->string('url', 2048)->nullable();
            if (!Schema::hasColumn('regulatory_sources','language')) $table->string('language', 10)->nullable();
            if (!Schema::hasColumn('regulatory_sources','scope_level')) $table->string('scope_level')->nullable();
            if (!Schema::hasColumn('regulatory_sources','state_code')) $table->string('state_code', 10)->nullable();
            if (!Schema::hasColumn('regulatory_sources','last_checked_at')) $table->date('last_checked_at')->nullable();
            if (!Schema::hasColumn('regulatory_sources','tags')) $table->json('tags')->nullable();
            if (!Schema::hasColumn('regulatory_sources','is_active')) $table->boolean('is_active')->default(true);
            if (!Schema::hasColumn('regulatory_sources','api_endpoint')) $table->string('api_endpoint')->nullable();

            // índice recomendado
            $table->index(['country_id','state_code','authority']);
        });
    }

    public function down(): void
    {
        // No eliminamos columnas para no perder datos.
    }
};
