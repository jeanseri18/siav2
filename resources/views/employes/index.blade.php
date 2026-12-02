@extends('layouts.app')

@section('title', 'Liste des Employés')
@section('page-title', 'Liste des Employés')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Accueil</a></li>
<li class="breadcrumb-item active">Employés</li>
@endsection

@section('content')

<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-users me-2"></i>Liste des Employés
            </h2>
            <div class="app-card-actions">
                @if(auth()->user()->hasPermission('employes.export.pdf'))
                <a href="{{ route('employes.export.pdf') }}" class="app-btn app-btn-outline-danger app-btn-sm" target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-file-pdf me-2"></i>Voir PDF
                </a>
                @endif
                @if(auth()->user()->hasPermission('employes.create'))
                <a href="{{ route('employes.create') }}" class="app-btn app-btn-primary app-btn-icon">
                    <i class="fas fa-plus"></i>
                    Ajouter un employé
                </a>
                @endif
            </div>
        </div>
        
        <div class="app-card-body">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Nom Complet</th>
                            <th>Email</th>
                            <th>Poste/Rôle</th>
                            <th>Téléphone</th>
                            <th>Date d'embauche</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employes as $employe)
                        <tr>
                            <td>
                                @if($employe->photo_url)
                                    <img src="{{ $employe->photo_url }}" alt="Photo" class="rounded-circle" width="40" height="40">
                                @else
                                    <div class="avatar-initials" style="width: 40px; height: 40px; font-size: 14px;">
                                        {{ strtoupper(substr($employe->prenom, 0, 1) . substr($employe->nom, 0, 1)) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-column">
                                    <span class="fw-bold">{{ $employe->prenom }} {{ $employe->nom }}</span>
                                    @if($employe->poste)
                                        <small class="text-muted">{{ $employe->poste }}</small>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $employe->email }}</td>
                            <td>
                                @php
                                    $roleLabels = [
                                        'dg' => 'DG',
                                        'chef_projet' => 'Chef de Projet',
                                        'conducteur_travaux' => 'Conducteur de Travaux',
                                        'chef_chantier' => 'Chef de Chantier',
                                        'comptable' => 'Comptable',
                                        'magasinier' => 'Magasinier',
                                        'acheteur' => 'Acheteur',
                                        'controleur_gestion' => 'Contrôleur de Gestion',
                                        'controleur_qualite' => 'Contrôleur Qualité',
                                        'responsable_technique' => 'Responsable technique',
                                        'responsable_financier' => 'Responsable financier',
                                        'secretaire' => 'Secrétaire',
                                        'chauffeur' => 'Chauffeur',
                                        'admin' => 'Administrateur'
                                    ];
                                    $roleClass = match($employe->role) {
                                        'admin', 'dg' => 'danger',
                                        'chef_projet', 'conducteur_travaux' => 'primary',
                                        'chef_chantier', 'comptable' => 'success',
                                        'magasinier', 'acheteur' => 'info',
                                        default => 'secondary'
                                    };
                                @endphp
                                <span class="badge bg-{{ $roleClass }}">
                                    {{ $roleLabels[$employe->role] ?? ucfirst($employe->role) }}
                                </span>
                            </td>
                            <td>{{ $employe->telephone ?? '-' }}</td>
                            <td>
                                @if($employe->date_embauche)
                                    {{ $employe->date_embauche->format('d/m/Y') }}
                                    <br><small class="text-muted">{{ $employe->anciennete }}</small>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $employe->status === 'actif' ? 'success' : 'danger' }}">
                                    {{ ucfirst($employe->status) }}
                                </span>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button class="app-btn app-btn-secondary app-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        @if(auth()->user()->hasPermission('employes.show'))
                                        <li>
                                            <a class="dropdown-item" href="{{ route('employes.show', $employe) }}">
                                                <i class="fas fa-eye me-2"></i>Voir les détails
                                            </a>
                                        </li>
                                        @endif
                                        @if(auth()->user()->hasPermission('employes.edit'))
                                        <li>
                                            <a class="dropdown-item" href="{{ route('employes.edit', $employe) }}">
                                                <i class="fas fa-edit me-2"></i>Modifier
                                            </a>
                                        </li>
                                        @endif
                                        @if($employe->role !== 'admin')
                                        <li><hr class="dropdown-divider"></li>
                                        @if(auth()->user()->hasPermission('employes.destroy'))
                                        <li>
                                            <form action="{{ route('employes.destroy', $employe) }}" method="POST" class="delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger delete-btn" style="border: none; background: none; width: 100%; text-align: left;">
                                                    <i class="fas fa-trash-alt me-2"></i>Supprimer
                                                </button>
                                            </form>
                                        </li>
                                        @endif
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Aucun employé trouvé.</p>
                                <a href="{{ route('employes.create') }}" class="app-btn app-btn-primary">
                                    <i class="fas fa-plus me-2"></i>Ajouter le premier employé
                                </a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($employes->hasPages())
                <div class="d-flex justify-content-center mt-4">
                    {{ $employes->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Confirmation de suppression
    document.querySelectorAll('.delete-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('Êtes-vous sûr de vouloir supprimer cet employé ?')) {
                this.closest('form').submit();
            }
        });
    });
</script>
@endpush

@endsection