<?php

namespace App\Http\Controllers;

use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Support\Access;
use App\Support\ProkerAccess;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProkerAssignmentController extends Controller
{
    /**
     * Store assignments for a specific division.
     */
    public function store(Request $request, Proker $proker): JsonResponse
    {
        $me = Access::me();
        if (! ProkerAccess::canEdit($me, $proker)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'division_id' => ['required', Rule::exists('proker_divisions', 'id')->where('proker_id', $proker->id)],
            'assignments' => ['present', 'array'],
            'assignments.*.membership_id' => ['required', Rule::exists('memberships', 'id')
                ->where('organisation_id', $proker->organisation_id)
                ->where('term_id', $proker->term_id)],
            'assignments.*.role' => ['required', 'string', 'in:koordinator,member'],
        ]);

        // Checks run before the transaction so a rejected request deletes nothing.
        $membershipIds = collect($validated['assignments'])->pluck('membership_id')->map(fn ($id) => (int) $id);
        if ($membershipIds->unique()->count() !== $membershipIds->count()) {
            throw ValidationException::withMessages(['assignments' => 'Satu orang hanya boleh muncul sekali.']);
        }

        $takenElsewhere = ProkerAssignment::where('proker_id', $proker->id)
            ->whereIn('membership_id', $membershipIds)
            ->where(fn ($q) => $q->whereNull('proker_division_id')
                ->orWhere('proker_division_id', '!=', $validated['division_id'])
                ->orWhereNotIn('role', [ProkerAssignment::ROLE_KOORDINATOR, ProkerAssignment::ROLE_MEMBER]))
            ->exists();
        if ($takenElsewhere) {
            throw ValidationException::withMessages(['assignments' => 'Ada orang yang sudah punya peran lain di proker ini.']);
        }

        try {
            $this->replaceAssignments($proker, $validated);
        } catch (UniqueConstraintViolationException) {
            // Concurrent request added the same person first.
            throw ValidationException::withMessages(['assignments' => 'Ada orang yang sudah punya peran lain di proker ini.']);
        }

        return response()->json(['message' => 'Assignments saved successfully']);
    }

    /** Appoint, replace or clear the proker's HOD Proker. Student Union HOD only (route middleware). */
    public function setHod(Request $request, Proker $proker): RedirectResponse
    {
        $id = $request->validate([
            'membership_id' => ['nullable', 'integer', Rule::exists('memberships', 'id')
                ->where('organisation_id', $proker->organisation_id)
                ->where('term_id', $proker->term_id)
                ->where('status', 'active')],
        ])['membership_id'] ?? null;

        if ($id && $proker->assignments()->where('membership_id', $id)->where('role', '!=', ProkerAssignment::ROLE_HOD)->exists()) {
            throw ValidationException::withMessages(['membership_id' => 'Orang ini sudah punya peran lain di proker ini.']);
        }

        DB::transaction(function () use ($proker, $id) {
            $proker->assignments()->where('role', ProkerAssignment::ROLE_HOD)->delete();

            if ($id) {
                ProkerAssignment::create([
                    'proker_id' => $proker->id,
                    'membership_id' => $id,
                    'role' => ProkerAssignment::ROLE_HOD,
                    'reports_to_id' => $proker->assignments()->where('role', ProkerAssignment::ROLE_KETUPEL)->value('id'),
                ]);
            }
        });

        return back()->with('success', $id ? 'HOD Proker disimpan.' : 'HOD Proker dikosongkan.');
    }

    private function replaceAssignments(Proker $proker, array $validated): void
    {
        DB::transaction(function () use ($proker, $validated) {
            // Remove existing koordinator/member assignments for this division
            ProkerAssignment::where('proker_id', $proker->id)
                ->where('proker_division_id', $validated['division_id'])
                ->whereIn('role', [ProkerAssignment::ROLE_KOORDINATOR, ProkerAssignment::ROLE_MEMBER])
                ->delete();

            // Insert new assignments
            foreach ($validated['assignments'] as $assign) {
                ProkerAssignment::create([
                    'proker_id' => $proker->id,
                    'membership_id' => $assign['membership_id'],
                    'proker_division_id' => $validated['division_id'],
                    'role' => $assign['role'],
                ]);
            }
        });
    }
}
