<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Reconstrucción segura (tabla está vacía según tu COUNT(*))
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('regulation_updates');
        Schema::enableForeignKeyConstraints();

        Schema::create('regulation_updates', function (Blueprint $table) {
            $table->id();

            // FK al source
            $table->foreignId('regulatory_source_id')
                  ->constrained('regulatory_sources')
                  ->cascadeOnDelete();

            // País (opcional)
            $table->foreignId('country_id')
                  ->nullable()
                  ->constrained('countries');

            $table->string('authority')->nullable();

            // Contenido
            $table->string('title');                 // requerido
            $table->text('summary')->nullable();
            $table->string('url', 2048);             // requerido
            $table->string('language', 10)->nullable();
            $table->dateTime('published_at')->nullable();

            // Control de duplicados y estado
            $table->string('hash', 191);             // requerido (para deduplicar)
            $table->string('status')->default('new'); // 'new' | 'processed'

            // Tags/temas (texto o JSON serializado)
            $table->text('topic_tags')->nullable();

            $table->timestamps();

            // Índices útiles
            $table->unique('hash');
            $table->index(['regulatory_source_id', 'published_at']);
        });

        // (Opcional) CHECK en SQLite para status
        try {
            DB::statement("CREATE TABLE IF NOT EXISTS _dummy (status TEXT CHECK (status IN ('new','processed'))); DROP TABLE _dummy;");
        } catch (\Throwable $e) {
            // ignorar si no aplica
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('regulation_updates');
    }
};
