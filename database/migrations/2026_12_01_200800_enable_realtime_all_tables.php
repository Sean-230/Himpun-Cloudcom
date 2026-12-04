<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turns Supabase Realtime on for every Himpun table. Does nothing outside Supabase.
 *
 * Left out on purpose: sessions and cache change on every page view, so watching them would reload pages
 * forever; password_reset_tokens, jobs, job_batches, failed_jobs and migrations are framework internals.
 */
return new class extends Migration
{
    /** Same list as realtime/server.js. */
    private const TABLES = [
        'approvals', 'budget_entries', 'division_requests', 'divisions', 'documents', 'interns', 'jobdescs',
        'memberships', 'oprec_applicants', 'oprec_vacancies', 'organisations', 'proker_assignments',
        'proker_division_jobdescs', 'proker_divisions', 'proker_meetings', 'prokers', 'task_assignees', 'tasks',
        'terms', 'timeline_items', 'users',
    ];

    public function up(): void
    {
        if (! $this->isSupabase()) {
            return;
        }

        $schema = DB::selectOne('select current_schema() as name')->name;
        DB::statement("grant usage on schema \"{$schema}\" to service_role");

        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            // users: the id only, so password hashes and personal data never go through Realtime.
            $columns = $table === 'users' ? ' (id)' : '';
            DB::statement("grant select{$columns} on \"{$schema}\".\"{$table}\" to service_role");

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
        // The tables of the earlier enable_realtime migration stay on.
        $earlier = ['tasks', 'timeline_items', 'budget_entries', 'division_requests', 'oprec_vacancies', 'oprec_applicants', 'proker_meetings'];

        foreach (array_diff(self::TABLES, $earlier) as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if ($this->isPublished($schema, $table)) {
                DB::statement("alter publication supabase_realtime drop table \"{$schema}\".\"{$table}\"");
            }

            DB::statement("revoke select on \"{$schema}\".\"{$table}\" from service_role");
        }

        // Turn the earlier ones back on in case this migration was the one that published them.
        foreach ($earlier as $table) {
            if (Schema::hasTable($table) && ! $this->isPublished($schema, $table)) {
                DB::statement("alter publication supabase_realtime add table \"{$schema}\".\"{$table}\"");
            }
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
