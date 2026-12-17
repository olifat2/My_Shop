@extends('layouts.auth')

@section('title', 'Aucune boutique accessible')

@section('content')
<section class="rounded-3xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-200 sm:p-8">
    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-2xl">!</div>
    <h1 class="mt-5 text-2xl font-bold">Aucune boutique accessible</h1>
    <p class="mt-3 text-sm leading-6 text-slate-600">
        Votre compte est bien connecté, mais aucune boutique active ne lui est actuellement attribuée comme espace de gestion.
        Contactez la personne qui gère la création des comptes.
    </p>
    <form method="POST" action="{{ route('logout') }}" class="mt-7">
        @csrf
        <button type="submit" class="min-h-12 w-full rounded-xl bg-slate-900 px-5 py-3 font-semibold text-white">
            Se déconnecter
        </button>
    </form>
</section>
@endsection
