<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Espace de gestion') · {{ config('app.name', 'MyShop') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-3 sm:py-4">
            <a href="{{ route('dashboard') }}" class="min-w-0">
                <span class="block text-xs font-bold uppercase tracking-[0.18em] text-indigo-600">MyShop</span>
                <span class="mt-1 block truncate text-base font-bold text-slate-900 sm:text-lg">{{ $store->name }}</span>
            </a>
            <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                <a href="{{ route('products.index') }}" class="rounded-xl px-2.5 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 sm:px-3">Catalogue</a>
                <a href="{{ route('dashboard') }}" class="hidden rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 sm:inline-flex">Accueil</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-10 rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Quitter</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-3xl px-4 py-5 sm:py-8">
        @yield('content')
    </main>
</body>
</html>
