@extends('layouts.auth')

@section('title', 'Connexion')

@section('content')
<section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">MyShop</p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight">Connexion</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Connectez-vous à votre espace de gestion.</p>
    </div>

    @if (session('status'))
        <div class="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="mb-2 block text-sm font-semibold">Adresse e-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                   autocomplete="username" inputmode="email" required autofocus
                   class="min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base outline-none transition focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100">
            @error('email')
                <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-2 block text-sm font-semibold">Mot de passe</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required
                   class="min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base outline-none transition focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100">
            @error('password')
                <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
                class="min-h-12 w-full rounded-xl bg-indigo-600 px-5 py-3 text-base font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            Se connecter
        </button>
    </form>

    <p class="mt-6 text-center text-xs leading-5 text-slate-500">
        Les comptes sont créés par un processus contrôlé. Il n’y a pas d’inscription publique.
    </p>
</section>
@endsection
