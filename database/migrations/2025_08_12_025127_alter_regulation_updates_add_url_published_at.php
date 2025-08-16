<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Agrega columnas si no existen (compatible con SQLite)
        if (!Schema::hasColumn('regulation_updates', 'url')) {
            Schema::table('regulation_updates', function (Blueprint $table) {
                $table->string('url', 2048)->nullable();
            });
        }

        if (!Schema::hasColumn('regulation_updates', 'published_at')) {
            Schema::table('regulation_updates', function (Blueprint $table) {
                // En SQLite 'timestamp' se maneja como TEXT/NUMERIC internamente, es correcto
                $table->timestamp('published_at')->nullable();
            });
        }

        // (Opcional) índices simples si las columnas existen y la tabla está vacía
        try {
            DB::statement('CREATE INDEX IF NOT EXISTS regulation_updates_published_at_index ON regulation_updates(published_at);');
        } catch (\Throwable $e) {
            // ignorar en SQLite antiguos
        }
    }

    public function down(): void
    {
        // El down es opcional; en SQLite a veces no soporta dropColumn.
        if (Schema::hasColumn('regulation_updates', 'published_at')) {
            Schema::table('regulation_updates', function (Blueprint $table) {
                $table->dropColumn('published_at');
            });
        }
        if (Schema::hasColumn('regulation_updates', 'url')) {
            Schema::table('regulation_updates', function (Blueprint $table) {
                $table->dropColumn('url');
            });
        }
    }
};
