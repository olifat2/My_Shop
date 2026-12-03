@extends('layouts.app')

@section('content')
<div>

    <!-- En-tête -->
    <div class="mb-8">
        <h1>Mon compte</h1>
        <p>
            Consultez et gérez vos informations personnelles
        </p>
    </div>

    <!-- Carte informations personnelles -->
    <div>
        <h2>
            Informations personnelles
        </h2>

        <div>
            <div>
                <p>Nom</p>
                <p>{{ $user->firstname }}</p>
            </div>

            <div>
                <p>Prénom</p>
                <p>{{ $user->lastname }}</p>
            </div>

            <div>
                <p>Adresse email</p>
                <p>{{ $user->email }}</p>
            </div>

            <div>
                <p>Téléphone</p>
                <p>{{ $user->phone ?: 'Non renseigné' }}</p>
            </div>

            @if($user->imgProfil)
            <div>
                <p>Photo de profil</p>
                <img src="{{ asset('storage/'.$user->imgProfil) }}" alt="Photo de profil" style="max-width:120px">
            </div>
            @endif

            <div>
                <p>Adresse de livraison</p>
                <p>{{ $user->client->address_line ?: 'Non renseignée' }}</p>
                <p>{{ trim(($user->client->city ?? '').' '.($user->client->postal_code ?? '')) ?: '' }}</p>
            </div>
        </div>

        <!-- Actions -->
        <div class="mt-6">
            <a href="{{ route('client.profile.edit') }}">
                Modifier mes informations
            </a>
        </div>
    </div>

    <!-- Carte commandes -->
    <div>
        <h2>
            Mes commandes
        </h2>

        <p>
            Consultez l’historique et le statut de vos commandes.
        </p>

        <a href="{{ route('client.orders.index') }}" class="btn btn-primary" aria-label="Voir toutes mes commandes">
            Voir toutes mes commandes
        </a>
    </div>

</div>
@endsection
