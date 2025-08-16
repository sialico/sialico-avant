<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('regulation_updates', function (Blueprint $table) {
            $table->unique(['regulatory_source_id','hash'],'ru_source_hash_unique');
            $table->index('published_at','ru_published_at_index');
            $table->index('authority','ru_authority_index');
        });
    }

    public function down(): void
    {
        Schema::table('regulation_updates', function (Blueprint $table) {
            $table->dropUnique('ru_source_hash_unique');
            $table->dropIndex('ru_published_at_index');
            $table->dropIndex('ru_authority_index');
        });
    }
};
