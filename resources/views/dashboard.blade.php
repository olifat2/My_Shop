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
            Gérez le catalogue de votre boutique, consultez vos produits et ajoutez de nouvelles fiches.
        </p>

        <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <a href="{{ route('products.index') }}" class="inline-flex min-h-12 items-center justify-center rounded-2xl bg-indigo-600 px-5 py-3 text-base font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                Consulter le catalogue
            </a>
            <a href="{{ route('products.create') }}" class="inline-flex min-h-12 items-center justify-center rounded-2xl border border-indigo-200 bg-white px-5 py-3 text-base font-semibold text-indigo-700 transition hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                + Ajouter un produit
            </a>
        </div>
    </section>
@endsection
