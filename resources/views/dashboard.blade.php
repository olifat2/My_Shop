@extends('layouts.app')

@section('title', 'Accueil')

@section('content')
    @if (session('status'))
        <div role="status" class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium leading-6 text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-7">
        <p class="text-sm text-slate-500">Bonjour {{ $user->name }},</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Votre espace de gestion</h1>
        <p class="mt-3 max-w-xl text-sm leading-6 text-slate-600">
            Gérez le catalogue de votre boutique et ajoutez progressivement vos produits et leurs variantes.
        </p>

        <a href="{{ route('products.create') }}" class="mt-6 inline-flex min-h-12 w-full items-center justify-center rounded-2xl bg-indigo-600 px-5 py-3 text-base font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 sm:w-auto">
            Ajouter un produit
        </a>
    </section>

    <section class="mt-5 rounded-2xl border border-dashed border-slate-300 bg-white/70 p-5">
        <h2 class="font-semibold text-slate-800">Catalogue produits</h2>
        <p class="mt-1 text-sm leading-6 text-slate-600">
            La création de fiches et de variantes est disponible. La consultation et la gestion complète du catalogue seront ajoutées dans une prochaine étape.
        </p>
    </section>
@endsection
