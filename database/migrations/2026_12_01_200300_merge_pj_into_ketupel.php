<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** PJ and Ketupel are one role. A PJ becomes Ketupel only where the proker has none; otherwise the PJ row is removed. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('proker_assignments')->where('role', 'pj')->orderBy('id')->get() as $pj) {
            $ketupelId = DB::table('proker_assignments')
                ->where('proker_id', $pj->proker_id)
                ->where('role', 'ketupel')
                ->value('id');

            if ($ketupelId === null) {
                DB::table('proker_assignments')->where('id', $pj->id)->update(['role' => 'ketupel', 'reports_to_id' => null]);

                continue;
            }

            DB::table('proker_assignments')->where('reports_to_id', $pj->id)->update(['reports_to_id' => $ketupelId]);
            DB::table('proker_assignments')->where('id', $pj->id)->delete();
        }
    }

    public function down(): void
    {
        // Not reversible: which Ketupel rows used to be PJ is not kept.
    }
};
