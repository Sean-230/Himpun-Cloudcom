<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lets Supabase Realtime report changes to realtime/server.js. Does nothing outside Supabase
 * (SQLite, or a PostgreSQL without the supabase_realtime publication and service_role).
 */
return new class extends Migration
{
    /** Same list as realtime/server.js. Never add users: it holds password hashes. */
    private const TABLES = ['tasks', 'timeline_items', 'budget_entries', 'division_requests', 'oprec_vacancies', 'oprec_applicants', 'proker_meetings'];

    public function up(): void
    {
        if (! $this->isSupabase()) {
            return;
        }

        $schema = DB::selectOne('select current_schema() as name')->name;
        DB::statement("grant usage on schema \"{$schema}\" to service_role");

        foreach (self::TABLES as $table) {
            // shortcut: on a brand-new database division_requests (migration 300000) does not exist yet and is skipped;
            // add a later migration for it if a second Supabase project is ever set up from scratch.
            if (! Schema::hasTable($table)) {
                continue;
            }

            // service_role is the server-side secret key; browsers get nothing new.
            DB::statement("grant select on \"{$schema}\".\"{$table}\" to service_role");

            if (! $this->isPublished($schema, $table)) {
                DB::statement("alter publication supabase_realtime add table \"{$schema}\".\"{$table}\"");
            }
        }
    }

    public function down(): void
    {
        if (! $this->isSupabase()) {
            return;
        }

        $schema = DB::selectOne('select current_schema() as name')->name;

        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if ($this->isPublished($schema, $table)) {
                DB::statement("alter publication supabase_realtime drop table \"{$schema}\".\"{$table}\"");
            }

            DB::statement("revoke select on \"{$schema}\".\"{$table}\" from service_role");
        }
    }

    private function isSupabase(): bool
    {
        return DB::getDriverName() === 'pgsql'
            && DB::selectOne("select 1 as found from pg_publication where pubname = 'supabase_realtime'") !== null
            && DB::selectOne("select 1 as found from pg_roles where rolname = 'service_role'") !== null;
    }

    private function isPublished(string $schema, string $table): bool
    {
        return DB::selectOne(
            "select 1 as found from pg_publication_tables where pubname = 'supabase_realtime' and schemaname = ? and tablename = ?",
            [$schema, $table],
        ) !== null;
    }
};
