<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accueil · {{ config('app.name', 'MyShop') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-indigo-600">MyShop</p>
                <p class="mt-1 text-lg font-bold">{{ $store->name }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold">Quitter</button>
            </form>
        </div>
    </header>
    <main class="mx-auto max-w-3xl px-4 py-8">
        <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Bonjour {{ $user->name }},</p>
            <h1 class="mt-2 text-2xl font-bold">Votre espace de gestion</h1>
            <p class="mt-3 text-sm leading-6 text-slate-600">
                La connexion et la sélection de boutique sont opérationnelles. Les écrans du catalogue produits seront ajoutés dans la prochaine tranche.
            </p>
        </section>
    </main>
</body>
</html>
