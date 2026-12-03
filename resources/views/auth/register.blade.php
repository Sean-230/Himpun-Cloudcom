<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivasi Akun — Himpun</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh items-center justify-center bg-frame p-4 font-sans text-sm text-ink antialiased">
    <div class="w-full max-w-sm rounded-2xl border border-line bg-white p-6 shadow-xs">
        <div class="mb-6 flex items-center gap-2.5">
            <svg class="size-7" viewBox="0 0 24 24" aria-hidden="true">
                <rect x="5" y="4" width="4" height="16" rx="1" fill="#0a1931"/>
                <rect x="15" y="4" width="4" height="16" rx="1" fill="#0a1931"/>
                <rect x="9" y="10.5" width="6" height="3" fill="#0a1931"/>
            </svg>
            <div>
                <h1 class="text-base font-semibold leading-tight">Aktivasi Akun Himpun</h1>
                <p class="text-xs text-muted">Gunakan data yang sudah terdaftar oleh pengurus</p>
            </div>
        </div>

        @if ($errors->has('account'))
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                {{ $errors->first('account') }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4">
            @csrf

            <div>
                <label for="name" class="mb-1 block text-xs font-medium text-ink">Nama</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    class="h-9 w-full rounded-lg border border-line bg-white px-3 text-sm outline-none focus:border-ink"
                >
                @error('name')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="nim" class="mb-1 block text-xs font-medium text-ink">NIM</label>
                <input
                    id="nim"
                    type="text"
                    name="nim"
                    value="{{ old('nim') }}"
                    required
                    class="h-9 w-full rounded-lg border border-line bg-white px-3 text-sm outline-none focus:border-ink"
                >
                @error('nim')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="mb-1 block text-xs font-medium text-ink">Email Ciputra</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="nama@student.ciputra.ac.id"
                    required
                    class="h-9 w-full rounded-lg border border-line bg-white px-3 text-sm outline-none focus:border-ink"
                >
                @error('email')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-xs font-medium text-ink">Kata Sandi</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    placeholder="Minimal 8 karakter"
                    required
                    class="h-9 w-full rounded-lg border border-line bg-white px-3 text-sm outline-none focus:border-ink"
                >
                @error('password')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-xs font-medium text-ink">Konfirmasi Kata Sandi</label>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    required
                    class="h-9 w-full rounded-lg border border-line bg-white px-3 text-sm outline-none focus:border-ink"
                >
            </div>

            <button type="submit" class="mt-1 h-9 w-full rounded-lg bg-[#0a1931] px-4 font-medium text-white hover:opacity-90">
                Aktivasi Akun
            </button>
        </form>

        <div class="mt-5 border-t border-line pt-4 text-center text-xs text-muted">
            Sudah punya akun? <a href="{{ route('login') }}" class="font-medium text-ink underline">Masuk</a>
        </div>
    </div>
</body>
</html>
