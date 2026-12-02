@extends('layouts.app')

@section('content')
@include('sublayouts.contrat')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Demandes de Ravitaillement</h3>
                    @if(auth()->user()->hasPermission('demandes-ravitaillement.create'))
                    <a href="{{ route('demandes-ravitaillement.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Nouvelle Demande
                    </a>
                    @endif
                </div>
                <div class="card-body">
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

                    @php
                        $onglet = $onglet ?? 'en_cours';
                        $counts = $counts ?? ['en_cours' => 0, 'livre' => 0, 'rejete' => 0];
                    @endphp
                    <ul class="nav nav-tabs mb-3">
                        <li class="nav-item">
                            <a class="nav-link {{ $onglet === 'en_cours' ? 'active' : '' }}"
                               href="{{ route('demandes-ravitaillement.index', ['onglet' => 'en_cours']) }}">
                                En cours <span class="badge bg-secondary">{{ $counts['en_cours'] }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $onglet === 'livre' ? 'active' : '' }}"
                               href="{{ route('demandes-ravitaillement.index', ['onglet' => 'livre']) }}">
                                Livré <span class="badge bg-primary">{{ $counts['livre'] }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $onglet === 'rejete' ? 'active' : '' }}"
                               href="{{ route('demandes-ravitaillement.index', ['onglet' => 'rejete']) }}">
                                Rejeté <span class="badge bg-danger">{{ $counts['rejete'] }}</span>
                            </a>
                        </li>
                    </ul>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Objet</th>
                                    <th>Contrat</th>
                                    <th>Projet</th>
                                    <th>Demandeur</th>
                                    <th>Statut</th>
                                    <th>Priorité</th>
                                    <th>Date Demande</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($demandes as $demande)
                                    <tr>
                                        <td>{{ $demande->reference }}</td>
                                        <td>{{ $demande->objet }}</td>
                                        <td>
                                            @if($demande->contrat)
                                                {{ $demande->contrat->reference ?? 'N/A' }}
                                                @if($demande->contrat->client)
                                                    <br><small class="text-muted">{{ $demande->contrat->client->nom }}</small>
                                                @endif
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>
                                            @if($demande->contrat && $demande->contrat->projet)
                                                {{ $demande->contrat->projet->nom }}
                                            @else
                                                Aucun projet
                                            @endif
                                        </td>
                                        <td>
                                            @if($demande->demandeur)
                                                {{ $demande->demandeur->name }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $statusClass = match($demande->statut) {
                                                    'en_attente' => 'warning',
                                                    'approuvee' => 'success',
                                                    'rejetee' => 'danger',
                                                    'en_cours' => 'info',
                                                    'livree' => 'primary',
                                                    'receptionnee' => 'success',
                                                    default => 'secondary'
                                                };
                                            @endphp
                                            <span class="badge bg-{{ $statusClass }}">{{ $demande->statut_label }}</span>
                                        </td>
                                        <td>
                                            @php
                                                $priorityClass = match($demande->priorite) {
                                                    'urgente' => 'danger',
                                                    'haute' => 'warning',
                                                    'normale' => 'info',
                                                    'basse' => 'secondary',
                                                    default => 'secondary'
                                                };
                                            @endphp
                                            <span class="badge bg-{{ $priorityClass }}">{{ $demande->priorite_label }}</span>
                                        </td>
                                        <td>{{ $demande->date_demande->format('d/m/Y') }}</td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" 
                                                        id="dropdownMenuButton{{ $demande->id }}" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fas fa-cog"></i> Actions
                                                </button>
                                                <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton{{ $demande->id }}">
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('demandes-ravitaillement.show', $demande->id) }}">
                                                            <i class="fas fa-eye me-2"></i> Voir
                                                        </a>
                                                    </li>
                                                    
                                                    @if($demande->statut === 'en_attente')
                                                        @if(auth()->user()->hasPermission('demandes-ravitaillement.edit'))
                                                        <li>
                                                            <a class="dropdown-item" href="{{ route('demandes-ravitaillement.edit', $demande) }}">
                                                                <i class="fas fa-edit me-2"></i> Modifier
                                                            </a>
                                                        </li>
                                                        @endif
                                                        @if(auth()->user()->hasPermission('demandes-ravitaillement.approuver'))
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form action="{{ route('demandes-ravitaillement.approuver', $demande) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item text-success" 
                                                                        onclick="return confirm('Êtes-vous sûr de vouloir approuver cette demande ?')">
                                                                    <i class="fas fa-check me-2"></i> Approuver
                                                                </button>
                                                            </form>
                                                        </li>
                                                        @endif
                                                         @if(auth()->user()->hasPermission('demandes-ravitaillement.rejeter'))
                                                        <li>
                                                            <form action="{{ route('demandes-ravitaillement.rejeter', $demande) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item text-danger" 
                                                                        onclick="return confirm('Êtes-vous sûr de vouloir rejeter cette demande ?')">
                                                                    <i class="fas fa-times me-2"></i> Rejeter
                                                                </button>
                                                            </form>
                                                        </li>
                                                        @endif
                                                        @if(auth()->user()->hasPermission('demandes-ravitaillement.destroy'))
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form action="{{ route('demandes-ravitaillement.destroy', $demande) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="dropdown-item text-danger" 
                                                                        onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette demande ?')">
                                                                    <i class="fas fa-trash me-2"></i> Supprimer
                                                                </button>
                                                            </form>
                                                        </li>
                                                        @endif
                                                    @elseif($demande->statut === 'approuvee')
                                                        @if(auth()->user()->hasPermission('demandes-ravitaillement.livrer'))
                                                        <li>
                                                            <form action="{{ route('demandes-ravitaillement.marquer-livree', $demande) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item text-primary" 
                                                                        onclick="return confirm('Êtes-vous sûr de vouloir marquer cette demande comme livrée ?')">
                                                                    <i class="fas fa-truck me-2"></i> Marquer comme livrée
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
                                    <td colspan="8" class="text-center">Aucune demande de ravitaillement trouvée</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($demandes->hasPages())
                        <div class="d-flex justify-content-center">
                            {{ $demandes->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
</script>
@endpush