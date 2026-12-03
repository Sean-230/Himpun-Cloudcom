<?php

namespace App\Http\Controllers;

use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerAssignment;
use App\Support\ProkerAccess;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ProkerAssignmentController extends Controller
{
    /**
     * Store assignments for a specific division.
     */
    public function store(Request $request, Proker $proker): JsonResponse
    {
        $me = Access::me();
        if (!ProkerAccess::canEdit($me, $proker)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'division_id' => ['required', 'exists:proker_divisions,id'],
            'assignments' => ['present', 'array'],
            'assignments.*.membership_id' => ['required', 'exists:memberships,id'],
            'assignments.*.role' => ['required', 'string', 'in:koordinator,member'],
        ]);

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

        return response()->json(['message' => 'Assignments saved successfully']);
    }
}
