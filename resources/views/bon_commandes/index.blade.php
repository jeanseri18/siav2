{{-- Page Index - Liste des Bons de Commande --}}
@extends('layouts.app')

@section('title', 'Gestion des Bons de Commande')
@section('page-title', 'Gestion des Bons de Commande')

@section('breadcrumb')
<li class="breadcrumb-item active">Bons de Commande</li>
@endsection

@section('content')

<div class=" app-fade-in">
    <x-stock-flux-nav module="bon_commande" context="list" />

    <!-- Statistiques rapides -->
    <div class="row mt-4">
        <div class="col-md-3">
            <div class="app-card text-center">
                <div class="app-card-body">
                    <i class="fas fa-file-invoice fa-2x text-primary mb-3"></i>
                    <h3 class="app-card-title">{{ ($all ?? $bonCommandes)->count() }}</h3>
                    <p class="text-muted mb-0">Total des bons</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="app-card text-center">
                <div class="app-card-body">
                    <i class="fas fa-clock fa-2x text-warning mb-3"></i>
                    <h3 class="app-card-title">{{ ($all ?? $bonCommandes)->where('statut', 'en attente')->count() }}</h3>
                    <p class="text-muted mb-0">En attente</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="app-card text-center">
                <div class="app-card-body">
                    <i class="fas fa-check-circle fa-2x text-info mb-3"></i>
                    <h3 class="app-card-title">{{ ($all ?? $bonCommandes)->where('statut', 'confirmée')->count() }}</h3>
                    <p class="text-muted mb-0">Confirmées</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="app-card text-center">
                <div class="app-card-body">
                    <i class="fas fa-truck fa-2x text-success mb-3"></i>
                    <h3 class="app-card-title">{{ ($all ?? $bonCommandes)->where('statut', 'livrée')->count() }}</h3>
                    <p class="text-muted mb-0">Livrées</p>
                </div>
            </div>
        </div>
    </div>
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-file-invoice me-2"></i>Liste des Bons de Commande
            </h2>
            <div class="app-card-actions">
                <x-export-pdf-button :route="route('bon-commandes.export.pdf')" />
                @if(auth()->user()->hasPermission('demande-cotations.show'))
                <a href="{{ route('demande-cotations.index') }}" class="app-btn app-btn-outline-primary app-btn-icon">
                    <i class="fas fa-calculator"></i> Cotations
                </a>
                @endif
                @if(auth()->user()->hasPermission('bon-commandes.create'))
                <a href="{{ route('bon-commandes.create') }}" class="app-btn app-btn-primary app-btn-icon">
                    <i class="fas fa-plus"></i> Nouveau Bon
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
            @include('partials.stock-statut-tabs', [
                'ongletCourant' => $onglet ?? 'en_cours',
                'routeName' => 'bon-commandes.index',
                'counts' => $counts ?? [],
            ])
            <table id="bonCommandeTable" class="app-table display">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Objet de la demande</th>
                        <th>Projet</th>
                        <th>Date</th>
                        <th>Fournisseur</th>
                        <th>Créé par</th>
                        <th>Montant HT</th>
                        <th>Taux TVA</th>
                        <th>Montant TVA</th>
                        <th>Montant total</th>
                        <th>Mode de règlement</th>
                        <th>Condition de paiement</th>
                        <th>Statut</th>
                        <th style="width: 200px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bonCommandes as $bonCommande)
                    <tr>
                        <td>
                            <div class="app-d-flex app-align-items-center app-gap-2">
                                <div class="item-icon">
                                    <i class="fas fa-file-invoice text-primary"></i>
                                </div>
                                <a href="{{ route('bon-commandes.show', $bonCommande) }}" class="app-fw-bold text-decoration-none">{{ $bonCommande->reference }}</a>
                            </div>
                        </td>
                        <td>{{ \App\Support\ObjetDemande::depuisBc($bonCommande) ?: '—' }}</td>
                        <td>
                            @php
                                $libelleProjet = \App\Support\ImputationProjet::depuisBc($bonCommande);
                            @endphp
                            @if($libelleProjet !== '—')
                                <div class="app-d-flex app-align-items-center app-gap-2">
                                    <div class="item-icon">
                                        <i class="fas fa-project-diagram text-info"></i>
                                    </div>
                                    <span>{{ $libelleProjet }}</span>
                                </div>
                            @else
                                <span class="app-badge app-badge-light">N/A</span>
                            @endif
                        </td>
                        <td>{{ $bonCommande->date_commande->format('d/m/Y') }}</td>
                        <td>
                            <div class="app-d-flex app-align-items-center app-gap-2">
                                <div class="item-icon">
                                    <i class="fas fa-building text-info"></i>
                                </div>
                                <span>{{ $bonCommande->fournisseur ? $bonCommande->fournisseur->nom_raison_sociale : 'N/A' }}</span>
                            </div>
                        </td>
                        @php
                            $tauxTva = (float) ($tauxTvaParFournisseur[(string) $bonCommande->fournisseur_id] ?? 0);
                            $montantHt = (float) $bonCommande->montant_total;
                            $montantTva = $montantHt * $tauxTva / 100;
                            $montantTtc = $montantHt + $montantTva;
                            $createur = trim(($bonCommande->user->prenom ?? '').' '.($bonCommande->user->nom ?? ''));
                            $modeReglement = $bonCommande->fournisseur?->mode_paiement ?: ($bonCommande->mode_reglement ?: '—');
                            $conditionPaiement = $bonCommande->fournisseur?->delai_paiement ?: ($bonCommande->conditions_paiement ?: '—');
                        @endphp
                        <td>{{ $createur !== '' ? $createur : '—' }}</td>
                        <td class="app-fw-bold">{{ number_format($montantHt, 0, ',', ' ') }} FCFA</td>
                        <td>{{ rtrim(rtrim(number_format($tauxTva, 2, ',', ' '), '0'), ',') }} %</td>
                        <td>{{ number_format($montantTva, 0, ',', ' ') }} FCFA</td>
                        <td class="app-fw-bold text-success">{{ number_format($montantTtc, 0, ',', ' ') }} FCFA</td>
                        <td>{{ $modeReglement }}</td>
                        <td>{{ $conditionPaiement }}</td>
                        <td>
                            @php
                                $statutClass = '';
                                $statutIcon = '';
                                switch($bonCommande->statut) {
                                    case 'en attente':
                                        $statutClass = 'warning';
                                        $statutIcon = 'clock';
                                        break;
                                    case 'confirmée':
                                        $statutClass = 'info';
                                        $statutIcon = 'check-circle';
                                        break;
                                    case 'livrée':
                                        $statutClass = 'success';
                                        $statutIcon = 'truck';
                                        break;
                                    case 'annulée':
                                        $statutClass = 'danger';
                                        $statutIcon = 'times-circle';
                                        break;
                                    default:
                                        $statutClass = 'secondary';
                                        $statutIcon = 'question-circle';
                                }
                            @endphp
                            <span class="app-badge app-badge-{{ $statutClass }} app-badge-pill">
                                <i class="fas fa-{{ $statutIcon }} me-1"></i> 
                                {{ $bonCommande->validee_dg_at && ! in_array($bonCommande->statut, ['livrée', 'reçu', 'annulée', 'rejetée'], true) ? 'Validée DG' : ucfirst($bonCommande->statut) }}
                            </span>
                        </td>
                        <td>
                            <div class="dropdown">
                                <button class="app-btn app-btn-secondary app-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('bon-commandes.show', $bonCommande) }}">
                                            <i class="fas fa-eye me-2"></i>Voir les détails
                                        </a>
                                    </li>
                                    @if($bonCommande->statut == 'en attente')
                                    @if(auth()->user()->hasPermission('bon-commandes.edit'))
                                    <li>
                                        <a class="dropdown-item" href="{{ route('bon-commandes.edit', $bonCommande) }}">
                                            <i class="fas fa-edit me-2"></i>Modifier
                                        </a>
                                    </li>
                                    @endif
                                    @if(auth()->user()->peutApprouverBonCommande())
                                    <li>
                                        <form action="{{ route('bon-commandes.confirm', $bonCommande) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-success" style="border: none; background: none; width: 100%; text-align: left;" onclick="return confirm('Approuver ce bon de commande (visa RAF) ?')">
                                                <i class="fas fa-check me-2"></i>Approuver (RAF)
                                            </button>
                                        </form>
                                    </li>
                                    @endif
                                    @if(auth()->user()->hasPermission('bon-commandes.destroy'))
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('bon-commandes.destroy', $bonCommande) }}" method="POST" class="delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger delete-btn" style="border: none; background: none; width: 100%; text-align: left;">
                                                <i class="fas fa-trash-alt me-2"></i>Supprimer
                                            </button>
                                        </form>
                                    </li>
                                    @endif
                                    @endif
                                    @if($bonCommande->statut === 'confirmée' && $bonCommande->validee_dg_at === null && auth()->user()->peutValiderBonCommandeDg())
                                    <li>
                                        <form action="{{ route('bon-commandes.valider-dg', $bonCommande) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-primary" style="border: none; background: none; width: 100%; text-align: left;" onclick="return confirm('Valider cette confirmation et passer le bon à Terminé ?')">
                                                <i class="fas fa-stamp me-2"></i>Valider (DG)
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
        $('#bonCommandeTable').DataTable({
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
            },
            order: [[1, 'desc']] // Trier par date décroissante
        });
        
        // Amélioration visuelle des boutons DataTables
        $('.dt-buttons .dt-button').addClass('app-btn app-btn-outline-primary app-btn-sm me-2');
        
        // Confirmation de suppression
        $('.delete-btn').click(function(e) {
            e.preventDefault();
            
            if (confirm('Êtes-vous sûr de vouloir supprimer ce bon de commande ?')) {
                $(this).closest('form').submit();
            }
        });
    });
</script>
@endpush
@endsection