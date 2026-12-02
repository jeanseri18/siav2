@extends('layouts.app')

@section('title', 'Rôles & Permissions')
@section('page-title', 'Rôles & Permissions')

@section('breadcrumb')
<li class="breadcrumb-item active">Rôles</li>
@endsection

@section('content')
<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-user-shield me-2"></i>Gestion des rôles
            </h2>
            <div class="app-card-actions">
                <a href="{{ route('permissions.index') }}" class="app-btn app-btn-outline-primary app-btn-icon">
                    <i class="fas fa-key"></i> Permissions
                </a>
                <a href="{{ route('roles.create') }}" class="app-btn app-btn-primary app-btn-icon">
                    <i class="fas fa-plus"></i> Nouveau rôle
                </a>
            </div>
        </div>

        @if(session('success'))
        <div class="app-alert app-alert-success">
            <div class="app-alert-icon"><i class="fas fa-check-circle"></i></div>
            <div class="app-alert-content"><div class="app-alert-text">{{ session('success') }}</div></div>
            <button type="button" class="app-alert-close" onclick="this.parentElement.style.display='none';"><i class="fas fa-times"></i></button>
        </div>
        @endif

        @if($errors->any())
        <div class="app-alert app-alert-danger">
            <div class="app-alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="app-alert-content"><div class="app-alert-text">{{ $errors->first() }}</div></div>
        </div>
        @endif

        <div class="app-card-body app-table-responsive">
            <table class="app-table display">
                <thead>
                    <tr>
                        <th>Rôle</th>
                        <th>Clé technique</th>
                        <th>Permissions</th>
                        <th>Utilisateurs</th>
                        <th style="width: 220px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roles as $role)
                    <tr>
                        <td>
                            <div class="app-d-flex app-align-items-center app-gap-2">
                                <i class="fas fa-user-tag text-primary"></i>
                                <span>{{ $role->label ?: $role->name }}</span>
                                @if($role->is_system)
                                <span class="app-badge app-badge-secondary app-badge-pill">Système</span>
                                @endif
                            </div>
                            @if($role->description)
                            <small class="text-muted d-block">{{ $role->description }}</small>
                            @endif
                        </td>
                        <td><code>{{ $role->name }}</code></td>
                        <td>
                            <span class="app-badge app-badge-info app-badge-pill">
                                {{ $role->permissions_count }} permission(s)
                            </span>
                        </td>
                        <td>
                            <span class="app-badge app-badge-primary app-badge-pill">
                                {{ $usersByRole[$role->name] ?? 0 }} utilisateur(s)
                            </span>
                        </td>
                        <td>
                            <div class="dropdown">
                                <button class="app-btn app-btn-secondary app-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">Actions</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('roles.show', $role->name) }}">
                                            <i class="fas fa-sliders-h me-2 text-primary"></i>Gérer les permissions
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('roles.edit', $role->name) }}">
                                            <i class="fas fa-edit me-2"></i>Modifier
                                        </a>
                                    </li>
                                    @unless($role->is_system)
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('roles.destroy', $role->name) }}" method="POST" onsubmit="return confirm('Supprimer ce rôle ?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger" style="border:none;background:none;width:100%;text-align:left;">
                                                <i class="fas fa-trash-alt me-2"></i>Supprimer
                                            </button>
                                        </form>
                                    </li>
                                    @endunless
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
