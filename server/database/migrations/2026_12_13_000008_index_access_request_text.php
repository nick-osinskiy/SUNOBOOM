<?php

use App\Support\AccessRequestFilters;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (! AccessRequestFilters::supportsFts5()) {
            return;
        }
        DB::statement("CREATE VIRTUAL TABLE access_requests_fts USING fts5(
            public_number, email, name, message, decision_reason, admin_note,
            content='access_requests', content_rowid='id', tokenize='trigram'
        )");
        $columns = 'public_number, email, name, message, decision_reason, admin_note';
        $new = 'new.public_number, new.email, new.name, new.message, new.decision_reason, new.admin_note';
        $old = 'old.public_number, old.email, old.name, old.message, old.decision_reason, old.admin_note';
        $insert = "INSERT INTO access_requests_fts(rowid, $columns) VALUES (new.id, $new);";
        $delete = "INSERT INTO access_requests_fts(access_requests_fts, rowid, $columns) VALUES ('delete', old.id, $old);";
        DB::unprepared("CREATE TRIGGER access_requests_fts_insert AFTER INSERT ON access_requests BEGIN $insert END");
        DB::unprepared("CREATE TRIGGER access_requests_fts_delete AFTER DELETE ON access_requests BEGIN $delete END");
        DB::unprepared("CREATE TRIGGER access_requests_fts_update AFTER UPDATE OF $columns ON access_requests BEGIN $delete $insert END");
        DB::statement("INSERT INTO access_requests_fts(access_requests_fts) VALUES ('rebuild')");
        // Newer SQLite drops old index entries immediately; older builds still stop finding deleted text.
        if (version_compare(DB::selectOne('SELECT sqlite_version() AS version')->version, '3.42.0', '>=')) {
            DB::statement("INSERT INTO access_requests_fts(access_requests_fts, rank) VALUES ('secure-delete', 1)");
        }
    }

    public function down(): void
    {
        if (! AccessRequestFilters::supportsFts5()) {
            return;
        }
        foreach (['insert', 'delete', 'update'] as $event) {
            DB::unprepared("DROP TRIGGER IF EXISTS access_requests_fts_$event");
        }
        DB::statement('DROP TABLE IF EXISTS access_requests_fts');
    }
};
