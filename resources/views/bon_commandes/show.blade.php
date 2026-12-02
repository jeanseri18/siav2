{{-- Page Show - Détails du Bon de Commande --}}
@extends('layouts.app')

@section('title', 'Bon de Commande ' . $bonCommande->reference)
@section('page-title', 'Bon de Commande ' . $bonCommande->reference)

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('bon-commandes.index') }}">Bons de Commande</a></li>
<li class="breadcrumb-item active">{{ $bonCommande->reference }}</li>
@endsection

@section('content')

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
    $modeReglement = $bonCommande->fournisseur->mode_paiement ?? $bonCommande->mode_reglement;
    $delaiSource = $bonCommande->fournisseur->delai_paiement ?? $bonCommande->delai_reglement;
    $delaiAffiche = null;
    if ($delaiSource !== null && $delaiSource !== '') {
        $delaiTexte = trim((string) $delaiSource);
        if ($delaiTexte === '0' || stripos($delaiTexte, 'comptant') !== false) {
            $delaiAffiche = 'Comptant';
        } elseif (preg_match('/jour/i', $delaiTexte)) {
            $delaiAffiche = $delaiTexte;
        } else {
            $delaiAffiche = $delaiTexte.' jours';
        }
    }
    $dapLiee = $bonCommande->demandeApprovisionnement
        ?: $bonCommande->demandeAchat?->demandeApprovisionnement
        ?: $bonCommande->demandeCotation?->demandeAchat?->demandeApprovisionnement;
    $daLiee = $bonCommande->demandeAchat ?: $bonCommande->demandeCotation?->demandeAchat;
@endphp

