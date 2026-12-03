<?php

use App\Models\Division;
use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Term;
use App\Models\User;
use App\Support\Access;
use App\Support\DummyData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::redirect('/', '/dashboard');

// Demo identity switcher (stands in for login in local/testing): pick a role, then who you are in it.
if (app()->environment(['local', 'testing'])) {
    Route::post('/peran', function (Request $request) {
        $role = (string) $request->input('role');
        $person = (string) $request->input('person');

        if (! isset(DummyData::ROLES[$role])) {
            return back()->withErrors(['role' => 'Peran tidak dikenal.']);
        }

        if (! in_array($person, DummyData::peopleFor($role), true)) {
            return back()->withErrors(['person' => 'Pengguna tidak cocok dengan peran tersebut.']);
        }

        $request->session()->put(['demo_role' => $role, 'demo_user' => $person]);

        return redirect()->route(Access::home(['role' => $role, 'name' => $person]));
    })->name('role.switch');
}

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
Route::middleware(['auth', 'role:hod'])->group(function () {
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', fn () => view('admin.adminDasboard'))->name('dashboard');
    });

    Route::get('/anggota', function (Request $request) {
        $search = trim((string) $request->query('q', ''));
        $divisionFilter = (string) $request->query('division', '');

        $term = Term::where('is_active', true)->first();
        $divisions = Division::orderBy('name')->get();

        $memberships = Membership::with(['user', 'division', 'jobdesc'])
            ->when($term, fn ($q) => $q->where('term_id', $term->id))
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

    Route::get('/divisi', function () {
        $organisation = Organisation::first();
        $divisions = Division::with('jobdescs')->withCount('memberships')->orderBy('name')->get();
        $hodJobdescs = Jobdesc::whereNull('division_id')->get();

        return view('divisions.DivisionsView', compact('organisation', 'divisions', 'hodJobdescs'));
    })->name('divisions.index');

    Route::post('/divisi', function (Request $request) {
        $org = Organisation::firstOrFail();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('divisions', 'name')->where('organisation_id', $org->id)],
        ]);

        Division::create([
            'organisation_id' => $org->id,
            'term_id' => Term::where('organisation_id', $org->id)->where('is_active', true)->value('id'),
            'name' => $validated['name'],
        ]);

        return back()->with('success', 'Divisi berhasil ditambahkan.');
    })->name('divisions.store');

    Route::patch('/divisi/{division}', function (Request $request, Division $division) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('divisions', 'name')->where('organisation_id', $division->organisation_id)->ignore($division->id)],
        ]);

        $division->update($validated);

        return back()->with('success', 'Divisi berhasil diperbarui.');
    })->name('divisions.update');

    Route::post('/jobdesc', function (Request $request) {
        $org = Organisation::firstOrFail();
        $validated = $request->validate([
            'division_id' => ['nullable', 'exists:divisions,id'],
            'title' => ['required', 'string', 'max:100'],
            'level' => ['required', Rule::in(['dosen', 'hod', 'koordinator', 'staff'])],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Jobdesc::create([
            'organisation_id' => $org->id,
            'term_id' => Term::where('organisation_id', $org->id)->where('is_active', true)->value('id'),
            'division_id' => $validated['division_id'] ?: null,
            'title' => $validated['title'],
            'level' => $validated['level'],
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', 'Jobdesc berhasil ditambahkan.');
    })->name('jobdescs.store');

    Route::patch('/jobdesc/{jobdesc}', function (Request $request, Jobdesc $jobdesc) {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'level' => ['required', Rule::in(['dosen', 'hod', 'koordinator', 'staff'])],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $jobdesc->update($validated);

        return back()->with('success', 'Jobdesc berhasil diperbarui.');
    })->name('jobdescs.update');
});
