@extends('layouts.app')

@section('title', $product->name)

@section('content')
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
        $decimals = $store->currency_code === 'XOF' ? 0 : 2;
    @endphp

    <div class="mb-5">
        <a href="{{ route('products.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-800">← Retour au catalogue</a>
        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-600">Fiche produit · #{{ $product->id }}</p>
                <h1 class="mt-1 break-words text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">{{ $product->name }}</h1>
                @if ($product->brand)
                    <p class="mt-1 text-sm text-slate-600">{{ $product->brand }}</p>
                @endif
                <p class="mt-2 text-sm text-slate-500">{{ $product->category?->name ?? 'Catégorie indisponible' }}</p>
            </div>
            <span class="inline-flex w-fit shrink-0 items-center rounded-full px-3 py-1.5 text-xs font-bold ring-1 {{ $statusStyle }}">{{ $statusText }}</span>
        </div>
    </div>

    @if (session('status'))
        <div role="status" class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm leading-6 text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-bold">L’action n’a pas pu être effectuée.</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="space-y-5">
        <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Informations générales</h2>
                    <p class="mt-1 text-sm text-slate-500">Données principales de la fiche.</p>
                </div>
                <span class="rounded-xl bg-slate-100 px-3 py-2 text-xs font-bold text-slate-600">#{{ $product->id }}</span>
            </div>

            @if ($product->description)
                <p class="mb-4 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $product->description }}</p>
            @else
                <p class="mb-4 text-sm italic text-slate-400">Aucune description renseignée.</p>
            @endif

            <dl class="grid grid-cols-2 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-3">
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Catégorie</dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $product->category?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Marque</dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $product->brand ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Créé le</dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $product->created_at?->format('d/m/Y à H:i') }}</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">
            <div class="mb-4">
                <h2 class="text-lg font-bold text-slate-900">Caractéristiques</h2>
                <p class="mt-1 text-sm text-slate-500">Informations communes à toutes les variantes.</p>
            </div>
            @if (count($productAttributes) > 0)
                <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($productAttributes as $attribute)
                        <div class="rounded-2xl bg-slate-50 px-4 py-3">
                            <dt class="text-xs font-semibold text-slate-500">{{ $attribute['name'] }}</dt>
                            <dd class="mt-1 break-words text-sm font-bold text-slate-900">
                                {{ $attribute['value'] }}@if ($attribute['unit']) <span class="font-medium text-slate-500">{{ $attribute['unit'] }}</span>@endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="rounded-2xl bg-slate-50 px-4 py-4 text-sm text-slate-500">Aucune caractéristique commune n’a été renseignée.</p>
            @endif
        </section>

        <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">
            <div class="mb-4 flex items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Photos du produit</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $generalImages->count() }} photo(s) générale(s).</p>
                </div>
            </div>
            @if ($generalImages->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                    @foreach ($generalImages as $image)
                        <figure class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                            <img src="{{ route('products.images.show', ['product' => $product->id, 'image' => $image->id]) }}" alt="{{ $image->alt_text ?: $product->name }}" class="aspect-square w-full object-cover" loading="lazy">
                            <figcaption class="flex items-center justify-between gap-2 px-3 py-2 text-xs">
                                <span class="truncate text-slate-600">{{ $image->original_filename ?: 'Photo produit' }}</span>
                                @if ($image->is_primary)
                                    <span class="shrink-0 rounded-full bg-indigo-100 px-2 py-1 font-bold text-indigo-700">Principale</span>
                                @endif
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-7 text-center">
                    <p class="text-sm font-semibold text-slate-700">Aucune photo pour le moment</p>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Les images pourront être ajoutées depuis l’espace de gestion des photos.</p>
                </div>
            @endif
        </section>

        <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Variantes et prix</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $product->variants->count() }} variante(s) enregistrée(s).</p>
                </div>
                <span class="rounded-xl bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700">{{ $store->currency_code }}</span>
            </div>

            @forelse ($product->variants as $variant)
                <article class="{{ $loop->first ? '' : 'mt-4 border-t border-slate-100 pt-4' }}">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="break-words font-bold text-slate-900">{{ $variant->label ?: 'Variante standard' }}</h3>
                                @if ($variant->is_default)
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-bold text-indigo-700">Principale</span>
                                @endif
                                @if (! $variant->is_active)
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">Inactive</span>
                                @endif
                            </div>
                            @if ($variant->sku)
                                <p class="mt-1 text-xs text-slate-500">SKU : <span class="font-semibold text-slate-700">{{ $variant->sku }}</span></p>
                            @endif
                        </div>
                        <p class="shrink-0 text-lg font-extrabold text-slate-950">{{ number_format((float) $variant->price, $decimals, ',', ' ') }} <span class="text-xs font-semibold text-slate-500">{{ $store->currency_code }}</span></p>
                    </div>

                    @php($attributes = $variantAttributes[$variant->id] ?? [])
                    @if (count($attributes) > 0)
                        <dl class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($attributes as $attribute)
                                <div class="rounded-xl bg-slate-50 px-3 py-2">
                                    <dt class="text-[11px] font-semibold text-slate-500">{{ $attribute['name'] }}</dt>
                                    <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $attribute['value'] }}@if ($attribute['unit']) <span class="font-normal text-slate-500">{{ $attribute['unit'] }}</span>@endif</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    @if ($variant->images->isNotEmpty())
                        <div class="mt-3 flex gap-2 overflow-x-auto pb-1">
                            @foreach ($variant->images as $image)
                                <figure class="w-24 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                    <img src="{{ route('products.images.show', ['product' => $product->id, 'image' => $image->id]) }}" alt="{{ $image->alt_text ?: ($variant->label ?: $product->name) }}" class="aspect-square w-full object-cover" loading="lazy">
                                    @if ($image->is_primary)
                                        <figcaption class="px-2 py-1 text-center text-[10px] font-bold text-indigo-700">Principale</figcaption>
                                    @endif
                                </figure>
                            @endforeach
                        </div>
                    @endif
                </article>
            @empty
                <p class="rounded-2xl bg-slate-50 px-4 py-4 text-sm text-slate-500">Aucune variante n’est associée à ce produit.</p>
            @endforelse
        </section>

        @if ($product->status !== 'archived')
            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-slate-900">Actions sur le produit</h2>
                <p class="mt-1 text-sm leading-5 text-slate-500">L’activation rend le produit disponible dans le catalogue opérationnel. L’archivage le retire des produits actifs sans supprimer son historique.</p>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @if ($product->status === 'draft')
                        <form method="POST" action="{{ route('products.status.update', $product) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="active">
                            <button type="submit" class="min-h-12 w-full rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-emerald-700">Activer le produit</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('products.status.update', $product) }}" onsubmit="return confirm('Archiver ce produit ? Il ne sera plus disponible parmi les produits actifs.');">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="archived">
                        <button type="submit" class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50">Archiver le produit</button>
                    </form>
                </div>
            </section>
        @else
            <section class="rounded-3xl border border-slate-200 bg-slate-50 p-5">
                <h2 class="font-bold text-slate-800">Produit archivé</h2>
                <p class="mt-1 text-sm leading-5 text-slate-600">Ce produit est conservé pour l’historique. Il ne peut pas être réactivé dans le parcours actuel.</p>
            </section>
        @endif
    </div>
@endsection
