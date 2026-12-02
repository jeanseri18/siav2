@extends('layouts.app')

@section('title', 'Liste des Utilisateurs')
@section('page-title', 'Liste des Utilisateurs')

@section('breadcrumb')
<li class="breadcrumb-item active">Utilisateurs</li>
@endsection

@section('content')

<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-users me-2"></i>Liste des Utilisateurs
            </h2>
            <div class="app-card-actions">
                <x-export-pdf-button :route="route('liste.export.pdf', 'users')" />
                @if(auth()->user()->hasPermission('users.create'))
                <a href="{{ route('users.create') }}" class="app-btn app-btn-primary app-btn-icon">
                    <i class="fas fa-user-plus"></i> Ajouter un utilisateur
                </a>
                @endif
            </div>
            
        </div>

        @if(session('success'))
        <div class="app-alert app-alert-success">
            <div class="app-alert-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="app-alert-content">
                <div class="app-alert-text">{{ session('success') }}</div>
            </div>
            <button type="button" class="app-alert-close" onclick="this.parentElement.style.display='none';">
                <i class="fas fa-times"></i>
            </button>
        </div>
        @endif

        <div class="app-card-body app-table-responsive">
            <table id="Table" class="app-table display">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th style="width: 150px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                    <tr>
                        <td>
                            <div class="app-d-flex app-align-items-center app-gap-2">
                                <div class="item-icon">
                                    <i class="fas fa-user text-primary"></i>
                                </div>
                                <span>{{ $user->nom_complet }}</span>
                            </div>
                        </td>
                        <td>
                            <a href="mailto:{{ $user->email }}" class="app-btn-link">
                                <i class="fas fa-envelope me-1"></i>{{ $user->email }}
                            </a>
                        </td>
                        <td>
                            <span class="app-badge app-badge-{{ $user->role == 'admin' ? 'danger' : 'info' }} app-badge-pill">
                                <i class="fas fa-{{ $user->role == 'admin' ? 'user-shield' : 'user' }} me-1"></i> 
                                {{ ucfirst($user->role) }}
                            </span>
                        </td>
                        <td>
                            <span class="app-badge app-badge-{{ $user->status == 'actif' ? 'success' : 'secondary' }} app-badge-pill">
                                <i class="fas fa-{{ $user->status == 'actif' ? 'check-circle' : 'times-circle' }} me-1"></i> 
                                {{ ucfirst($user->status) }}
                            </span>
                        </td>
                        <td>
                            <div class="dropdown">
                                <button class="app-btn app-btn-secondary app-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    @if(auth()->user()->hasPermission('users.edit'))
                                    <li>
                                        <a class="dropdown-item" href="{{ route('users.edit', $user->id) }}">
                                            <i class="fas fa-edit me-2"></i>Modifier
                                        </a>
                                    </li>
                                    @endif
                                    @if(auth()->user()->role === 'admin')
                                    <li>
                                        <a class="dropdown-item" href="{{ route('users.permissions.edit', $user->id) }}">
                                            <i class="fas fa-user-lock me-2 text-info"></i>Permissions individuelles
                                        </a>
                                    </li>
                                    @endif
                                    @if(auth()->user()->hasPermission('users.destroy'))
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger delete-btn" style="border: none; background: none; width: 100%; text-align: left;">
                                                <i class="fas fa-trash-alt me-2"></i>Supprimer
                                            </button>
                                        </form>
                                    </li>
                                    @endif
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

@push('styles')
<link href="https://cdn.datatables.net/v/bs5/jq-3.7.0/jszip-3.10.1/dt-2.1.8/b-3.2.0/b-colvis-3.2.0/b-html5-3.2.0/b-print-3.2.0/r-3.0.3/datatables.min.css" rel="stylesheet">
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/v/bs5/jq-3.7.0/jszip-3.10.1/dt-2.1.8/b-3.2.0/b-colvis-3.2.0/b-html5-3.2.0/b-print-3.2.0/r-3.0.3/datatables.min.js"></script>
<script>
    $(document).ready(function () {
        // Configuration DataTable
        $('#Table').DataTable({
            responsive: true,
            dom: '<"dt-header"Bf>rt<"dt-footer"ip>',
            buttons: [
                {
                    extend: 'collection',
                    text: '<i class="fas fa-file-export"></i> Exporter',
                    buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
                },
                {
                    extend: 'colvis',
                    text: '<i class="fas fa-columns"></i> Colonnes'
                }
            ],
            language: {
                url: "https://cdn.datatables.net/plug-ins/1.13.6/i18n/fr-FR.json"
            }
        });
        // Amélioration visuelle des boutons DataTables
        $('.dt-buttons .dt-button').addClass('app-btn app-btn-outline-primary app-btn-sm me-2');
        
        // Confirmation de suppression
        $('.delete-btn').click(function(e) {
            e.preventDefault();
            
            if (confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')) {
                $(this).closest('form').submit();
            }
        });
    });
</script>
@endpush
@endsection