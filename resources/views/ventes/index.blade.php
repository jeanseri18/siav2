{{-- Page Index - Liste des Ventes --}}
@extends('layouts.app')

@section('title', 'Gestion des Ventes')
@section('page-title', 'Gestion des Ventes')

@section('breadcrumb')
<li class="breadcrumb-item active">Ventes</li>
@endsection

@section('content')

<div class="container app-fade-in">
    <div class="app-card">
        <div class="app-card-header"> 
            <h2 class="app-card-title">
                <i class="fas fa-shopping-cart me-2"></i>Liste des Ventes
            </h2>
            <div class="app-card-actions">
                <x-export-pdf-button :route="route('ventes.export.pdf')" />
                @if(auth()->user()->hasPermission('ventes.devis.show'))
                <a href="{{ route('devis.index') }}" class="app-btn app-btn-secondary app-btn-icon">
                    <i class="fas fa-file-alt"></i> Devis
                </a>
                @endif
                @if(auth()->user()->hasPermission('ventes.create'))
                <a href="{{ route('ventes.create') }}" class="app-btn app-btn-primary app-btn-icon">
                    <i class="fas fa-plus"></i> Nouvelle Vente
                </a>
                @endif
                @if(auth()->user()->hasPermission('ventes.report.form'))
                <a href="{{ route('ventes.report.form') }}" class="app-btn app-btn-info app-btn-icon">
                    <i class="fas fa-chart-bar"></i> Rapport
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
                'routeName' => 'ventes.index',
                'counts' => $counts ?? [],
                'showFactures' => true,
            ])
            <table id="ventesTable" class="app-table display">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Numéro Client</th>
                        <th>Nom Client</th>
                        <th>Date</th>
                        <th>Articles</th>
                        <th class="col-montant">Total HT</th>
                        <th class="col-montant">TVA (18%)</th>
                        <th class="col-montant">Total TTC</th>
                        <th>Statut</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($ventes as $vente)
                    <tr>
                        <td class="text-nowrap">
                            <a href="{{ route('ventes.show', $vente) }}" class="app-badge app-badge-light text-decoration-none">
                                @if(($onglet ?? '') === 'factures' && $vente->facture_numero)
                                    {{ $vente->facture_numero }}
                                @else
                                    VTE-{{ str_pad($vente->id, 5, '0', STR_PAD_LEFT) }}
                                @endif
                            </a>
                        </td>
                        <td>{{ $vente->numero_client ?? 'N/A' }}</td>
                        <td>{{ $vente->nom_client ?? $vente->client->nom ?? 'N/A' }}</td>
                        <td>{{ $vente->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach($vente->articles as $article)
                                    <span class="badge badge-light" title="{{ $article->nom }} - Qté: {{ $article->pivot->quantite }} - Prix HT: {{ number_format($article->pivot->prix_unitaire, 0, ',', ' ') }} FCFA">
                                        {{ $article->nom }} ({{ $article->pivot->quantite }})
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="col-montant">{{ number_format($vente->total_ht ?? 0, 0, ',', ' ') }}&nbsp;FCFA</td>
                        <td class="col-montant">{{ number_format($vente->tva ?? 0, 0, ',', ' ') }}&nbsp;FCFA</td>
                        <td class="col-montant app-fw-bold text-success">
                            <i class="fas fa-coins me-1"></i>
                            {{ number_format($vente->total_ttc ?? $vente->total ?? 0, 0, ',', ' ') }}&nbsp;FCFA
                        </td>
                        <td>
                            @php
                                $statutClass = '';
                                $statutIcon = '';
                                switch($vente->statut) {
                                    case 'Payée':
                                        $statutClass = 'success';
                                        $statutIcon = 'check-circle';
                                        break;
                                    case 'En attente':
                                        $statutClass = 'warning';
                                        $statutIcon = 'clock';
                                        break;
                                    case 'Annulée':
                                    case 'Refusée':
                                        $statutClass = 'danger';
                                        $statutIcon = 'times-circle';
                                        break;
                                    default:
                                        $statutClass = 'secondary';
                                        $statutIcon = 'question-circle';
                                }
                            @endphp
                            @php
                                $libelleStatut = match ($vente->statut) {
                                    'En attente' => 'En cours',
                                    'Payée' => 'Terminé',
                                    'Refusée' => 'Refusé',
                                    default => $vente->statut,
                                };
                            @endphp
                            <span class="app-badge app-badge-{{ $statutClass }} app-badge-pill">
                                <i class="fas fa-{{ $statutIcon }} me-1"></i> {{ $libelleStatut }}
                            </span>
                        </td>
                        <td class="col-actions text-end text-nowrap">
                            <div class="dropdown d-inline-block">
                                <button class="app-btn app-btn-outline-primary app-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    Actions
                                </button>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('ventes.show', $vente) }}">
                                            <i class="fas fa-eye me-2"></i>Détails
                                        </a>
                                    </li>
                                    @if($vente->statut === 'En attente' && (auth()->user()->hasPermission('ventes.create') || auth()->user()->hasPermission('ventes.store')))
                                    <li>
                                        <a class="dropdown-item" href="{{ route('ventes.edit', $vente) }}">
                                            <i class="fas fa-edit me-2"></i>Modifier
                                        </a>
                                    </li>
                                    @endif
                                    <li>
                                        <a class="dropdown-item" href="{{ route('ventes.facture', $vente) }}" target="_blank">
                                            <i class="fas fa-file-pdf me-2"></i>Facture proforma (PDF)
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('ventes.bon-livraison-client.pdf', $vente) }}" target="_blank">
                                            <i class="fas fa-truck me-2"></i>Bon de livraison client (PDF)
                                        </a>
                                    </li>
                                    @if($vente->statut === 'Payée')
                                    <li>
                                        <a class="dropdown-item" href="{{ route('ventes.facture-vente', $vente) }}" target="_blank">
                                            <i class="fas fa-file-invoice-dollar me-2"></i>{{ $vente->facture_numero ? 'Facture de vente '.$vente->facture_numero : 'Générer la facture de vente' }}
                                        </a>
                                    </li>
                                    @endif
                                    @if($vente->statut === 'En attente')
                                        @if(auth()->user()->hasPermission('ventes.valider'))
                                        <li>
                                            <form action="{{ route('ventes.updateStatus', $vente->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="dropdown-item text-success" style="border: none; background: none;">
                                                    <i class="fas fa-check me-2"></i>Valider
                                                </button>
                                            </form>
                                        </li>
                                        <li>
                                            <form action="{{ route('ventes.refuser', $vente->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="dropdown-item text-danger" style="border: none; background: none;">
                                                    <i class="fas fa-times me-2"></i>Refuser
                                                </button>
                                            </form>
                                        </li>
                                        @endif
                                    @endif
                                    @if(auth()->user()->hasPermission('ventes.destroy'))
                                    <li>
                                        <form action="{{ route('ventes.destroy', $vente) }}" method="POST" class="delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger delete-btn" style="border: none; background: none;">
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
<style>
    #ventesTable th.col-montant,
    #ventesTable td.col-montant,
    #ventesTable th.col-actions,
    #ventesTable td.col-actions {
        white-space: nowrap;
        width: 1%;
    }
    #ventesTable th.col-actions,
    #ventesTable td.col-actions {
        text-align: right;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/v/bs5/jq-3.7.0/jszip-3.10.1/dt-2.1.8/b-3.2.0/b-colvis-3.2.0/b-html5-3.2.0/b-print-3.2.0/r-3.0.3/datatables.min.js"></script>
<script>
    $(document).ready(function () {
        // Configuration DataTable
        $('#ventesTable').DataTable({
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
            order: [[0, 'desc']],
            columnDefs: [
                { targets: [5, 6, 7], className: 'col-montant text-nowrap' },
                { targets: -1, className: 'all col-actions text-end text-nowrap', responsivePriority: 1, orderable: false }
            ]
        });
        
        // Amélioration visuelle des boutons DataTables
        $('.dt-buttons .dt-button').addClass('app-btn app-btn-outline-primary app-btn-sm me-2');
        
        // Confirmation de suppression
        $('.delete-btn').click(function(e) {
            e.preventDefault();
            
            if (confirm('Êtes-vous sûr de vouloir supprimer cette vente ?')) {
                $(this).closest('form').submit();
            }
        });
    });
</script>
@endpush
@endsection