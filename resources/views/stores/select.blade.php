@extends('layouts.auth')

@section('title', 'Choisir une boutique')

@section('content')
<section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
    <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">MyShop</p>
    <h1 class="mt-3 text-2xl font-bold tracking-tight">Choisir une boutique</h1>
    <p class="mt-2 text-sm leading-6 text-slate-600">Votre compte gère plusieurs boutiques. Sélectionnez celle que vous souhaitez ouvrir.</p>

    <form method="POST" action="{{ route('stores.select.store') }}" class="mt-6 space-y-3">
        @csrf
        @foreach ($stores as $store)
            <label class="flex min-h-16 cursor-pointer items-center gap-3 rounded-2xl border border-slate-200 p-4 transition has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50">
                <input type="radio" name="store_id" value="{{ $store->id }}" required class="h-5 w-5 accent-indigo-600">
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-semibold">{{ $store->name }}</span>
                    <span class="mt-1 block text-xs text-slate-500">{{ $store->currency_code }} · Boutique active</span>
                </span>
            </label>
        @endforeach
        @error('store_id')
            <p class="text-sm text-red-700">{{ $message }}</p>
        @enderror
        <button type="submit" class="min-h-12 w-full rounded-xl bg-indigo-600 px-5 py-3 font-semibold text-white hover:bg-indigo-700">
            Continuer
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="py-2 text-sm font-medium text-slate-600 underline">Se déconnecter</button>
    </form>
</section>
@endsection
