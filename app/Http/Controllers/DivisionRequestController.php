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
        $me = \App\Support\Access::me();
        
        $isHod = $me['role'] === 'hod';
        $isKoor = $me['role'] === 'koor';

        if (!$isHod && !$isKoor) {
            abort(403, 'Hanya HOD dan Koordinator yang dapat mengakses halaman ini.');
        }

        $user = Auth::user() ?? \App\Models\User::where('name', $me['name'])->first();

        // Data divisions for filters & form
        $divisions = \App\Models\Division::all();
        if ($divisions->isEmpty()) {
            $divisions = collect(\App\Support\DummyData::divisionDefs())->map(fn($d) => (object)['id' => $d['name'], 'name' => $d['name']]);
        }

        if (!$user) {
            return view('request.index', [
                'sentRequests' => collect(),
                'receivedRequests' => collect(),
                'myCoordinatedProkers' => collect(),
                'divisions' => $divisions,
                'me' => $me,
                'isKoor' => $isKoor,
                'canCreate' => false,
            ]);
        }

        $sentRequestsQuery = DivisionRequest::with(['proker', 'fromDivision', 'toDivision', 'toUser'])
            ->latest();
        
        $receivedRequestsQuery = DivisionRequest::with(['proker', 'fromDivision', 'toDivision', 'fromUser'])
            ->latest();

        if (!$isHod) {
            $sentRequestsQuery->where('from_user_id', $user->id);
            $receivedRequestsQuery->where('to_user_id', $user->id);
        }

        $sentRequests = $sentRequestsQuery->get();
        $receivedRequests = $receivedRequestsQuery->get();

        // For the "Create Request" form: prokers where the user is a Koordinator
        $activeMemberships = $user->memberships()
            ->where('status', 'active')
            ->pluck('id');

        $myCoordinatedProkers = ProkerAssignment::whereIn('membership_id', $activeMemberships)
            ->where('role', ProkerAssignment::ROLE_KOORDINATOR)
            ->with(['proker', 'prokerDivision'])
            ->get()
            ->groupBy('proker_id');

        return view('request.index', [
            'sentRequests' => $sentRequests,
            'receivedRequests' => $receivedRequests,
            'myCoordinatedProkers' => $myCoordinatedProkers,
            'divisions' => $divisions,
            'me' => $me,
            'isKoor' => $me['role'] === 'koor',
            'canCreate' => $me['role'] === 'koor' && $myCoordinatedProkers->isNotEmpty(),
            'user' => $user
        ]);
    }

    public function store(StoreDivisionRequest $request)
    {
        $me = \App\Support\Access::me();
        $user = Auth::user() ?? \App\Models\User::where('name', $me['name'])->first();
        $validated = $request->validated();

        if (!$user) {
            abort(403, 'User tidak ditemukan.');
        }
        
        // Only Koordinator can create division requests (per requirement)
        if ($me['role'] !== 'koor') {
            abort(403, 'Hanya Koordinator yang dapat mengirim request.');
        }

        $activeMemberships = $user->memberships()
            ->where('status', 'active')
            ->pluck('id');


        // Enforce sender coordinates from_division:
        // The user must be a Koordinator in the 'from_proker_division_id'
        $isKoordinator = ProkerAssignment::where('proker_id', $validated['proker_id'])
            ->whereIn('membership_id', $activeMemberships)
            ->where('proker_division_id', $validated['from_proker_division_id'])
            ->where('role', ProkerAssignment::ROLE_KOORDINATOR)
            ->exists();

        if (!$isKoordinator) {
            return back()->withErrors(['from_proker_division_id' => 'Anda harus menjadi koordinator divisi pengirim.'])->withInput();
        }

        // Find the receiver: The Koordinator of the 'to_proker_division_id'
        $receiver = ProkerAssignment::where('proker_id', $validated['proker_id'])
            ->where('proker_division_id', $validated['to_proker_division_id'])
            ->where('role', ProkerAssignment::ROLE_KOORDINATOR)
            ->first();

        if (!$receiver) {
            return back()->withErrors(['to_proker_division_id' => 'Divisi tujuan tidak memiliki koordinator.'])->withInput();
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
        $me = \App\Support\Access::me();
        $user = Auth::user() ?? \App\Models\User::where('name', $me['name'])->first();
        $newStatus = $request->validated()['status'];

        if (!$user) abort(403);

        // Enforce receiver-only answers
        if ((int) $divisionRequest->to_user_id !== (int) $user->id) {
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
