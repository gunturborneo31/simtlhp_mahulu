<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — SIMTLHP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-gradient-to-br from-orange-100 via-amber-50 to-orange-200 font-sans antialiased">
    <div class="w-full max-w-md rounded-2xl bg-orange-50/90 p-8 shadow-xl">
        <div class="mb-6 text-center">
            <svg class="mx-auto size-20 text-sky-600" fill="none" viewBox="0 0 24 24" stroke-width="1.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25"/><circle cx="11" cy="10" r="3" stroke-width="1.2"/><path stroke-linecap="round" d="m13.5 12.5 2.5 2.5"/></svg>
            <h1 class="mt-3 text-2xl font-bold text-slate-800">SIMTLHP</h1>
            <p class="mt-1 text-sm text-slate-600">Sistem Informasi Monitoring Tindak Lanjut Hasil Pemeriksaan</p>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf

            <div>
                <label for="username" class="mb-1 block text-sm font-medium text-slate-700">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" placeholder="Enter Username" required autofocus
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200">
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Password</label>
                <div class="flex overflow-hidden rounded-lg border border-slate-300 bg-white focus-within:border-sky-500 focus-within:ring-2 focus-within:ring-sky-200">
                    <input id="password" name="password" type="password" placeholder="Enter Password" required
                        class="w-full px-3 py-2 text-sm focus:outline-none">
                    <button type="button" data-toggle-password="password" class="px-3 text-slate-400 hover:text-slate-600" aria-label="Lihat password">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                    </button>
                </div>
            </div>

            @error('username')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror

            <button type="submit" class="w-full rounded-lg bg-sky-500 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-600">
                Sign in
            </button>
        </form>
    </div>
</body>
</html>
