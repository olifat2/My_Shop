@extends('layouts.auth-admin.app')

@section('title', 'Modifier le produit')

@section('content')
<div class="edit-container">
    <div class="card">
        <div class="dashboard-header">
            <div>
                <h1>Modifier le produit</h1>
                <p class="subtitle">...</p>
            </div>
        </div>

        <form action="{{ route('admin.products.update', $product->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="{{
                        $product->categorie === 'produit_capillaire'
                            ? "nom"
                            : "marque"
                    }}">
                    Nom du produit
                </label>
                <input type="text"
                    id="{{
                        $product->categorie === 'produit_capillaire'
                            ? "nom"
                            : "marque"
                    }}"
                    name="{{
                        $product->categorie === 'produit_capillaire'
                            ? "nom"
                            : "marque"
                    }}"
                    value="{{
                            $product->categorie === 'produit_capillaire'
                                ? old('nom', $product->produitCapillaire->nom)
                                : old('marque', $product->mecheExtension->style)
                    }}"
                    required>
            </div>

            <div class="form-group">
                <label for="poids">Poids (g)</label>
                <input type="number" id="poids" name="poids" value="{{ old('poids', $product->poids) }}" step="0.01" required>
            </div>

            <div class="form-group">
                <label for="prix_unitaire">Prix unitaire (F CFA)</label>
                <input type="number" id="prix_unitaire" name="prix_unitaire" value="{{ old('prix_unitaire', $product->prix_unitaire) }}" step="0.01" required>
            </div>

            <div class="form-group">
                <label for="image">Image du produit</label>
                @if($product->image)
                <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->sku ?: 'Produit' }}" style="max-width:160px">
                @endif
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
            </div>

            <div class="form-group">
                <label for="quantite">Quantité en stock</label>
                <input type="number" id="quantite" name="quantite" value="{{ old('quantite', $product->stockQuantity()) }}" required>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection
