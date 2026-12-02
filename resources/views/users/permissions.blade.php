@extends('layouts.app')

@section('title', 'Permissions individuelles')
@section('page-title', 'Permissions individuelles')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('users.index') }}">Utilisateurs</a></li>
<li class="breadcrumb-item active">{{ $user->nom_complet }}</li>
@endsection

@section('content')
<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-user-lock me-2"></i>{{ $user->nom_complet }}
                <span class="app-badge app-badge-info app-badge-pill ms-2">Rôle : {{ ucfirst($user->role) }}</span>
            </h2>
            <div class="app-card-actions">
                <a href="{{ route('users.index') }}" class="app-btn app-btn-secondary">Retour</a>
            </div>
        </div>

        <div class="app-card-body">
            @if(session('success'))
            <div class="app-alert app-alert-success">
                <div class="app-alert-icon"><i class="fas fa-check-circle"></i></div>
                <div class="app-alert-content"><div class="app-alert-text">{{ session('success') }}</div></div>
                <button type="button" class="app-alert-close" onclick="this.parentElement.style.display='none';"><i class="fas fa-times"></i></button>
            </div>
            @endif

            @if($user->role === 'admin')
            <div class="app-alert app-alert-info">
                <div class="app-alert-icon"><i class="fas fa-info-circle"></i></div>
                <div class="app-alert-content"><div class="app-alert-text">
                    Cet utilisateur est <strong>administrateur</strong> : il dispose de tous les droits, les permissions individuelles n'ont pas d'effet.
                </div></div>
            </div>
            @endif

            <div class="app-alert app-alert-info">
                <div class="app-alert-icon"><i class="fas fa-lightbulb"></i></div>
                <div class="app-alert-content"><div class="app-alert-text">
                    Les permissions <strong>héritées du rôle</strong> sont cochées et verrouillées (badge « rôle »).
                    Cochez ci-dessous les droits <strong>supplémentaires</strong> pour cet utilisateur.
                </div></div>
            </div>

            <div class="app-d-flex app-gap-2 mb-3" style="flex-wrap:wrap;">
                <span class="app-badge app-badge-secondary app-badge-pill">Héritées du rôle : {{ count($rolePermissions) }}</span>
                <span class="app-badge app-badge-success app-badge-pill">Supplémentaires : {{ count($individual) }}</span>
            </div>

            <form action="{{ route('users.permissions.update', $user->id) }}" method="POST">
                @csrf @method('PUT')

                @include('partials.permissions-tree', [
                    'permissionTree' => $permissionTree,
                    'assignedIds' => $individual,
                    'inputName' => 'permissions[]',
                    'valueField' => 'name',
                    'inheritedNames' => $rolePermissions,
                ])

                <div class="app-d-flex app-gap-2 mt-3" style="position:sticky;bottom:0;background:#fff;padding:1rem 0;">
                    <button type="submit" class="app-btn app-btn-primary app-btn-icon"><i class="fas fa-save"></i> Enregistrer les permissions</button>
                    <a href="{{ route('users.index') }}" class="app-btn app-btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
