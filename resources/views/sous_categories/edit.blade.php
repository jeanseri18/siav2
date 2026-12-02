@extends('layouts.app')

@section('title', 'Modifier une Sous-Catégorie')
@section('page-title', 'Modifier une Sous-Catégorie')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('sous_categories.index') }}">Sous-Catégories</a></li>
<li class="breadcrumb-item active">Modifier</li>
@endsection

@section('content')

<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-edit me-2"></i>Modifier la sous-catégorie
            </h2>
        </div>

        <div class="app-card-body">
            <form action="{{ route('sous_categories.update', $sousCategorie->id) }}" method="POST" class="app-form">
                @csrf
                @method('PUT')

                <div class="app-form-group">
                    <label for="nom" class="app-form-label">
                        <i class="fas fa-font me-2"></i>Nom de la sous-catégorie
                    </label>
                    <input type="text" name="nom" id="nom" class="app-form-control @error('nom') is-invalid @enderror"
                           value="{{ old('nom', $sousCategorie->nom) }}" required>
                    <div class="app-form-text">Modifiez le nom de la sous-catégorie</div>
                    @error('nom')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="app-form-group">
                    <label for="categorie_id" class="app-form-label">
                        <i class="fas fa-layer-group me-2"></i>Catégorie
                    </label>
                    <select name="categorie_id" id="categorie_id" class="app-form-select @error('categorie_id') is-invalid @enderror" required>
                        <option value="">-- Sélectionner une catégorie --</option>
                        @foreach($categories as $categorie)
                            <option value="{{ $categorie->id }}" @selected(old('categorie_id', $sousCategorie->categorie_id) == $categorie->id)>{{ $categorie->nom }}</option>
                        @endforeach
                    </select>
                    <div class="app-form-text">Catégorie parente de cette sous-catégorie</div>
                    @error('categorie_id')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="app-card-footer">
                    <a href="{{ route('sous_categories.index', ['categorie_id' => $sousCategorie->categorie_id]) }}" class="app-btn app-btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Annuler
                    </a>
                    <button type="submit" class="app-btn app-btn-primary">
                        <i class="fas fa-save me-2"></i>Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
