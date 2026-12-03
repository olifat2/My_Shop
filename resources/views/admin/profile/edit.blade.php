@extends('layouts.auth-admin.app')

@section('content')
<div class="admin-container">
    <div class="dashboard-header">
        <div>
            <h1>Modifier mon profil</h1>
        </div>
    </div>

    <div class="form-product-container">
        <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="form-product">
            @csrf
            @method('PUT')

            <div class="item-product">
                <label for="firstname">Prénom</label>
                <input type="text" id="firstname" name="firstname" value="{{ old('firstname', $admin->firstname) }}" required>
                @error('firstname')<span>{{ $message }}</span>@enderror
            </div>

            <div class="item-product">
                <label for="lastname">Nom</label>
                <input type="text" id="lastname" name="lastname" value="{{ old('lastname', $admin->lastname) }}" required>
                @error('lastname')<span>{{ $message }}</span>@enderror
            </div>

            <div class="item-product">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $admin->email) }}" required>
                @error('email')<span>{{ $message }}</span>@enderror
            </div>

            <div class="item-product">
                <label for="phone">Téléphone</label>
                <input type="tel" id="phone" name="phone" value="{{ old('phone', $admin->phone) }}" maxlength="20">
                @error('phone')<span>{{ $message }}</span>@enderror
            </div>

            <div class="item-product">
                <label for="imgProfil">Photo de profil</label>
                <input type="file" id="imgProfil" name="imgProfil" accept="image/jpeg,image/png,image/webp">
                @error('imgProfil')<span>{{ $message }}</span>@enderror
            </div>

            <div class="header-actions-dash">
                <a href="{{ route('admin.profile.show') }}" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
@endsection
