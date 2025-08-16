<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        DB::statement("CREATE VIRTUAL TABLE IF NOT EXISTS regulation_updates_fts USING fts5(title, summary, url, authority, content='regulation_updates', content_rowid='id')");
        DB::statement("INSERT INTO regulation_updates_fts(rowid,title,summary,url,authority) SELECT id, COALESCE(title,''), COALESCE(summary,''), COALESCE(url,''), COALESCE(authority,'') FROM regulation_updates");
        DB::statement("CREATE TRIGGER IF NOT EXISTS regulation_updates_ai AFTER INSERT ON regulation_updates BEGIN INSERT INTO regulation_updates_fts(rowid,title,summary,url,authority) VALUES (new.id, COALESCE(new.title,''), COALESCE(new.summary,''), COALESCE(new.url,''), COALESCE(new.authority,'')); END");
        DB::statement("CREATE TRIGGER IF NOT EXISTS regulation_updates_ad AFTER DELETE ON regulation_updates BEGIN INSERT INTO regulation_updates_fts(regulation_updates_fts,rowid) VALUES('delete', old.id); END");
        DB::statement("CREATE TRIGGER IF NOT EXISTS regulation_updates_au AFTER UPDATE ON regulation_updates BEGIN INSERT INTO regulation_updates_fts(regulation_updates_fts,rowid) VALUES('delete', old.id); INSERT INTO regulation_updates_fts(rowid,title,summary,url,authority) VALUES (new.id, COALESCE(new.title,''), COALESCE(new.summary,''), COALESCE(new.url,''), COALESCE(new.authority,'')); END");
    }

    public function down(): void {
        DB::statement("DROP TRIGGER IF EXISTS regulation_updates_ai");
        DB::statement("DROP TRIGGER IF EXISTS regulation_updates_ad");
        DB::statement("DROP TRIGGER IF EXISTS regulation_updates_au");
        DB::statement("DROP TABLE IF EXISTS regulation_updates_fts");
    }
};