<div class="container-fluid app-fade-in" id="printable-content">
    <x-stock-flux-nav module="bon_commande" context="show" />
    <div class="app-card" style="background: var(--primary); color: var(--white); margin-bottom: var(--spacing-lg);">
        <div class="app-card-body">
            <h2 class="app-fw-bold app-mb-3">Détails du Bon de Commande</h2>
            <div class="app-d-flex app-gap-3 flex-wrap">
                <a href="{{ route('bon-commandes.index') }}" class="app-btn"
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-arrow-left me-2"></i>Retour à la liste
                </a>
                <a href="{{ route('bon-commandes.pdf', $bonCommande) }}" target="_blank" class="app-btn"
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-print me-2"></i>Imprimer
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Informations principales -->
        <div class="col-md-8">
            <div class="app-card app-hover-shadow">
                <div class="app-card-body">
                    <div class="row">
                        <div class="col-md-12 app-text-center app-mb-4">
                            <h3 class="app-fw-bold">BON DE COMMANDE</h3>
                            <h4 class="app-fw-medium">{{ $bonCommande->reference }}</h4>
                            <span class="app-badge app-badge-{{ $statutClass }} app-badge-pill app-badge-lg">
                                <i class="fas fa-{{ $statutIcon }} me-1"></i> {{ $bonCommande->validee_dg_at && $bonCommande->statut === 'confirmée' ? 'Validée DG' : ucfirst($bonCommande->statut) }}
                            </span>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="app-card app-mb-4">
                                <div class="app-card-header">
                                    <h3 class="app-card-title">
                                        <i class="fas fa-info-circle me-2"></i>Informations Générales
                                    </h3>
                                </div>
                                <div class="app-card-body app-table-responsive">
                                    <table class="app-table">
                                        <tr>
                                            <th style="width: 40%;">Référence</th>
                                            <td>{{ $bonCommande->reference }}</td>
                                        </tr>
                                        <tr>
                                            <th>Date de commande</th>
                                            <td>{{ $bonCommande->date_commande->format('d/m/Y') }}</td>
                                        </tr>
                                        <tr>
                                            <th>Date de livraison prévue</th>
                                            <td>{{ $bonCommande->date_livraison_prevue ? $bonCommande->date_livraison_prevue->format('d/m/Y') : 'Non spécifiée' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Objet de la demande</th>
                                            <td>{{ \App\Support\ObjetDemande::depuisBc($bonCommande) ?: '—' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Fournisseur</th>
                                            <td>{{ $bonCommande->fournisseur ? $bonCommande->fournisseur->nom_raison_sociale : 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Mode de règlement</th>
                                            <td>{{ filled($modeReglement) ? $modeReglement : 'Non renseigné' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Délai de règlement</th>
                                            <td>{{ $delaiAffiche ?: 'Non renseigné' }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="app-card app-mb-4">
                                <div class="app-card-header">
                                    <h3 class="app-card-title">
                                        <i class="fas fa-user-check me-2"></i>Validation et Suivi
                                    </h3>
                                </div>
                                <div class="app-card-body app-table-responsive">
                                    <table class="app-table">
                                        <tr>
                                            <th style="width: 40%;">Statut</th>
                                            <td>
                                                <span class="app-badge app-badge-{{ $statutClass }} app-badge-pill">
                                                    <i class="fas fa-{{ $statutIcon }} me-1"></i> {{ $bonCommande->validee_dg_at && $bonCommande->statut === 'confirmée' ? 'Validée DG' : ucfirst($bonCommande->statut) }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Créé par</th>
                                            <td>{{ $bonCommande->user ? $bonCommande->user->name : 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Approuvé par (RAF)</th>
                                            <td>
                                                @php
                                                    $nomRaf = trim(($bonCommande->approuveParRaf->prenom ?? '').' '.($bonCommande->approuveParRaf->nom ?? ''));
                                                    if ($nomRaf === '' && $bonCommande->approuveParRaf) {
                                                        $nomRaf = trim((string) ($bonCommande->approuveParRaf->name ?? ''));
                                                    }
                                                @endphp
                                                {{ $nomRaf !== '' ? $nomRaf : '—' }}
                                                @if($bonCommande->approuvee_raf_at)
                                                    <div class="small text-muted">Le {{ $bonCommande->approuvee_raf_at->format('d/m/Y H:i') }}</div>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Validé par (DG)</th>
                                            <td>
                                                @php
                                                    $nomDg = trim(($bonCommande->valideParDg->prenom ?? '').' '.($bonCommande->valideParDg->nom ?? ''));
                                                    if ($nomDg === '' && $bonCommande->valideParDg) {
                                                        $nomDg = trim((string) ($bonCommande->valideParDg->name ?? ''));
                                                    }
                                                @endphp
                                                {{ $nomDg !== '' ? $nomDg : '—' }}
                                                @if($bonCommande->validee_dg_at)
                                                    <div class="small text-muted">Le {{ $bonCommande->validee_dg_at->format('d/m/Y H:i') }}</div>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Demande d'appro liée</th>
                                            <td>
                                                @if($dapLiee)
                                                    <a href="{{ route('demande-approvisionnements.show', $dapLiee) }}" class="text-decoration-none">
                                                        {{ $dapLiee->reference }}
                                                    </a>
                                                @else
                                                    Aucune
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Demande d'achat liée</th>
                                            <td>
                                                @if($daLiee)
                                                    <a href="{{ route('demande-achats.show', $daLiee) }}" class="text-decoration-none">
                                                        {{ $daLiee->reference }}
                                                    </a>
                                                @else
                                                    Aucune
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Demande de cotation liée</th>
                                            <td>
                                                @if($bonCommande->demandeCotation)
                                                    <a href="{{ route('demande-cotations.show', $bonCommande->demandeCotation) }}" class="text-decoration-none">
                                                        {{ $bonCommande->demandeCotation->reference }}
                                                    </a>
                                                @else
                                                    Aucune
                                                @endif
                                            </td>
                                        </tr>
                                        @if($bonCommande->libellePortee() !== '')
                                        <tr>
                                            <th>Portée</th>
                                            <td>{{ $bonCommande->libellePortee() }}</td>
                                        </tr>
                                        @endif
                                        @php $bonJumeau = $bonCommande->bonJumeau(); @endphp
                                        @if($bonJumeau)
                                        <tr>
                                            <th>{{ $bonJumeau->libellePortee() ?: 'Autre bon' }}</th>
                                            <td>
                                                <a href="{{ route('bon-commandes.show', $bonJumeau) }}" class="text-decoration-none">
                                                    {{ $bonJumeau->reference }}
                                                </a>
                                            </td>
                                        </tr>
                                        @endif
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            @if($bonCommande->notes)
            <!-- Notes -->
            <div class="app-card mt-4">
                <div class="app-card-header">
                    <h3 class="app-card-title">
                        <i class="fas fa-sticky-note me-2"></i>Notes
                    </h3>
                </div>
                <div class="app-card-body">
                    <p class="mb-0">{{ $bonCommande->notes }}</p>
                </div>
            </div>
            @endif
            
            <!-- Articles commandés -->
            <div class="app-card mt-4">
                <div class="app-card-header">
                    <h3 class="app-card-title">
                        <i class="fas fa-boxes me-2"></i>Articles commandés
                    </h3>
                </div>
                <div class="app-card-body app-table-responsive">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th>Référence</th>
                                <th style="min-width: 12rem;">Désignation</th>
                                <th class="text-center">Quantité</th>
                                <th class="text-center">Unité de mesure</th>
                                <th class="text-end text-nowrap">Prix unitaire</th>
                                <th class="text-center">% Remise</th>
                                <th class="text-end text-nowrap">Montant HT</th>
                                <th class="text-center text-nowrap">Taux TVA</th>
                                <th class="text-end text-nowrap">Montant TVA</th>
                                @if($bonCommande->statut == 'livrée')
                                    <th class="text-center">Quantité livrée</th>
                                @endif
                                <th style="min-width: 10rem;">Commentaire</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bonCommande->lignes as $ligne)
                            <tr>
                                <td>
                                    <span class="app-badge app-badge-light">
                                        {{ $ligne->article?->reference ?? 'Prest.' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="app-d-flex app-align-items-center app-gap-2">
                                        <div class="item-icon">
                                            <i class="fas fa-{{ $ligne->isPrestation() ? 'truck' : 'box' }} text-primary"></i>
                                        </div>
                                        <span>{{ $ligne->libelle_ligne }}</span>
                                        @if($ligne->isPrestation())
                                            <span class="app-badge app-badge-secondary">Hors stock</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center app-fw-bold">
                                    <span class="app-badge app-badge-info">
                                        {{ $ligne->quantite }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    {{ $ligne->article?->uniteMesure?->ref ?? $ligne->article?->uniteMesure?->nom ?? ($ligne->isPrestation() ? 'Forfait' : '') }}
                                </td>
                                <td class="text-end text-nowrap">
                                    {{ number_format($ligne->prix_unitaire, 0, ',', ' ') }} FCFA
                                </td>
                                <td class="text-center">
                                    @if($ligne->remise > 0)
                                        <span class="app-badge app-badge-warning">{{ $ligne->remise }}%</span>
                                    @else
                                        <span class="text-muted">0%</span>
                                    @endif
                                </td>
                                @php
                                    $montantHtLigne = (float) $ligne->montant_avec_remise;
                                    $montantTvaLigne = $montantHtLigne * ((float) ($tauxTva ?? 0) / 100);
                                @endphp
                                <td class="text-end text-nowrap app-fw-bold text-success">
                                    {{ number_format($montantHtLigne, 0, ',', ' ') }} FCFA
                                    @if($ligne->remise > 0)
                                        <br><small class="text-muted text-decoration-line-through">{{ number_format($ligne->montant, 0, ',', ' ') }} FCFA</small>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">{{ (float) ($tauxTva ?? 0) > 0 ? rtrim(rtrim(number_format((float) $tauxTva, 2, ',', ' '), '0'), ',') : '0' }} %</td>
                                <td class="text-end text-nowrap">{{ number_format($montantTvaLigne, 0, ',', ' ') }} FCFA</td>
                                @if($bonCommande->statut == 'livrée')
                                <td class="text-center">
                                    <span class="app-badge app-badge-success">
                                        {{ $ligne->quantite_livree }}
                                    </span>
                                </td>
                                @endif
                                <td class="text-break">{{ $ligne->commentaire ?: '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            @php
                                $totalHt = (float) $bonCommande->montant_total;
                                $montantTva = $totalHt * ((float) ($tauxTva ?? 0) / 100);
                                $totalTtc = $totalHt + $montantTva;
                                // Colonnes : Réf, Désignation, Qté, Unité, PU, % Remise | Montant HT | Taux TVA, Montant TVA, [Qté livrée], Commentaire
                                $colspanLibelle = 6;
                                $colspanReste = ($bonCommande->statut == 'livrée' ? 4 : 3);
                            @endphp
                            <tr class="table-active">
                                <th colspan="{{ $colspanLibelle }}" class="text-end">Total HT :</th>
                                <th class="text-end text-nowrap">{{ number_format($totalHt, 0, ',', ' ') }} FCFA</th>
                                <th colspan="{{ $colspanReste }}"></th>
                            </tr>
                            <tr class="table-active">
                                <th colspan="{{ $colspanLibelle }}" class="text-end">Montant TVA :</th>
                                <th class="text-end text-nowrap">{{ number_format($montantTva, 0, ',', ' ') }} FCFA</th>
                                <th colspan="{{ $colspanReste }}"></th>
                            </tr>
                            <tr class="table-active">
                                <th colspan="{{ $colspanLibelle }}" class="text-end">Montant TTC :</th>
                                <th class="text-end text-nowrap text-success h5 mb-0">{{ number_format($totalTtc, 0, ',', ' ') }} FCFA</th>
                                <th colspan="{{ $colspanReste }}"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Panel latéral -->
        <div class="col-md-4">
            <!-- Résumé -->
            <div class="app-card">
                <div class="app-card-header">
                    <h3 class="app-card-title">
                        <i class="fas fa-chart-pie me-2"></i>Résumé
                    </h3>
                </div>
                <div class="app-card-body">
                    <div class="app-d-flex app-justify-content-between app-align-items-center mb-3 pb-3 border-bottom">
                        <span class="text-muted">
                            <i class="fas fa-boxes me-2"></i>Articles
                        </span>
                        <span class="app-fw-bold">{{ $bonCommande->lignes->count() }}</span>
                    </div>
                    <div class="app-d-flex app-justify-content-between app-align-items-center mb-3 pb-3 border-bottom">
                        <span class="text-muted">
                            <i class="fas fa-sort-numeric-up me-2"></i>Quantité totale
                        </span>
                        <span class="app-fw-bold">{{ $bonCommande->lignes->sum('quantite') }}</span>
                    </div>
                    <div class="app-d-flex app-justify-content-between app-align-items-center mb-3 pb-3 border-bottom">
                        <span class="text-muted">
                            <i class="fas fa-calendar-plus me-2"></i>Créé le
                        </span>
                        <span class="app-fw-bold">{{ $bonCommande->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="app-d-flex app-justify-content-between app-align-items-center">
                        <span class="text-muted">
                            <i class="fas fa-coins me-2"></i>Montant total
                        </span>
                        <span class="app-fw-bold text-success h5">
                            {{ number_format($bonCommande->montant_total, 0, ',', ' ') }} FCFA
                        </span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="app-card mt-4 no-print">
                <div class="app-card-header">
                    <h3 class="app-card-title">
                        <i class="fas fa-cogs me-2"></i>Actions
                    </h3>
                </div>
                <div class="app-card-body app-d-grid app-gap-2">
                    @if($bonCommande->demandeCotation)
                        @php
                            $cotationLiee = $bonCommande->demandeCotation;
                            $ligneRetenue = null;
                            if (in_array($bonCommande->portee_lignes, ['articles', 'prestations'], true)) {
                                $ligneRetenue = $cotationLiee->fournisseurRetenuPour($bonCommande->portee_lignes);
                            }
                            if (! $ligneRetenue) {
                                $ligneRetenue = $cotationLiee->fournisseurs->firstWhere('fournisseur_id', $bonCommande->fournisseur_id)
                                    ?? $cotationLiee->fournisseurs->first(fn ($f) => (bool) $f->retenu);
                            }
                            $urlCotation = route('demande-cotations.show', $cotationLiee).($ligneRetenue ? '#fournisseur-'.$ligneRetenue->id : '');
                        @endphp
                        <a href="{{ $urlCotation }}" class="app-btn app-btn-outline-primary w-100">
                            <i class="fas fa-file-invoice me-2"></i>Voir la cotation retenue
                        </a>
                    @endif
                    <a href="{{ route('bon-commandes.index') }}" class="app-btn app-btn-outline-secondary w-100">
                        <i class="fas fa-arrow-left me-2"></i>Retour à la liste
                    </a>
                    
                    <a href="{{ route('bon-commandes.pdf', $bonCommande) }}" target="_blank" class="app-btn app-btn-info w-100">
                        <i class="fas fa-print me-2"></i>Imprimer
                    </a>
                    
                    @if($bonCommande->statut == 'en attente')
                    <a href="{{ route('bon-commandes.edit', $bonCommande) }}" class="app-btn app-btn-warning w-100">
                        <i class="fas fa-edit me-2"></i>Modifier
                    </a>
                    
                    @if(Auth::user()->peutApprouverBonCommande())
                    <form action="{{ route('bon-commandes.confirm', $bonCommande) }}" method="POST">
                        @csrf
                        <button type="submit" class="app-btn app-btn-success w-100" onclick="return confirm('Approuver ce bon de commande (visa RAF) ?')">
                            <i class="fas fa-check me-2"></i>Approuver (RAF)
                        </button>
                    </form>
                    @endif
                    
                    <button type="button" class="app-btn app-btn-danger w-100" data-bs-toggle="modal" data-bs-target="#deleteModal">
                        <i class="fas fa-trash me-2"></i>Supprimer
                    </button>
                    @endif
                    
                    @if($bonCommande->statut == 'confirmée' && $bonCommande->validee_dg_at === null && Auth::user()->peutValiderBonCommandeDg())
                    <form action="{{ route('bon-commandes.valider-dg', $bonCommande) }}" method="POST">
                        @csrf
                        <button type="submit" class="app-btn app-btn-primary w-100" onclick="return confirm('Valider cette confirmation et passer le bon à Terminé ?')">
                            <i class="fas fa-stamp me-2"></i>Valider (DG)
                        </button>
                    </form>
                    @endif

                    @if($bonCommande->statut == 'confirmée')
                    @if(in_array(Auth::user()->role, ['magasinier', 'chef_chantier', 'admin', 'dg']))
                    <button type="button" class="app-btn app-btn-primary w-100" data-bs-toggle="modal" data-bs-target="#livrerModal">
                        <i class="fas fa-truck me-2"></i>Marquer comme livré
                    </button>
                    @endif
                    @endif
                    
                    @if($bonCommande->statut != 'livrée' && $bonCommande->statut != 'annulée')
                    @if(in_array(Auth::user()->role, ['chef_projet', 'conducteur_travaux', 'acheteur', 'admin', 'dg']))
                    <form action="{{ route('bon-commandes.cancel', $bonCommande) }}" method="POST">
                        @csrf
                        <button type="submit" class="app-btn app-btn-outline-danger w-100" onclick="return confirm('Êtes-vous sûr de vouloir annuler ce bon de commande?')">
                            <i class="fas fa-times me-2"></i>Annuler
                        </button>
                    </form>
                    @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content app-modal">
            <div class="app-modal-header">
                <h5 class="app-modal-title" id="deleteModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i>Confirmer la suppression
                </h5>
                <button type="button" class="app-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="app-modal-body">
                <p>Êtes-vous sûr de vouloir supprimer ce bon de commande ?</p>
                <div class="app-alert app-alert-warning">
                    <div class="app-alert-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="app-alert-content">
                        <div class="app-alert-text">Cette action est irréversible.</div>
                    </div>
                </div>
            </div>
            <div class="app-modal-footer">
                <button type="button" class="app-btn app-btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Annuler
                </button>
                <form action="{{ route('bon-commandes.destroy', $bonCommande) }}" method="POST" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="app-btn app-btn-danger">
                        <i class="fas fa-trash me-2"></i>Supprimer
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal de livraison -->
<div class="modal fade" id="livrerModal" tabindex="-1" aria-labelledby="livrerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content app-modal">
            <div class="app-modal-header">
                <h5 class="app-modal-title" id="livrerModalLabel">
                    <i class="fas fa-truck me-2"></i>Marquer comme livré
                </h5>
                <button type="button" class="app-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="{{ route('bon-commandes.livrer', $bonCommande) }}" method="POST">
                @csrf
                <div class="app-modal-body">
                    <p>Veuillez spécifier les quantités livrées pour chaque article :</p>
                    
                    <div class="app-table-responsive">
                        <table class="app-table">
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Désignation</th>
                                    <th class="text-center">Quantité commandée</th>
                                    <th class="text-center">Unité de mesure</th>
                                    <th class="text-center">Quantité livrée</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($bonCommande->lignes as $index => $ligne)
                                <tr>
                                    <td>
                                        <span class="app-badge app-badge-light">
                                            {{ $ligne->article?->reference ?? 'Prest.' }}
                                        </span>
                                    </td>
                                    <td>{{ $ligne->libelle_ligne }}</td>
                                    <td class="text-center">
                                        <span class="app-badge app-badge-info">
                                            {{ $ligne->quantite }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        {{ $ligne->article?->uniteMesure?->ref ?? $ligne->article?->uniteMesure?->nom ?? ($ligne->isPrestation() ? 'Forfait' : '') }}
                                    </td>
                                    <td class="text-center">
                                        <input type="number" name="quantite_livree[{{ $index }}]" class="app-form-control text-center" 
                                            min="0" max="{{ $ligne->quantite }}" value="{{ $ligne->quantite }}">
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="app-modal-footer">
                    <button type="button" class="app-btn app-btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Annuler
                    </button>
                    <button type="submit" class="app-btn app-btn-success">
                        <i class="fas fa-check me-2"></i>Confirmer la livraison
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('styles')
<style>
@media print {
    .no-print,
    .breadcrumb,
    .app-btn,
    .col-md-4 {
        display: none !important;
    }
    
    .col-md-8 {
        width: 100% !important;
        max-width: 100% !important;
    }
    
    .app-card {
        border: none !important;
        box-shadow: none !important;
        break-inside: avoid;
    }
    
    body {
        background: white !important;
    }
    
    .app-table {
        font-size: 12px;
    }
    
    .app-badge {
        border: 1px solid #000;
        color: #000 !important;
        background-color: transparent !important;
    }
}
</style>
@endpush
@endsection