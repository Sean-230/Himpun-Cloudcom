<?php

namespace App\Http\Controllers;

use App\Models\DivisionRequest;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Http\Requests\StoreDivisionRequest;
use App\Http\Requests\UpdateDivisionRequestStatusRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DivisionRequestController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Requests sent by the user
        $sentRequests = DivisionRequest::with(['proker', 'fromDivision', 'toDivision', 'toUser'])
            ->where('from_user_id', $user->id)
            ->latest()
            ->get();

        // Requests received by the user
        $receivedRequests = DivisionRequest::with(['proker', 'fromDivision', 'toDivision', 'fromUser'])
            ->where('to_user_id', $user->id)
            ->latest()
            ->get();

        // For the "Create Request" form: prokers where the user is a Koordinator
        $myCoordinatedProkers = ProkerAssignment::where('membership_id', $user->activeMembership()?->id)
            ->where('role', ProkerAssignment::ROLE_KOORDINATOR)
            ->with(['proker', 'prokerDivision'])
            ->get()
            ->groupBy('proker_id');

        return view('request.index', compact('sentRequests', 'receivedRequests', 'myCoordinatedProkers'));
    }

    public function store(StoreDivisionRequest $request)
    {
        $user = Auth::user();
        $validated = $request->validated();

        // Enforce sender coordinates from_division:
        // The user must be a Koordinator in the 'from_proker_division_id'
        $isKoordinator = ProkerAssignment::where('proker_id', $validated['proker_id'])
            ->where('membership_id', $user->activeMembership()?->id)
            ->where('proker_division_id', $validated['from_proker_division_id'])
            ->where('role', ProkerAssignment::ROLE_KOORDINATOR)
            ->exists();

        if (!$isKoordinator) {
            return back()->withErrors(['from_proker_division_id' => 'Anda harus menjadi koordinator divisi pengirim.']);
        }

        // Find the receiver: The Koordinator of the 'to_proker_division_id'
        $receiver = ProkerAssignment::where('proker_id', $validated['proker_id'])
            ->where('proker_division_id', $validated['to_proker_division_id'])
            ->where('role', ProkerAssignment::ROLE_KOORDINATOR)
            ->first();

        if (!$receiver) {
            return back()->withErrors(['to_proker_division_id' => 'Divisi tujuan tidak memiliki koordinator.']);
        }

        DivisionRequest::create([
            'proker_id' => $validated['proker_id'],
            'from_proker_division_id' => $validated['from_proker_division_id'],
            'to_proker_division_id' => $validated['to_proker_division_id'],
            'from_user_id' => $user->id,
            'to_user_id' => $receiver->membership->user_id,
            'title' => $validated['title'],
            'note' => $validated['note'] ?? null,
            'due_on' => $validated['due_on'],
            'status' => DivisionRequest::STATUS_MENUNGGU,
        ]);

        return redirect()->route('request.index')->with('success', 'Permintaan divisi berhasil dikirim.');
    }

    public function updateStatus(UpdateDivisionRequestStatusRequest $request, DivisionRequest $divisionRequest)
    {
        $user = Auth::user();
        $newStatus = $request->validated()['status'];

        // Enforce receiver-only answers
        if ($divisionRequest->to_user_id !== $user->id) {
            abort(403, 'Hanya penerima yang dapat merubah status permintaan ini.');
        }

        // Enforce valid status transitions
        if (!$divisionRequest->canTransitionTo($newStatus)) {
            return back()->withErrors(['status' => "Transisi status dari {$divisionRequest->status} ke {$newStatus} tidak valid."]);
        }

        $divisionRequest->update(['status' => $newStatus]);

        return redirect()->route('request.index')->with('success', 'Status permintaan berhasil diperbarui.');
    }
}
