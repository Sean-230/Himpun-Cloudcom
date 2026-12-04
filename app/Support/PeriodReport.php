<?php

namespace App\Support;

use App\Enums\ProkerStatus;
use App\Models\BudgetEntry;
use App\Models\Proker;
use App\Models\Task;
use App\Models\Term;

/** The figures of one period, for the Berkas page and the AI summary. */
class PeriodReport
{
    public static function for(Term $term): array
    {
        $prokers = Proker::where('term_id', $term->id)
            ->with(['assignments.membership.user', 'jobdescs', 'budgetEntries'])
            ->orderBy('starts_on')->orderBy('id')->get();
        $tasks = Task::whereIn('proker_id', $prokers->modelKeys())->pluck('status');

        return [
            'prokers' => $prokers->map(fn (Proker $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'status' => $p->status,
                'date' => $p->starts_on,
                'ketupel' => ProkerAccess::ketupelName($p),
                'committee' => $p->assignments->count(),
                'jobdescs' => $p->jobdescs->count(),
                'done' => $p->jobdescs->where('done', true)->count(),
                'budget' => BudgetEntry::totals($p->budgetEntries),
            ]),
            'finished' => $prokers->where('status', ProkerStatus::Selesai)->count(),
            'members' => $term->memberships()->count(),
            'tasks' => $tasks->count(),
            'tasksDone' => $tasks->filter(fn ($s) => $s === 'done')->count(),
            'budget' => BudgetEntry::totals($prokers->flatMap->budgetEntries),
        ];
    }
}
