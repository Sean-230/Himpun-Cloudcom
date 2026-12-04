<?php

namespace App\Http\Controllers;

use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerDivisionJobdesc;
use App\Models\ProkerMeeting;
use App\Support\Access;
use App\Support\ProkerAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProkerDetailController extends Controller
{
    private function guard(Request $request, Proker $proker): ?JsonResponse
    {
        // Only HOD edits jobdesc (per spec 3.5).
        if (! Access::is('hod')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return null;
    }

    private function guardMeeting(Proker $proker): ?JsonResponse
    {
        // Meetings are also the HOD Proker's to schedule.
        return ProkerAccess::canManage(Access::me(), $proker) ? null : response()->json(['message' => 'Forbidden'], 403);
    }

    /**
     * Toggle / update a jobdesc done state.
     */
    public function toggleJobdesc(Request $request, Proker $proker, ProkerDivisionJobdesc $jobdesc): JsonResponse
    {
        if ($denied = $this->guard($request, $proker)) {
            return $denied;
        }
        abort_unless((int) $jobdesc->prokerDivision?->proker_id === $proker->id, 404);

        $validated = $request->validate([
            'done' => ['required', 'boolean'],
        ]);

        $jobdesc->update(['done' => $validated['done']]);

        return response()->json([
            'id' => $jobdesc->id,
            'done' => $jobdesc->done,
            'saved' => true,
        ]);
    }

    /**
     * Add a jobdesc to a division.
     */
    public function storeJobdesc(Request $request, Proker $proker, ProkerDivision $division): JsonResponse
    {
        if ($denied = $this->guard($request, $proker)) {
            return $denied;
        }
        abort_unless((int) $division->proker_id === $proker->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'days_before' => ['required', 'integer', 'min:-60', 'max:365'],
        ]);

        $jobdesc = ProkerDivisionJobdesc::create([
            'proker_division_id' => $division->id,
            'title' => trim($validated['title']),
            'days_before' => $validated['days_before'],
            'done' => false,
        ]);

        return response()->json([
            'id' => $jobdesc->id,
            'title' => $jobdesc->title,
            'days_before' => $jobdesc->days_before,
            'done' => $jobdesc->done,
            'saved' => true,
        ], 201);
    }

    /**
     * Delete a jobdesc.
     */
    public function destroyJobdesc(Request $request, Proker $proker, ProkerDivisionJobdesc $jobdesc): JsonResponse
    {
        if ($denied = $this->guard($request, $proker)) {
            return $denied;
        }
        abort_unless((int) $jobdesc->prokerDivision?->proker_id === $proker->id, 404);

        $jobdesc->delete();

        return response()->json(['saved' => true]);
    }

    /**
     * Add a weekly meeting.
     */
    public function storeMeeting(Request $request, Proker $proker): JsonResponse
    {
        if ($denied = $this->guardMeeting($proker)) {
            return $denied;
        }

        $validated = $request->validate([
            'scope' => ['required', 'string', 'in:pleno,koor,division'],
            'proker_division_id' => ['nullable', 'required_if:scope,division', Rule::exists('proker_divisions', 'id')->where('proker_id', $proker->id)],
            'weekday' => ['required', 'integer', 'min:0', 'max:6'],
            'starts_at' => ['required', 'date_format:H:i'],
            'place' => ['nullable', 'string', 'max:80'],
        ]);

        $meeting = ProkerMeeting::create([
            'proker_id' => $proker->id,
            'scope' => $validated['scope'],
            'proker_division_id' => $validated['proker_division_id'] ?? null,
            'weekday' => $validated['weekday'],
            'starts_at' => $validated['starts_at'],
            'place' => $validated['place'] ?? null,
        ]);

        return response()->json([
            'id' => $meeting->id,
            'scope' => $meeting->scope,
            'weekday' => $meeting->weekday,
            'starts_at' => $meeting->starts_at,
            'place' => $meeting->place,
            'saved' => true,
        ], 201);
    }

    /**
     * Delete a meeting.
     */
    public function destroyMeeting(Request $request, Proker $proker, ProkerMeeting $meeting): JsonResponse
    {
        if ($denied = $this->guardMeeting($proker)) {
            return $denied;
        }
        abort_unless((int) $meeting->proker_id === $proker->id, 404);

        $meeting->delete();

        return response()->json(['saved' => true]);
    }
}
