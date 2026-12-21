@extends('layouts.app')

@section('title', 'Ajouter un produit')

@section('content')
    <div class="mb-5">
        <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-800">← Retour à l’accueil</a>
        <p class="mt-4 text-xs font-bold uppercase tracking-[0.18em] text-indigo-600">Catalogue</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Ajouter un produit</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Renseignez les informations principales, puis ajoutez une ou plusieurs variantes.</p>
    </div>

    @if (session('status'))
        <div role="status" class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm leading-6 text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-bold">Le formulaire contient des erreurs.</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('products.store') }}" id="product-creation-form" class="space-y-5">
        @csrf

        <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">
            <div class="mb-5">
                <h2 class="text-lg font-bold">Informations générales</h2>
                <p class="mt-1 text-sm text-slate-500">Les informations identifiant le produit.</p>
            </div>

            <div class="space-y-4">
                <div>
                    <label for="store_category_id" class="mb-2 block text-sm font-semibold">Catégorie <span class="text-red-600">*</span></label>
                    <select id="store_category_id" name="store_category_id" required class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3 text-base outline-none transition focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100">
                        <option value="">Chargement des catégories…</option>
                    </select>
                    <p id="category-help" class="mt-2 text-xs leading-5 text-slate-500">Choisissez la catégorie qui correspond le mieux au produit.</p>
                    @error('store_category_id') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold">Nom du produit <span class="text-red-600">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="200" required autocomplete="off" class="min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base outline-none transition focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100" placeholder="Ex. Shampooing hydratant">
                    @error('name') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="brand" class="mb-2 block text-sm font-semibold">Marque <span class="font-normal text-slate-400">(facultatif)</span></label>
                    <input id="brand" name="brand" type="text" value="{{ old('brand') }}" maxlength="150" class="min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base outline-none transition focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100" placeholder="Nom de la marque">
                    @error('brand') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="description" class="mb-2 block text-sm font-semibold">Description <span class="font-normal text-slate-400">(facultatif)</span></label>
                    <textarea id="description" name="description" rows="3" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-base outline-none transition focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100" placeholder="Informations utiles sur le produit…">{{ old('description') }}</textarea>
                    @error('description') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">
            <div class="mb-4">
                <h2 class="text-lg font-bold">Caractéristiques du produit</h2>
                <p class="mt-1 text-sm leading-5 text-slate-500">Ces champs dépendent de la catégorie choisie.</p>
            </div>
            <div id="product-attributes" class="space-y-4">
                <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">Sélectionnez une catégorie pour afficher ses caractéristiques.</p>
            </div>
            @error('attributes') <p class="mt-3 text-sm text-red-700">{{ $message }}</p> @enderror
        </section>

        <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">
            <div class="mb-4">
                <h2 class="text-lg font-bold">Variantes et prix</h2>
                <p class="mt-1 text-sm leading-5 text-slate-500">Une variante représente une déclinaison vendable du produit. Une première variante est proposée automatiquement.</p>
            </div>
            <div id="variants-container" class="space-y-4">
                <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">Les champs de variante apparaîtront après le choix d’une catégorie.</p>
            </div>
            <button type="button" id="add-variant" disabled class="mt-4 min-h-11 w-full rounded-xl border border-indigo-200 px-4 py-2.5 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50 disabled:cursor-not-allowed disabled:opacity-40">
                + Ajouter une variante
            </button>
            @error('variants') <p class="mt-3 text-sm text-red-700">{{ $message }}</p> @enderror
        </section>

        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-900">
            Le produit sera enregistré en <strong>brouillon</strong>. Vous pourrez compléter les informations requises avant son activation.
            <span class="mt-1 block text-xs text-amber-800">Devise de la boutique : {{ $store->currency_code }}.</span>
        </div>

        <div class="sticky bottom-0 -mx-4 border-t border-slate-200 bg-slate-100/95 px-4 py-3 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0 sm:backdrop-blur-0">
            <button type="submit" id="save-product" class="min-h-13 w-full rounded-2xl bg-indigo-600 px-5 py-3 text-base font-bold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                Enregistrer le brouillon
            </button>
            <p id="form-status" role="status" aria-live="polite" class="mt-2 text-center text-xs text-slate-500"></p>
        </div>
    </form>

    <script>
        window.myShopProductForm = @js([
            'categoriesUrl' => route('products.create.categories'),
            'schemaUrlTemplate' => route('products.create.schema', ['category' => '__CATEGORY__']),
            'currencyCode' => $store->currency_code,
            'oldInput' => [
                'store_category_id' => old('store_category_id'),
                'attributes' => old('attributes', []),
                'variants' => old('variants', []),
            ],
        ]);
    </script>
@endsection
