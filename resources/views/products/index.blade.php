@extends('layouts.app')

@section('title', 'Catalogue produits')

@section('content')
    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-800">← Retour à
                l’accueil</a>
            <p class="mt-4 text-xs font-bold uppercase tracking-[0.18em] text-indigo-600">Gestion des produits</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Catalogue</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Retrouvez les produits enregistrés dans votre boutique.</p>
        </div>
        <a href="{{ route('products.create') }}"
            class="inline-flex min-h-12 w-full items-center justify-center rounded-2xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 sm:w-auto">
            + Ajouter un produit
        </a>
    </div>

    @if (session('status'))
        <div role="status"
            class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm leading-6 text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Certains filtres sont invalides. Vérifiez votre sélection.</p>
            @foreach ($errors->all() as $error)
                <p class="mt-1">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section aria-label="Résumé du catalogue" class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <a href="{{ route('products.index', request()->except(['status', 'page'])) }}"
            class="rounded-2xl bg-white p-4 shadow-sm ring-1 {{ $filters['status'] === '' ? 'ring-2 ring-indigo-500' : 'ring-slate-200' }}">
            <span class="block text-xs font-semibold text-slate-500">Tous</span>
            <span class="mt-1 block text-2xl font-bold text-slate-900">{{ $totalProducts }}</span>
        </a>
        @php
            $statusLabels = [
                'active' => 'Actifs',
                'draft' => 'Brouillons',
                'archived' => 'Archivés',
            ];
        @endphp
        @foreach ($statusLabels as $status => $label)
            <a href="{{ route('products.index', array_merge(request()->except(['status', 'page']), ['status' => $status])) }}"
                class="rounded-2xl bg-white p-4 shadow-sm ring-1 {{ $filters['status'] === $status ? 'ring-2 ring-indigo-500' : 'ring-slate-200' }}">
                <span class="block text-xs font-semibold text-slate-500">{{ $label }}</span>
                <span class="mt-1 block text-2xl font-bold text-slate-900">{{ $statusCounts[$status] }}</span>
            </a>
        @endforeach
    </section>

    <section class="mb-5 rounded-3xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-5">
        <form method="GET" action="{{ route('products.index') }}" class="space-y-3">
            <div>
                <label for="search" class="mb-2 block text-sm font-semibold text-slate-800">Rechercher un produit</label>
                <input id="search" name="search" type="search" value="{{ $filters['search'] }}" maxlength="100"
                    placeholder="Nom, marque, référence SKU…"
                    class="min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base outline-none transition focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100">
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="category" class="mb-2 block text-sm font-semibold text-slate-800">Catégorie</label>
                    <select id="category" name="category"
                        class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3 text-base outline-none transition focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100">
                        <option value="">Toutes les catégories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $filters['category'] === (string) $category->id)>{{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-2 block text-sm font-semibold text-slate-800">Statut</label>
                    <select id="status" name="status"
                        class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3 text-base outline-none transition focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100">
                        <option value="">Tous les statuts</option>
                        <option value="active" @selected($filters['status'] === 'active')>Actif</option>
                        <option value="draft" @selected($filters['status'] === 'draft')>Brouillon</option>
                        <option value="archived" @selected($filters['status'] === 'archived')>Archivé</option>
                    </select>
                </div>
            </div>
            <div class="flex flex-col gap-2 pt-1 sm:flex-row">
                <button type="submit"
                    class="min-h-11 flex-1 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-slate-700">Appliquer
                    les filtres</button>
                <a href="{{ route('products.index') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Réinitialiser</a>
            </div>
        </form>
    </section>

    <div class="mb-3 flex items-center justify-between gap-3">
        <h2 class="font-bold text-slate-900">Produits</h2>
        <p class="text-xs text-slate-500">{{ $products->total() }} résultat(s)</p>
    </div>

    @if ($products->isEmpty())
        <section class="rounded-3xl border border-dashed border-slate-300 bg-white px-5 py-10 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-xl"
                aria-hidden="true">▦</div>
            <h2 class="mt-4 text-lg font-bold text-slate-900">Aucun produit trouvé</h2>
            <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-slate-600">Essayez de modifier votre recherche ou vos
                filtres. Vous pouvez aussi ajouter votre premier produit.</p>
            <a href="{{ route('products.create') }}"
                class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Ajouter
                un produit</a>
        </section>
    @else
        <div class="space-y-3">
            @foreach ($products as $product)
                @php
                    $statusStyle = match ($product->status) {
                        'active' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                        'archived' => 'bg-slate-100 text-slate-600 ring-slate-200',
                        default => 'bg-amber-50 text-amber-800 ring-amber-200',
                    };
                    $statusText = match ($product->status) {
                        'active' => 'Actif',
                        'archived' => 'Archivé',
                        default => 'Brouillon',
                    };
                    $minimumPrice = $product->variants_min_price;
                    $maximumPrice = $product->variants_max_price;
                    $decimals = $store->currency_code === 'XOF' ? 0 : 2;
                @endphp
                <article class="rounded-3xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-indigo-600">
                                {{ $product->category?->name ?? 'Catégorie indisponible' }}</p>
                            <h3 class="mt-1 break-words text-base font-bold text-slate-900 sm:text-lg">{{ $product->name }}
                            </h3>
                            @if ($product->brand)
                                <p class="mt-1 text-sm text-slate-500">{{ $product->brand }}</p>
                            @endif
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $statusStyle }}">{{ $statusText }}</span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-3 sm:grid-cols-3">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Prix</p>
                            @if ($minimumPrice !== null)
                                <p class="mt-1 text-sm font-bold text-slate-900">
                                    @if ((float) $minimumPrice === (float) $maximumPrice)
                                        {{ number_format((float) $minimumPrice, $decimals, ',', ' ') }}
                                    @else
                                        {{ number_format((float) $minimumPrice, $decimals, ',', ' ') }} –
                                        {{ number_format((float) $maximumPrice, $decimals, ',', ' ') }}
                                    @endif
                                    <span class="text-xs font-semibold text-slate-500">{{ $store->currency_code }}</span>
                                </p>
                            @else
                                <p class="mt-1 text-sm text-slate-500">Non défini</p>
                            @endif
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Variantes</p>
                            <p class="mt-1 text-sm font-bold text-slate-900">{{ $product->active_variants_count }}
                                active(s) <span class="font-normal text-slate-500">/ {{ $product->variants_count }}</span>
                            </p>
                        </div>
                        <div class="col-span-2 sm:col-span-1">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Ajouté le</p>
                            <p class="mt-1 text-sm font-medium text-slate-700">{{ $product->created_at?->format('d/m/Y') }}
                            </p>
                        </div>
                    </div>
                    @if ($product->defaultVariant?->sku || $product->defaultVariant?->label)
                        <p class="mt-3 text-xs text-slate-500">
                            Variante principale : {{ $product->defaultVariant?->label ?? 'Standard' }}
                            @if ($product->defaultVariant?->sku)
                                <span class="ml-1 font-semibold text-slate-700">· SKU
                                    {{ $product->defaultVariant->sku }}</span>
                            @endif
                        </p>
                    @endif
                    <p class="mt-2 text-[11px] text-slate-400">Référence produit #{{ $product->id }}</p>

                    <div class="mt-4 flex justify-end">
                        <a href="{{ route('products.show', $product) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-indigo-200 px-4 py-2.5 text-sm font-bold text-indigo-700 transition hover:bg-indigo-50">
                            Voir la fiche →
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($products->hasPages())
            <nav aria-label="Pagination du catalogue"
                class="mt-5 rounded-2xl bg-white px-3 py-3 shadow-sm ring-1 ring-slate-200">
                {{ $products->onEachSide(1)->links() }}
            </nav>
        @endif
    @endif
@endsection
