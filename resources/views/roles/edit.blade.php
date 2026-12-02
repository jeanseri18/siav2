@extends('layouts.app')

@section('title', 'Modifier le rôle')
@section('page-title', 'Modifier le rôle')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Rôles</a></li>
<li class="breadcrumb-item active">{{ $role->label ?: $role->name }}</li>
@endsection

@section('content')
<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title"><i class="fas fa-edit me-2"></i>Modifier « {{ $role->label ?: $role->name }} »</h2>
        </div>
        <div class="app-card-body">
            @if($errors->any())
            <div class="app-alert app-alert-danger">
                <div class="app-alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="app-alert-content"><div class="app-alert-text">{{ $errors->first() }}</div></div>
            </div>
            @endif

            <form action="{{ route('roles.update', $role->name) }}" method="POST">
                @csrf @method('PUT')
                <div class="mb-3">
                    <label class="form-label">Nom du rôle <span class="text-danger">*</span></label>
                    <input type="text" name="label" class="form-control" value="{{ old('label', $role->label) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Clé technique</label>
                    <input type="text" class="form-control" value="{{ $role->name }}" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2">{{ old('description', $role->description) }}</textarea>
                </div>
                <div class="app-d-flex app-gap-2">
                    <button type="submit" class="app-btn app-btn-primary app-btn-icon"><i class="fas fa-save"></i> Enregistrer</button>
                    <a href="{{ route('roles.show', $role->name) }}" class="app-btn app-btn-secondary">Gérer les permissions</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
