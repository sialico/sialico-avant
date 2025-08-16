<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('regulation_updates', function (Blueprint $table) {
            if (!Schema::hasColumn('regulation_updates', 'title_translated')) {
                $table->text('title_translated')->nullable();
            }
            if (!Schema::hasColumn('regulation_updates', 'summary_translated')) {
                $table->text('summary_translated')->nullable();
            }
            if (!Schema::hasColumn('regulation_updates', 'ui_lang')) {
                $table->string('ui_lang', 5)->nullable()->default('es');
            }
        });

        DB::statement("DROP VIEW IF EXISTS regulation_updates_v");
        DB::statement("
            CREATE VIEW regulation_updates_v AS
            SELECT
                id,
                regulatory_source_id,
                country_id,
                authority,
                title,
                summary,
                url,
                language,
                published_at,
                hash,
                status,
                topic_tags,
                created_at,
                updated_at,
                title_translated,
                summary_translated,
                ui_lang,
                json_extract(topic_tags,'$.type')   AS tag_type,
                json_extract(topic_tags,'$.country') AS tag_country,
                json_extract(topic_tags,'$.region')  AS tag_region
            FROM regulation_updates
        ");
    }

    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS regulation_updates_v");

        Schema::table('regulation_updates', function (Blueprint $table) {
            if (Schema::hasColumn('regulation_updates', 'title_translated')) {
                $table->dropColumn('title_translated');
            }
            if (Schema::hasColumn('regulation_updates', 'summary_translated')) {
                $table->dropColumn('summary_translated');
            }
            if (Schema::hasColumn('regulation_updates', 'ui_lang')) {
                $table->dropColumn('ui_lang');
            }
        });
    }
};
