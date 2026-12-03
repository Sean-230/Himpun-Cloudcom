<?php

use App\Models\Division;
use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\User;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

Route::redirect('/', '/dashboard');

// --- AUTHENTICATION ---
Route::get('/login', fn () => view('auth.login'))->middleware('guest')->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);

    if (! Auth::attempt($credentials, $request->boolean('remember'))) {
        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak cocok.',
        ])->onlyInput('email');
    }

    $request->session()->regenerate();

    return redirect()->intended(route(Access::home(Access::me())));
})->middleware(['guest', 'throttle:5,1'])->name('login.store');

// --- ACTIVATION (pre-registered students claim their account) ---
Route::get('/register', fn () => view('auth.register'))->middleware('guest')->name('register');

Route::post('/register', function (Request $request) {
    $data = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'nim' => ['required', 'string', 'max:50'],
        'email' => ['required', 'email', 'max:255'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    $generic = 'Data tidak cocok dengan akun yang terdaftar, atau akun sudah diaktivasi.';

    // Claim only an existing pre-registered row; never create one. A null NIM never matches "= ?".
    $candidate = User::query()
        ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($data['email']))])
        ->where('nim', trim($data['nim']))
        ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($data['name']))])
        ->whereNull('password')
        ->whereNull('activated_at')
        ->first();

    if (! $candidate) {
        return back()->withErrors(['account' => $generic])->withInput($request->except(['password', 'password_confirmation']));
    }

    // Conditional update so two concurrent claims cannot both succeed.
    // Query-builder update bypasses the 'hashed' cast, so hash explicitly.
    $claimed = User::whereKey($candidate->id)
        ->whereNull('password')
        ->whereNull('activated_at')
        ->update([
            'password' => Hash::make($data['password']),
            'activated_at' => now(),
        ]);

    if ($claimed !== 1) {
        return back()->withErrors(['account' => $generic])->withInput($request->except(['password', 'password_confirmation']));
    }

    $user = $candidate->refresh();
    Auth::login($user);
    $request->session()->regenerate();

    return redirect()->route(Access::home(Access::me()));
})->middleware(['guest', 'throttle:5,1'])->name('register.store');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

// --- ADMIN CONSOLE & ORGANISATION MASTER DATA ---
// Master data is scoped to one organisation and its active term: the logged-in user's, else the first organisation's.
$masterScope = function (): array {
    $membership = Auth::user()?->activeMembership();
    $organisation = $membership ? $membership->organisation : Organisation::first();
    $term = $membership ? $membership->term : $organisation?->activeTerm;

    return ['organisation' => $organisation, 'term' => $term];
};

Route::middleware(['auth', 'role:hod'])->group(function () use ($masterScope) {
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', fn () => redirect()->route('dashboard'))->name('dashboard');
    });

    Route::get('/anggota', function (Request $request) use ($masterScope) {
        ['term' => $term] = $masterScope();
        $search = trim((string) $request->query('q', ''));
        $divisionFilter = (string) $request->query('division', '');

        $divisions = $term ? Division::where('term_id', $term->id)->orderBy('name')->get() : collect();

        $memberships = Membership::with(['user', 'division', 'jobdesc'])
            ->when($term, fn ($q) => $q->where('term_id', $term->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->when($search !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u
                ->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%'])
                ->orWhereRaw('LOWER(nim) LIKE ?', ['%'.mb_strtolower($search).'%'])))
            ->when($divisionFilter === 'hod', fn ($q) => $q->whereNull('division_id'))
            ->when($divisionFilter !== '' && $divisionFilter !== 'hod', fn ($q) => $q->where('division_id', $divisionFilter))
            ->get()
            ->sortBy(fn ($m) => [$m->division_id ?? 0, $m->user->name])
            ->values();

        return view('members.MemberView', compact('memberships', 'divisions', 'term', 'search', 'divisionFilter'));
    })->name('members.index');

    Route::get('/divisi', function () use ($masterScope) {
        ['organisation' => $organisation, 'term' => $term] = $masterScope();

        $divisions = $term
            ? Division::with('jobdescs')->withCount('memberships')->where('term_id', $term->id)->orderBy('name')->get()
            : collect();
        $hodJobdescs = $term ? Jobdesc::whereNull('division_id')->where('term_id', $term->id)->get() : collect();

        return view('divisions.DivisionsView', compact('organisation', 'divisions', 'hodJobdescs'));
    })->name('divisions.index');

    Route::post('/divisi', function (Request $request) use ($masterScope) {
        ['term' => $term] = $masterScope();
        if (! $term) {
            throw ValidationException::withMessages(['name' => 'Belum ada periode aktif.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('divisions', 'name')
                ->where('organisation_id', $term->organisation_id)->where('term_id', $term->id)],
        ]);

        Division::create([
            'organisation_id' => $term->organisation_id,
            'term_id' => $term->id,
            'name' => $validated['name'],
        ])->addDefaultJobdescs();

        return back()->with('success', 'Divisi berhasil ditambahkan.');
    })->name('divisions.store');

    Route::patch('/divisi/{division}', function (Request $request, Division $division) use ($masterScope) {
        ['term' => $term] = $masterScope();
        abort_unless($term && (int) $division->term_id === (int) $term->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('divisions', 'name')
                ->where('organisation_id', $term->organisation_id)->where('term_id', $term->id)->ignore($division->id)],
        ]);

        $division->update($validated);

        return back()->with('success', 'Divisi berhasil diperbarui.');
    })->name('divisions.update');

    Route::post('/jobdesc', function (Request $request) use ($masterScope) {
        ['term' => $term] = $masterScope();
        if (! $term) {
            throw ValidationException::withMessages(['title' => 'Belum ada periode aktif.']);
        }

        $validated = $request->validate([
            'division_id' => ['nullable', Rule::exists('divisions', 'id')->where('term_id', $term->id)],
            'title' => ['required', 'string', 'max:100'],
            'level' => ['required', Rule::in(['dosen', 'hod', 'koordinator', 'staff'])],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Jobdesc::create([
            'organisation_id' => $term->organisation_id,
            'term_id' => $term->id,
            'division_id' => $validated['division_id'] ?? null,
            'title' => $validated['title'],
            'level' => $validated['level'],
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', 'Jobdesc berhasil ditambahkan.');
    })->name('jobdescs.store');

    Route::patch('/jobdesc/{jobdesc}', function (Request $request, Jobdesc $jobdesc) use ($masterScope) {
        ['term' => $term] = $masterScope();
        abort_unless($term && (int) $jobdesc->term_id === (int) $term->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'level' => ['required', Rule::in(['dosen', 'hod', 'koordinator', 'staff'])],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $jobdesc->update($validated);

        return back()->with('success', 'Jobdesc berhasil diperbarui.');
    })->name('jobdescs.update');
});
