@extends('layouts.app')

@section('title', 'Permissions du rôle')
@section('page-title', 'Permissions du rôle')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Rôles</a></li>
<li class="breadcrumb-item active">{{ $role->label ?: $role->name }}</li>
@endsection

@section('content')
<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-sliders-h me-2"></i>{{ $role->label ?: $role->name }}
            </h2>
            <div class="app-card-actions">
                <a href="{{ route('roles.edit', $role->name) }}" class="app-btn app-btn-outline-primary app-btn-icon">
                    <i class="fas fa-edit"></i> Renommer
                </a>
                <a href="{{ route('roles.index') }}" class="app-btn app-btn-secondary">Retour</a>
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

            @if($role->name === 'admin')
            <div class="app-alert app-alert-info">
                <div class="app-alert-icon"><i class="fas fa-info-circle"></i></div>
                <div class="app-alert-content"><div class="app-alert-text">
                    L'administrateur dispose de <strong>tous les droits</strong> en permanence, quelles que soient les cases cochées.
                </div></div>
            </div>
            @endif

            <p class="text-muted mb-3">
                Pour afficher / masquer les menus et les cards, ouvrez
                <strong>Menus &amp; cards</strong> (à gauche), cochez uniquement ce qui doit apparaître,
                puis <strong>Enregistrer</strong> — les cases restent telles quelles (plus de re-coche auto).
                Les autres modules portent les droits métier (créer, valider, etc.).
            </p>

            <form action="{{ route('roles.permissions.sync', $role->name) }}" method="POST" id="permForm">
                @csrf @method('PUT')

                @include('partials.permissions-tree', [
                    'permissionTree' => $permissionTree,
                    'assignedIds' => $assigned,
                    'inputName' => 'permissions[]',
                    'valueField' => 'id',
                ])

                <div class="app-d-flex app-gap-2 mt-3" style="position:sticky;bottom:0;background:#fff;padding:1rem 0;">
                    <button type="submit" class="app-btn app-btn-primary app-btn-icon"><i class="fas fa-save"></i> Enregistrer les permissions</button>
                    <a href="{{ route('roles.index') }}" class="app-btn app-btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
