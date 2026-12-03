@extends('layouts.auth-admin.app')

@section('content')
<div class="admin-container">
    <div class="dashboard-header">
        <div>
            <h1>Mon profil administrateur</h1>
            <p class="subtitle">Informations personnelles du compte administrateur</p>
        </div>
        <div class="header-actions-dash">
            <a href="{{ route('admin.profile.edit') }}" class="btn btn-primary">Modifier</a>
        </div>
    </div>

    @if(session('success'))
    <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div class="form-product-container">
        <p><strong>Prénom :</strong> {{ $admin->firstname }}</p>
        <p><strong>Nom :</strong> {{ $admin->lastname }}</p>
        <p><strong>Email :</strong> {{ $admin->email }}</p>
        <p><strong>Téléphone :</strong> {{ $admin->phone ?: 'Non renseigné' }}</p>
        @if($admin->imgProfil)
        <img src="{{ asset('storage/'.$admin->imgProfil) }}" alt="Photo de profil" style="max-width:120px">
        @endif
    </div>
</div>
@endsection
