<?php

namespace App\Http\Controllers;

use App\Models\Intern;
use App\Support\Access;
use App\Support\ProkerAccess;
use Illuminate\Support\Facades\Auth;

/** "Akun saya": every logged-in person sees their own details, and only their own. */
class AccountController extends Controller
{
    public function show()
    {
        $user = Auth::user();
        $memberships = $user->memberships()->with(['organisation', 'term', 'division', 'jobdesc'])->get()
            ->sortByDesc(fn ($m) => $m->term->starts_on)->values();
        $mine = $memberships->pluck('id');
        $summary = ProkerAccess::summaryForUser($user);

        return view('account.show', [
            'user' => $user,
            'me' => Access::me(),
            'memberships' => $memberships,
            'prokers' => $summary['active']->merge($summary['past'])
                ->map(fn ($a) => ['proker' => $a->proker, 'role' => ProkerAccess::roleLabel($a->proker, $user)]),
            'internships' => Intern::with(['mentor.user'])->whereIn('membership_id', $mine)->get(),
            'mentees' => Intern::with(['membership.user'])->whereIn('mentor_membership_id', $mine)->get(),
            'advised' => $user->advisedOrganisations()->get(),
        ]);
    }
}
