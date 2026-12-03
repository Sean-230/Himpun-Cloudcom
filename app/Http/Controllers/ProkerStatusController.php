<?php

namespace App\Http\Controllers;

use App\Models\Proker;
use App\Enums\ProkerStatus;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class ProkerStatusController extends Controller
{
    /**
     * Update the status of a proker.
     */
    public function update(Request $request, Proker $proker): RedirectResponse
    {
        // Only HOD can approve/change status
        if (!Access::is('hod')) {
            abort(403, 'Hanya HOD yang dapat mengubah status proker.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:' . implode(',', ProkerStatus::values())],
        ]);

        $newStatus = ProkerStatus::from($validated['status']);
        
        // Basic logic: can't move back to Usulan once started
        if ($proker->status !== ProkerStatus::Usulan && $newStatus === ProkerStatus::Usulan) {
            return back()->with('error', 'Proker yang sudah berjalan tidak bisa dikembalikan ke Usulan.');
        }

        $proker->update(['status' => $newStatus]);

        return back()->with('success', "Status proker \"{$proker->name}\" diubah menjadi {$newStatus->label()}.");
    }
}
