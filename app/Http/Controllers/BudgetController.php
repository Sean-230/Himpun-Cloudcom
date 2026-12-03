<?php

namespace App\Http\Controllers;

use App\Models\BudgetEntry;
use App\Models\Proker;
use App\Support\Access;
use App\Support\ProkerAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Proker budgets. HOD and the proker's Ketupel write; its Koordinators may only read. */
class BudgetController extends Controller
{
    public function index()
    {
        $me = Access::me();
        abort_unless($me['role'] === 'hod' || ProkerAccess::budgetProkers($me)->exists(), 403);

        $prokers = ProkerAccess::budgetProkers($me)->with('budgetEntries')->orderBy('starts_on')->orderBy('id')->get();

        return view('budget.index', [
            'rows' => $prokers->map(fn (Proker $p) => ['proker' => $p] + BudgetEntry::totals($p->budgetEntries)),
            'totals' => BudgetEntry::totals($prokers->flatMap->budgetEntries),
        ]);
    }

    public function show(Proker $proker)
    {
        $me = Access::me();
        abort_unless(ProkerAccess::canSeeBudget($me, $proker), 403);

        $entries = $proker->budgetEntries()->with(['prokerDivision', 'recorder'])->orderByDesc('entry_date')->orderByDesc('id')->get();

        return view('budget.show', [
            'proker' => $proker->load('divisions'),
            'entries' => $entries,
            'totals' => BudgetEntry::totals($entries),
            'byDivision' => $entries->groupBy(fn ($e) => $e->prokerDivision?->name ?? 'Umum')
                ->map(fn ($group) => BudgetEntry::totals($group))
                ->sortKeys(),
            'canEdit' => ProkerAccess::canEdit($me, $proker),
        ]);
    }

    public function store(Request $request, Proker $proker)
    {
        $this->authorizeWrite($proker);

        $proker->budgetEntries()->create($this->validated($request, $proker) + ['recorded_by' => Auth::id()]);

        return redirect()->route('budget.show', $proker)->with('success', 'Entri anggaran dicatat.');
    }

    public function update(Request $request, Proker $proker, BudgetEntry $entry)
    {
        $this->authorizeWrite($proker, $entry);

        $entry->update($this->validated($request, $proker));

        return redirect()->route('budget.show', $proker)->with('success', 'Entri anggaran diperbarui.');
    }

    public function destroy(Proker $proker, BudgetEntry $entry)
    {
        $this->authorizeWrite($proker, $entry);

        $entry->delete();

        return redirect()->route('budget.show', $proker)->with('success', 'Entri anggaran dihapus.');
    }

    private function authorizeWrite(Proker $proker, ?BudgetEntry $entry = null): void
    {
        abort_unless(ProkerAccess::canEdit(Access::me(), $proker), 403);
        abort_if($entry && (int) $entry->proker_id !== $proker->id, 404);
    }

    private function validated(Request $request, Proker $proker): array
    {
        return $request->validate([
            'kind' => ['required', Rule::in(array_keys(BudgetEntry::KINDS))],
            'type' => ['required', Rule::in(array_keys(BudgetEntry::TYPES))],
            'proker_division_id' => ['nullable', 'integer', Rule::exists('proker_divisions', 'id')->where('proker_id', $proker->id)],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:200'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000000'],
            'entry_date' => ['nullable', 'date'],
        ]);
    }
}
