<?php

namespace App\Http\Controllers;

use App\Models\BudgetEntry;
use App\Models\Proker;
use App\Support\Access;
use App\Support\ProkerAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Proker budgets. The proker's Koordinators write, HOD approves or rejects, PJ and HOD Proker read. */
class BudgetController extends Controller
{
    public function index()
    {
        $me = Access::me();
        abort_unless($me['role'] === 'hod' || ProkerAccess::budgetProkers($me)->exists(), 403);

        $prokers = ProkerAccess::budgetProkers($me)->with('budgetEntries')->orderBy('starts_on')->orderBy('id')->get();

        return view('budget.index', [
            'rows' => $prokers->map(fn (Proker $p) => ['proker' => $p, 'cap' => $p->budgetStatus()] + BudgetEntry::totals($p->budgetEntries)),
            'totals' => BudgetEntry::totals($prokers->flatMap->budgetEntries),
        ]);
    }

    public function show(Proker $proker)
    {
        $me = Access::me();
        abort_unless(ProkerAccess::canSeeBudget($me, $proker), 403);

        $entries = $proker->budgetEntries()->with(['prokerDivision', 'recorder'])->orderByDesc('entry_date')->orderByDesc('id')->get();
        $totals = BudgetEntry::totals($entries);

        return view('budget.show', [
            'proker' => $proker->load('divisions'),
            'entries' => $entries,
            'totals' => $totals,
            'cap' => $proker->budgetStatus($totals),
            'byDivision' => $entries->groupBy(fn ($e) => $e->prokerDivision?->name ?? 'Umum')
                ->map(fn ($group) => BudgetEntry::totals($group))
                ->sortKeys(),
            'canRecord' => ProkerAccess::canRecordBudget($me, $proker),
            'canDecide' => $me['role'] === 'hod',
        ]);
    }

    /** HOD sets or clears the spending cap. It only warns; entries and approvals are never blocked. */
    public function limit(Request $request, Proker $proker)
    {
        abort_unless(Access::is('hod'), 403);

        $data = $request->validate(['budget_limit' => ['nullable', 'integer', 'min:0', 'max:100000000000']]);
        $proker->update(['budget_limit' => $data['budget_limit'] ?? null]);

        return redirect()->route('budget.show', $proker)->with('success', 'Budget proker disimpan.');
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

        // Any change goes back to HOD.
        $entry->update($this->validated($request, $proker) + ['status' => 'pending', 'decided_by' => null]);

        return redirect()->route('budget.show', $proker)->with('success', 'Entri anggaran diperbarui.');
    }

    public function destroy(Proker $proker, BudgetEntry $entry)
    {
        $this->authorizeWrite($proker, $entry);

        $entry->delete();

        return redirect()->route('budget.show', $proker)->with('success', 'Entri anggaran dihapus.');
    }

    public function decide(Request $request, Proker $proker, BudgetEntry $entry)
    {
        abort_unless(Access::is('hod'), 403);
        abort_if((int) $entry->proker_id !== $proker->id, 404);

        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);
        $entry->update($data + ['decided_by' => Auth::id()]);

        return redirect()->route('budget.show', $proker)->with('success', $data['status'] === 'approved' ? 'Entri anggaran di-ACC.' : 'Entri anggaran ditolak.');
    }

    private function authorizeWrite(Proker $proker, ?BudgetEntry $entry = null): void
    {
        abort_unless(ProkerAccess::canRecordBudget(Access::me(), $proker), 403);
        abort_if($entry && (int) $entry->proker_id !== $proker->id, 404);
        // An approved entry is locked until HOD rejects it.
        abort_if($entry?->status === 'approved', 403);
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
