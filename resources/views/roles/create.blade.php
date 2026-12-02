@extends('layouts.app')

@section('title', 'Nouveau rôle')
@section('page-title', 'Nouveau rôle')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Rôles</a></li>
<li class="breadcrumb-item active">Nouveau</li>
@endsection

@section('content')
<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title"><i class="fas fa-plus me-2"></i>Créer un rôle</h2>
        </div>
        <div class="app-card-body">
            @if($errors->any())
            <div class="app-alert app-alert-danger">
                <div class="app-alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="app-alert-content"><div class="app-alert-text">{{ $errors->first() }}</div></div>
            </div>
            @endif

            <form action="{{ route('roles.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Nom du rôle <span class="text-danger">*</span></label>
                    <input type="text" name="label" class="form-control" value="{{ old('label') }}" placeholder="Ex : Responsable achats" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Clé technique</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="Ex : responsable_achats (généré automatiquement si vide)">
                    <small class="text-muted">Minuscules, chiffres et underscores uniquement. Non modifiable ensuite.</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Description du rôle (facultatif)">{{ old('description') }}</textarea>
                </div>
                <div class="app-d-flex app-gap-2">
                    <button type="submit" class="app-btn app-btn-primary app-btn-icon"><i class="fas fa-save"></i> Créer et configurer</button>
                    <a href="{{ route('roles.index') }}" class="app-btn app-btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
