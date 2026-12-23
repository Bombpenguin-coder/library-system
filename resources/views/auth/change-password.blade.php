<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - AALMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
        <h1 class="text-lg font-semibold text-slate-900 mb-1">Update Password</h1>

        @if(auth()->user()->must_change_password)
            <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3.5 py-2.5 mb-5 mt-3">
                For security, you must change your temporary password before continuing to the dashboard.
            </p>
        @else
            <p class="text-sm text-slate-500 mb-5">
                Choose a new password of at least 8 characters.
            </p>
        @endif

        @if($errors->any())
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="block text-sm font-medium text-slate-700 mb-1">Current Password</label>
                <input id="current_password"
                       name="current_password"
                       type="password"
                       autocomplete="current-password"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">New Password</label>
                <input id="password"
                       name="password"
                       type="password"
                       autocomplete="new-password"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirm New Password</label>
                <input id="password_confirmation"
                       name="password_confirmation"
                       type="password"
                       autocomplete="new-password"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-sm py-2.5 px-4 transition cursor-pointer">
                Save New Password
            </button>
        </form>

        <div class="mt-4 flex items-center justify-between text-xs">
            @unless(auth()->user()->must_change_password)
                <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">&larr; Back to Dashboard</a>
            @else
                <span></span>
            @endunless

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-rose-600 hover:text-rose-700 cursor-pointer">Sign Out</button>
            </form>
        </div>
    </div>
</body>
</html>