@extends('layouts.app')

@section('content')
<div class="edit-container">

    <!-- Messages de succès -->
    @if (session('success'))
    <div>
        {{ session('success') }}
    </div>
    @endif

    <!-- Carte formulaire -->
    <div class="card">
        <!-- En-tête -->
        <div class="dashboard-header">
            <div>
                <h1>Modifier mon profil</h1>
                <p class="substitle">
                    Mettez à jour vos informations personnelles
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('client.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <!-- Nom -->
            <div class="form-group">
                <label for="firstname">
                    Nom
                </label>
                <input
                    type="text"
                    id="firstname"
                    name="firstname"
                    value="{{ old('firstname', $user->firstname) }}"
                    required>
                @error('firstname')
                <p>{{ $message }}</p>
                @enderror
            </div>

            <!-- Prénom -->
            <div class="form-group">
                <label for="lastname">
                    Prénom
                </label>
                <input
                    type="text"
                    id="lastname"
                    name="lastname"
                    value="{{ old('lastname', $user->lastname) }}"
                    required>
                @error('lastname')
                <p>{{ $message }}</p>
                @enderror
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email">
                    Adresse email
                </label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email', $user->email) }}"
                    required>
                @error('email')
                <p>{{ $message }}</p>
                @enderror
            </div>

            <!-- Téléphone -->
            <div class="form-group">
                <label for="phone">
                    Téléphone
                </label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="{{ old('phone', $user->phone) }}"
                    maxlength="20">
                @error('phone')
                <p>{{ $message }}</p>
                @enderror
            </div>

            <!-- Photo de profil -->
            <div class="form-group">
                <label for="imgProfil">Photo de profil</label>
                <input type="file" id="imgProfil" name="imgProfil" accept="image/jpeg,image/png,image/webp">
                @error('imgProfil')
                <p>{{ $message }}</p>
                @enderror
            </div>

            <!-- Adresse de livraison -->
            <div class="form-group">
                <label for="address_line">Adresse de livraison</label>
                <input type="text" id="address_line" name="address_line"
                    value="{{ old('address_line', $user->client->address_line ?? '') }}" maxlength="255">
            </div>

            <div class="form-group">
                <label for="city">Ville</label>
                <input type="text" id="city" name="city"
                    value="{{ old('city', $user->client->city ?? '') }}" maxlength="100">
            </div>

            <div class="form-group">
                <label for="postal_code">Code postal</label>
                <input type="text" id="postal_code" name="postal_code"
                    value="{{ old('postal_code', $user->client->postal_code ?? '') }}" maxlength="20">
            </div>

            <!-- Actions -->
            <div class="form-actions">

                <a href="{{ url()->previous() }}" class="btn btn-secondary">
                    Annuler
                </a>

                <button
                    type="submit" class="btn btn-primary">
                    Enregistrer
                </button>

            </div>
        </form>

    </div>

</div>
@endsection
