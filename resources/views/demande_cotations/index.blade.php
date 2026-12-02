{{-- Page Index - Liste des Demandes de Cotation --}}
@extends('layouts.app')

@section('title', 'Gestion des Demandes de Cotation')
@section('page-title', 'Gestion des Demandes de Cotation')

@section('breadcrumb')
<li class="breadcrumb-item active">Demandes de Cotation</li>
@endsection

@section('content')

<div class=" app-fade-in">
    <x-stock-flux-nav module="cotation" context="list" />

    <!-- Statistiques rapides -->
    <div class="row mt-4">
        <div class="col-md-3">
            <div class="app-card text-center">
                <div class="app-card-body">
                    <i class="fas fa-file-invoice fa-2x text-primary mb-3"></i>
                    <h3 class="app-card-title">{{ ($all ?? $demandes)->count() }}</h3>
                    <p class="text-muted mb-0">Total des demandes</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="app-card text-center">
                <div class="app-card-body">
                    <i class="fas fa-spinner fa-2x text-warning mb-3"></i>
                    <h3 class="app-card-title">{{ ($all ?? $demandes)->filter(fn ($d) => $d->estOuverteAuTraitement())->count() }}</h3>
                    <p class="text-muted mb-0">En cours</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="app-card text-center">
                <div class="app-card-body">
                    <i class="fas fa-check-circle fa-2x text-success mb-3"></i>
                    <h3 class="app-card-title">{{ ($all ?? $demandes)->where('statut', 'terminée')->count() }}</h3>
                    <p class="text-muted mb-0">Terminées</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="app-card text-center">
                <div class="app-card-body">
                    <i class="fas fa-calendar-times fa-2x text-danger mb-3"></i>
                    <h3 class="app-card-title">{{ ($all ?? $demandes)->filter(fn ($d) => $d->estExpiree())->count() }}</h3>
                    <p class="text-muted mb-0">Expirées</p>
                </div>
            </div>
        </div>
    </div>
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-file-invoice me-2"></i>Liste des Demandes de Cotation
            </h2>
            <div class="app-card-actions">
                <x-export-pdf-button :route="route('demande-cotations.export.pdf')" />
                <a href="{{ route('bon-commandes.index') }}" class="app-btn app-btn-outline-primary app-btn-icon">
                    <i class="fas fa-file-invoice"></i> Bons de commande
                </a>
                @if(auth()->user()->hasPermission('demande-cotations.create') || auth()->user()->hasPermission('demande-cotasion.create'))
                <a href="{{ route('demande-cotations.create') }}" class="app-btn app-btn-primary app-btn-icon">
                    <i class="fas fa-plus"></i> Nouvelle Demande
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
                'routeName' => 'demande-cotations.index',
                'counts' => $counts ?? [],
            ])
            <table id="demandeTable" class="app-table display">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Date</th>
                        <th>Date expiration</th>
                        <th>Nb Fournisseurs</th>
                        <th>Demande achat liée</th>
                        <th>Demande d'approvisionnement</th>
                        <th>Objet de la demande</th>
                        <th>Statut</th>
                        <th>Approuvé par</th>
                        <th>Validé par</th>
                        <th style="width: 200px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($demandes as $demande)
                    <tr>
                        <td>
                            <div class="app-d-flex app-align-items-center app-gap-2">
                                <div class="item-icon">
                                    <i class="fas fa-file-invoice text-primary"></i>
                                </div>
                                <span class="app-fw-bold">{{ $demande->reference }}</span>
                                @if($demande->lignes->contains(fn ($l) => $l->article_id === null))
                                    <span class="app-badge app-badge-secondary app-badge-pill">Hors stock</span>
                                @endif
                            </div>
                        </td>
                        <td>{{ $demande->date_demande->format('d/m/Y') }}</td>
                        <td>
                            @php
                                $isExpired = $demande->estExpiree();
                                $isNearExpiry = ! $isExpired
                                    && $demande->date_expiration
                                    && $demande->date_expiration->copy()->startOfDay()->lte(now()->startOfDay()->addDays(3));
                            @endphp
                            <span class="app-badge app-badge-{{ $isExpired ? 'danger' : ($isNearExpiry ? 'warning' : 'light') }}">
                                <i class="fas fa-calendar-alt me-1"></i>
                                {{ $demande->date_expiration->format('d/m/Y') }}
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="app-badge app-badge-info app-badge-pill">
                                <i class="fas fa-truck me-1"></i>
                                {{ $demande->fournisseurs->count() }}
                            </span>
                        </td>
                        <td>
                            @if($demande->demandeAchat)
                                <a href="{{ route('demande-achats.show', $demande->demandeAchat) }}" class="app-badge app-badge-primary">
                                    {{ $demande->demandeAchat->reference }}
                                </a>
                            @else
                                <span class="app-badge app-badge-light">N/A</span>
                            @endif
                        </td>
                        <td>
                            @if($demande->demandeAchat?->demandeApprovisionnement)
                                <a href="{{ route('demande-approvisionnements.show', $demande->demandeAchat->demandeApprovisionnement) }}">
                                    {{ $demande->demandeAchat->demandeApprovisionnement->reference }}
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ \App\Support\ObjetDemande::depuisDc($demande) ?: '—' }}</td>
                        <td>
                            @php
                                $statutClass = '';
                                $statutIcon = '';
                                switch(true) {
                                    case $demande->estOuverteAuTraitement():
                                        $statutClass = 'warning';
                                        $statutIcon = 'spinner';
                                        break;
                                    case $demande->estApprouvee():
                                        $statutClass = 'info';
                                        $statutIcon = 'check-double';
                                        break;
                                    case $demande->statut === 'terminée':
                                        $statutClass = 'success';
                                        $statutIcon = 'check-circle';
                                        break;
                                    case in_array($demande->statut, ['annulée', 'rejetée'], true):
                                        $statutClass = 'danger';
                                        $statutIcon = 'ban';
                                        break;
                                    default:
                                        $statutClass = 'secondary';
                                        $statutIcon = 'question-circle';
                                }
                            @endphp
                            <span class="app-badge app-badge-{{ $statutClass }} app-badge-pill">
                                <i class="fas fa-{{ $statutIcon }} me-1"></i> 
                                {{ $demande->libelleStatut() }}
                            </span>
                        </td>
                        <td>
                            @if($demande->approuvePar)
                                <div>{{ $demande->approuvePar->nom_complet }}</div>
                                @if($demande->approuve_le)
                                    <small class="text-muted">{{ $demande->approuve_le->format('d/m/Y H:i') }}</small>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @if($demande->validePar)
                                <div>{{ $demande->validePar->nom_complet }}</div>
                                @if($demande->valide_le)
                                    <small class="text-muted">{{ $demande->valide_le->format('d/m/Y H:i') }}</small>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <div class="dropdown">
                                <button class="app-btn app-btn-secondary app-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('demande-cotations.show', $demande) }}">
                                            <i class="fas fa-eye me-2"></i>Voir les détails
                                        </a>
                                    </li>
                                    @if($demande->estOuverteAuTraitement())
                                     @if(auth()->user()->hasPermission('demande-cotations.edit') || auth()->user()->hasPermission('demande-cotasion.edit'))
                                    <li>
                                        <a class="dropdown-item" href="{{ route('demande-cotations.edit', $demande) }}">
                                            <i class="fas fa-edit me-2"></i>Modifier
                                        </a>
                                    </li>
                                    @endif
                                    @endif
                                    @if($demande->estOuverteAuTraitement() && auth()->user()->peutApprouverDemandeCotation())
                                    <li>
                                        <form action="{{ route('demande-cotations.valider', $demande) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-success" style="border: none; background: none; width: 100%; text-align: left;">
                                                <i class="fas fa-check me-2"></i>Approuver
                                            </button>
                                        </form>
                                    </li>
                                    @endif
                                    @if($demande->estApprouvee() && auth()->user()->peutValiderDemandeCotationDg())
                                    <li>
                                        <form action="{{ route('demande-cotations.terminate', $demande) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-primary" style="border: none; background: none; width: 100%; text-align: left;" onclick="return confirm('Valider cette demande et la passer à Terminé ?')">
                                                <i class="fas fa-stamp me-2"></i>Valider (DG)
                                            </button>
                                        </form>
                                    </li>
                                    @endif
                                    @if(in_array($demande->statut, ['en cours', 'validée'], true) && auth()->user()->peutApprouverDemandeCotation())
                                    <li>
                                        <form action="{{ route('demande-cotations.cancel', $demande) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-danger" style="border: none; background: none; width: 100%; text-align: left;" onclick="return confirm('Refuser cette demande de cotation ?')">
                                                <i class="fas fa-times me-2"></i>Refuser
                                            </button>
                                        </form>
                                    </li>
                                    @endif
                                    @if($demande->estOuverteAuTraitement())
                                    @if(auth()->user()->hasPermission('demande-cotasion.destroy'))
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('demande-cotations.destroy', $demande) }}" method="POST" class="delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger delete-btn" style="border: none; background: none; width: 100%; text-align: left;">
                                                <i class="fas fa-trash-alt me-2"></i>Supprimer
                                            </button>
                                        </form>
                                    </li>
                                    @endif
                                    @endif
                                    @php
                                        $peutCreerBc = auth()->user()->hasPermission('commande-bon.create') || auth()->user()->hasPermission('bon-commandes.create');
                                        $peutVoirBc = $peutCreerBc || auth()->user()->hasPermission('bon-commandes.show') || auth()->user()->hasPermission('bon-commandes.index');
                                    @endphp
                                    @foreach($demande->actionsBonCommande() as $actionBc)
                                    @if($actionBc['existant'] && $peutVoirBc)
                                    <li>
                                        <a class="dropdown-item" href="{{ $actionBc['url'] }}">
                                            <i class="fas fa-shopping-cart me-2"></i>{{ $actionBc['label'] }}
                                        </a>
                                    </li>
                                    @elseif(! $actionBc['existant'] && $peutCreerBc)
                                    <li>
                                        @if(! empty($actionBc['actif']) && ! empty($actionBc['url']))
                                        <a class="dropdown-item" href="{{ $actionBc['url'] }}">
                                            <i class="fas fa-shopping-cart me-2"></i>{{ $actionBc['label'] }}
                                        </a>
                                        @else
                                        <span class="dropdown-item text-muted"
                                              style="opacity: 0.55; cursor: not-allowed;"
                                              title="{{ $actionBc['raison'] ?? 'Conditions non remplies pour créer le bon de commande.' }}">
                                            <i class="fas fa-shopping-cart me-2"></i>{{ $actionBc['label'] }}
                                        </span>
                                        @endif
                                    </li>
                                    @endif
                                    @endforeach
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
        $('#demandeTable').DataTable({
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
            
            if (confirm('Êtes-vous sûr de vouloir supprimer cette demande de cotation ?')) {
                $(this).closest('form').submit();
            }
        });
    });
</script>
@endpush
@endsection