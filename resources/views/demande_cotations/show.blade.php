{{-- Page Show - Détails d'une Demande de Cotation --}}
@extends('layouts.app')

@section('title', 'Demande de Cotation ' . $demandeCotation->reference)
@section('page-title', 'Demande de Cotation ' . $demandeCotation->reference)

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('demande-cotations.index') }}">Demandes de Cotation</a></li>
<li class="breadcrumb-item active">{{ $demandeCotation->reference }}</li>
@endsection

@section('content')

<style>
    tr[id^="fournisseur-"]:target {
        outline: 2px solid #0d6efd;
        background: #e7f1ff;
    }
</style>

@php
    $statutClass = '';
    $statutIcon = '';
    switch(true) {
        case $demandeCotation->estOuverteAuTraitement():
            $statutClass = 'warning';
            $statutIcon = 'spinner';
            break;
        case $demandeCotation->estApprouvee():
            $statutClass = 'info';
            $statutIcon = 'check-double';
            break;
        case $demandeCotation->statut === 'terminée':
            $statutClass = 'success';
            $statutIcon = 'check-circle';
            break;
        case in_array($demandeCotation->statut, ['annulée', 'rejetée'], true):
            $statutClass = 'danger';
            $statutIcon = 'ban';
            break;
        default:
            $statutClass = 'secondary';
            $statutIcon = 'question-circle';
    }
    $estExpiree = $demandeCotation->estExpiree();
    $nbSansReponse = $demandeCotation->fournisseurs->where('repondu', false)->count();
    $isExpired = $estExpiree;
    $isNearExpiry = ! $isExpired
        && $demandeCotation->date_expiration
        && $demandeCotation->date_expiration->copy()->startOfDay()->lte(now()->startOfDay()->addDays(3));
@endphp

<div class="container-fluid app-fade-in" id="printable-content">
    <x-stock-flux-nav module="cotation" context="show" />
    <div class="app-card" style="background: var(--primary); color: var(--white); margin-bottom: var(--spacing-lg);">
        <div class="app-card-body">
            <h2 class="app-fw-bold app-mb-3">Détails de la Demande de Cotation</h2>
            <div class="app-d-flex app-gap-3 flex-wrap">
                <a href="{{ route('demande-cotations.index') }}" class="app-btn"
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-arrow-left me-2"></i>Retour à la liste
                </a>
                <a href="javascript:window.print()" class="app-btn"
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-print me-2"></i>Imprimer
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Informations principales -->
        <div class="col-md-8">
            @if(session('error'))
            <div class="app-alert app-alert-danger mb-3">
                <div class="app-alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="app-alert-content"><div class="app-alert-text">{{ session('error') }}</div></div>
            </div>
            @endif
            @if($errors->any())
            <div class="app-alert app-alert-danger mb-3">
                <div class="app-alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="app-alert-content">
                    <div class="app-alert-text">
                        <strong>Enregistrement impossible :</strong>
                        <ul class="mb-0 mt-1">
                            @foreach($errors->all() as $erreur)
                                <li>{{ $erreur }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
            @endif
            @if(session('success'))
            <div class="app-alert app-alert-success mb-3">
                <div class="app-alert-icon"><i class="fas fa-check-circle"></i></div>
                <div class="app-alert-content"><div class="app-alert-text">{{ session('success') }}</div></div>
            </div>
            @endif
            @if($demandeCotation->estOuverteAuTraitement() && $estExpiree)
            <div class="app-alert app-alert-warning mb-3">
                <div class="app-alert-icon"><i class="fas fa-calendar-times"></i></div>
                <div class="app-alert-content">
                    <div class="app-alert-text">
                        Date d’expiration dépassée. Cela n’empêche pas de traiter la demande :
                        prolongez la date via <strong>Modifier</strong>, enregistrez les réponses fournisseurs
                        (<strong>Enregistrer réponse</strong>), puis retenez un fournisseur avant d’approuver.
                        @if($demandeCotation->estMixte())
                            Cette demande mélange matériaux et transport : retenez un fournisseur pour chaque rôle.
                        @endif
                    </div>
                </div>
            </div>
            @endif
            @if($demandeCotation->estOuverteAuTraitement() && $nbSansReponse > 0)
            <div class="app-alert app-alert-info mb-3">
                <div class="app-alert-icon"><i class="fas fa-reply"></i></div>
                <div class="app-alert-content">
                    <div class="app-alert-text">
                        {{ $nbSansReponse }} fournisseur(s) encore à <strong>Répondu = Non</strong>.
                        Tant qu’aucune réponse n’est enregistrée, le bouton <strong>Retenir</strong> n’apparaît pas.
                        Ce n’est pas un refus automatique : il faut cliquer sur <strong>Enregistrer réponse</strong>.
                    </div>
                </div>
            </div>
            @endif

            <div class="app-card app-hover-shadow">
                <div class="app-card-body">
                    <div class="row">
                        <div class="col-md-12 app-text-center app-mb-4">
                            <h3 class="app-fw-bold">DEMANDE DE COTATION</h3>
                            <h4 class="app-fw-medium">{{ $demandeCotation->reference }}</h4>
                            <span class="app-badge app-badge-{{ $statutClass }} app-badge-pill app-badge-lg">
                                <i class="fas fa-{{ $statutIcon }} me-1"></i> {{ $demandeCotation->libelleStatut() }}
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
                                            <td>{{ $demandeCotation->reference }}</td>
                                        </tr>
                                        <tr>
                                            <th>Date de la demande</th>
                                            <td>{{ $demandeCotation->date_demande->format('d/m/Y') }}</td>
                                        </tr>
                                        <tr>
                                            <th>Date d'expiration</th>
                                            <td>
                                                <span class="app-badge app-badge-{{ $isExpired ? 'danger' : ($isNearExpiry ? 'warning' : 'light') }}">
                                                    {{ $demandeCotation->date_expiration->format('d/m/Y') }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Objet de la demande</th>
                                            <td>{{ \App\Support\ObjetDemande::depuisDc($demandeCotation) ?: '—' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Demande d'achat liée</th>
                                            <td>
                                                @if($demandeCotation->demandeAchat)
                                                    <a href="{{ route('demande-achats.show', $demandeCotation->demandeAchat) }}" class="text-decoration-none">
                                                        {{ $demandeCotation->demandeAchat->reference }}
                                                    </a>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Créé par</th>
                                            <td>{{ $demandeCotation->user ? $demandeCotation->user->nom : 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Créé le</th>
                                            <td>{{ $demandeCotation->created_at->format('d/m/Y H:i') }}</td>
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
                                                    <i class="fas fa-{{ $statutIcon }} me-1"></i> {{ $demandeCotation->libelleStatut() }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Approuvé par</th>
                                            <td>
                                                @if($demandeCotation->approuvePar)
                                                    {{ $demandeCotation->approuvePar->nom_complet }}
                                                    @if($demandeCotation->approuve_le)
                                                        <small class="text-muted">— {{ $demandeCotation->approuve_le->format('d/m/Y H:i') }}</small>
                                                    @endif
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Validé par</th>
                                            <td>
                                                @if($demandeCotation->validePar)
                                                    {{ $demandeCotation->validePar->nom_complet }}
                                                    @if($demandeCotation->valide_le)
                                                        <small class="text-muted">— {{ $demandeCotation->valide_le->format('d/m/Y H:i') }}</small>
                                                    @endif
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            @if($demandeCotation->description)
            <!-- Description -->
            <div class="app-card mt-4">
                <div class="app-card-header">
                    <h3 class="app-card-title">
                        <i class="fas fa-align-left me-2"></i>Description
                    </h3>
                </div>
                <div class="app-card-body">
                    <p class="mb-0">{{ $demandeCotation->description }}</p>
                </div>
            </div>
            @endif
            
            @if($demandeCotation->conditions_generales)
            <!-- Conditions générales -->
            <div class="app-card mt-4">
                <div class="app-card-header">
                    <h3 class="app-card-title">
                        <i class="fas fa-gavel me-2"></i>Conditions générales
                    </h3>
                </div>
                <div class="app-card-body">
                    <p class="mb-0">{{ $demandeCotation->conditions_generales }}</p>
                </div>
            </div>
            @endif
            
            <!-- Articles demandés -->
            <div class="app-card mt-4">
                <div class="app-card-header">
                    <h3 class="app-card-title">
                        <i class="fas fa-box me-2"></i>Articles demandés
                    </h3>
                </div>
                <div class="app-card-body app-table-responsive">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th>Référence</th>
                                <th>Désignation</th>
                                <th class="text-center">Quantité</th>
                                <th>Unité de mesure</th>
                                <th>Spécifications</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($demandeCotation->lignes as $ligne)
                            <tr>
                                <td>
                                    <span class="app-badge app-badge-light">
                                        {{ $ligne->article ? $ligne->article->reference : 'Prest.' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="app-d-flex app-align-items-center app-gap-2">
                                        <div class="item-icon">
                                            <i class="fas fa-{{ $ligne->article_id ? 'box' : 'truck' }} text-primary"></i>
                                        </div>
                                        <span>{{ $ligne->designation }}</span>
                                        @if(!$ligne->article_id)
                                            <span class="app-badge app-badge-secondary">Hors stock</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center app-fw-bold">
                                    <span class="app-badge app-badge-info">
                                        {{ $ligne->quantite }}
                                    </span>
                                </td>
                                <td>{{ $ligne->unite_mesure }}</td>
                                <td>{{ $ligne->specifications ?: '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Fournisseurs consultés -->
            <div class="app-card mt-4">
                <div class="app-card-header">
                    <h3 class="app-card-title">
                        <i class="fas fa-truck me-2"></i>Fournisseurs consultés
                    </h3>
                </div>
                <div class="app-card-body app-table-responsive">
                    @php
                        $peutMettreAJourPieceJointe = $demandeCotation->estOuverteAuTraitement();
                    @endphp
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th>Fournisseur</th>
                                <th class="text-center">Répondu</th>
                                <th>Date réponse</th>
                                <th class="text-end">Montant total</th>
                                <th class="text-center">Retenu</th>
                                <th class="no-print" style="min-width: 260px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($demandeCotation->fournisseurs as $fournisseur)
                            <tr id="fournisseur-{{ $fournisseur->id }}" style="scroll-margin-top: 80px;">
                                <td>
                                    <div class="app-d-flex app-align-items-center app-gap-2">
                                        <div class="item-icon">
                                            <i class="fas fa-building text-primary"></i>
                                        </div>
                                        <span>{{ $fournisseur->fournisseur->nom_raison_sociale }}{{ $fournisseur->fournisseur->prenoms }}</span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    @if($fournisseur->repondu)
                                        <span class="app-badge app-badge-success app-badge-pill">
                                            <i class="fas fa-check me-1"></i> Oui
                                        </span>
                                    @else
                                        <span class="app-badge app-badge-danger app-badge-pill">
                                            <i class="fas fa-times me-1"></i> Non
                                        </span>
                                    @endif
                                </td>
                                <td>{{ $fournisseur->date_reponse ? $fournisseur->date_reponse->format('d/m/Y') : 'N/A' }}</td>
                                <td class="text-end app-fw-bold text-success">
                                    @if($fournisseur->montant_total)
                                        <i class="fas fa-coins me-1"></i>
                                        {{ number_format($fournisseur->montant_total, 0, ',', ' ') }} FCFA
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($demandeCotation->estMixte())
                                        @if($fournisseur->retenu_articles)
                                            <span class="app-badge app-badge-success app-badge-pill">Matériaux</span>
                                        @endif
                                        @if($fournisseur->retenu_prestations)
                                            <span class="app-badge app-badge-info app-badge-pill">Transport</span>
                                        @endif
                                        @if(! $fournisseur->retenu_articles && ! $fournisseur->retenu_prestations)
                                            <span class="app-badge app-badge-secondary app-badge-pill">
                                                <i class="fas fa-minus me-1"></i> Non
                                            </span>
                                        @endif
                                    @elseif($fournisseur->retenu)
                                        <span class="app-badge app-badge-success app-badge-pill">
                                            <i class="fas fa-check me-1"></i> Oui
                                        </span>
                                    @else
                                        <span class="app-badge app-badge-secondary app-badge-pill">
                                            <i class="fas fa-minus me-1"></i> Non
                                        </span>
                                    @endif
                                </td>
                                <td class="no-print">
                                    @php
                                        $demandeOuverte = $demandeCotation->estOuverteAuTraitement();
                                        $peutReponse = auth()->user()->hasPermission('demande-cotations.save-fournisseur-response');
                                        $peutModifierReponse = $demandeOuverte
                                            && $fournisseur->repondu
                                            && $peutReponse;
                                        $peutVoirDevis = auth()->user()->hasPermission('demande-cotations.fournisseur-devis') || auth()->user()->hasPermission('demande-cotations.show');
                                        $peutTelecharger = auth()->user()->hasPermission('demande-cotations.download');
                                        $peutSupprimerDevis = auth()->user()->hasPermission('demande-cotations.delete-fournisseur-devis') || auth()->user()->hasPermission('demande-cotations.destroy');
                                        $peutRetenir = auth()->user()->hasPermission('demande-cotations.select-fournisseur');
                                        $peutUpload = auth()->user()->hasPermission('demande-cotations.upload-fournisseur-devis');
                                    @endphp
                                    <div class="d-flex flex-wrap gap-1 justify-content-start align-items-center">
                                        @if($fournisseur->devis_fichier && $peutVoirDevis)
                                            <a href="{{ route('demande-cotations.fournisseur-devis', ['demandeCotation' => $demandeCotation, 'fournisseurDemandeCotation' => $fournisseur]) }}" class="app-btn app-btn-outline-primary app-btn-sm" target="_blank" rel="noopener noreferrer" title="{{ $fournisseur->devis_fichier_nom ?? 'Pièce jointe' }}">
                                                <i class="fas fa-eye me-1"></i> Voir
                                            </a>
                                        @endif
                                        @if($fournisseur->devis_fichier && $peutTelecharger)
                                            <a href="{{ route('demande-cotations.fournisseur-devis', ['demandeCotation' => $demandeCotation, 'fournisseurDemandeCotation' => $fournisseur, 'download' => 1]) }}" class="app-btn app-btn-outline-success app-btn-sm" title="Télécharger la pièce jointe">
                                                <i class="fas fa-download me-1"></i> Télécharger
                                            </a>
                                        @endif
                                        @if($fournisseur->devis_fichier && $peutSupprimerDevis && $peutMettreAJourPieceJointe)
                                            <form action="{{ route('demande-cotations.delete-fournisseur-devis', ['demandeCotation' => $demandeCotation->id, 'fournisseurDemandeCotation' => $fournisseur->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer uniquement la pièce jointe (la ligne fournisseur est conservée) ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="app-btn app-btn-outline-danger app-btn-sm" title="Supprimer uniquement le fichier">
                                                    <i class="fas fa-trash-alt me-1"></i> Suppr. fichier
                                                </button>
                                            </form>
                                        @endif
                                        @if($demandeOuverte && ! $fournisseur->repondu && $peutReponse)
                                            <button type="button" class="app-btn app-btn-primary app-btn-sm" data-bs-toggle="modal" data-bs-target="#responseModal{{ $fournisseur->id }}">
                                                <i class="fas fa-reply me-1"></i> Enregistrer réponse
                                            </button>
                                        @endif
                                        @if($peutModifierReponse)
                                            <button type="button" class="app-btn app-btn-warning app-btn-sm" data-bs-toggle="modal" data-bs-target="#responseModal{{ $fournisseur->id }}">
                                                <i class="fas fa-pen me-1"></i> Modifier
                                            </button>
                                        @endif
                                        @if($demandeOuverte && $fournisseur->repondu && $peutRetenir)
                                            @if($demandeCotation->estMixte())
                                                @if($fournisseur->retenu_articles)
                                                <form action="{{ route('demande-cotations.select-fournisseur', ['demandeCotation' => $demandeCotation->id, 'fournisseurDemandeCotation' => $fournisseur->id]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="portee" value="articles">
                                                    <input type="hidden" name="retirer" value="1">
                                                    <button type="submit" class="app-btn app-btn-outline-success app-btn-sm" onclick="return confirm('Retirer ce fournisseur pour les matériaux ? Vous pourrez en retenir un autre ensuite.')">
                                                        <i class="fas fa-times me-1"></i> Retirer matériaux
                                                    </button>
                                                </form>
                                                @else
                                                <form action="{{ route('demande-cotations.select-fournisseur', ['demandeCotation' => $demandeCotation->id, 'fournisseurDemandeCotation' => $fournisseur->id]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="portee" value="articles">
                                                    <button type="submit" class="app-btn app-btn-success app-btn-sm" onclick="return confirm('Retenir ce fournisseur pour les matériaux ? (remplace l\'éventuel choix précédent)')">
                                                        <i class="fas fa-check me-1"></i> Retenir pour les matériaux
                                                    </button>
                                                </form>
                                                @endif
                                                @if($fournisseur->retenu_prestations)
                                                <form action="{{ route('demande-cotations.select-fournisseur', ['demandeCotation' => $demandeCotation->id, 'fournisseurDemandeCotation' => $fournisseur->id]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="portee" value="prestations">
                                                    <input type="hidden" name="retirer" value="1">
                                                    <button type="submit" class="app-btn app-btn-outline-info app-btn-sm" onclick="return confirm('Retirer ce fournisseur pour le transport ? Vous pourrez en retenir un autre ensuite.')">
                                                        <i class="fas fa-times me-1"></i> Retirer transport
                                                    </button>
                                                </form>
                                                @else
                                                <form action="{{ route('demande-cotations.select-fournisseur', ['demandeCotation' => $demandeCotation->id, 'fournisseurDemandeCotation' => $fournisseur->id]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="portee" value="prestations">
                                                    <button type="submit" class="app-btn app-btn-info app-btn-sm" onclick="return confirm('Retenir ce fournisseur pour le transport ? (remplace l\'éventuel choix précédent)')">
                                                        <i class="fas fa-truck me-1"></i> Retenir pour le transport
                                                    </button>
                                                </form>
                                                @endif
                                            @elseif($fournisseur->retenu)
                                            <form action="{{ route('demande-cotations.select-fournisseur', ['demandeCotation' => $demandeCotation->id, 'fournisseurDemandeCotation' => $fournisseur->id]) }}" method="POST" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="portee" value="complet">
                                                <input type="hidden" name="retirer" value="1">
                                                <button type="submit" class="app-btn app-btn-outline-success app-btn-sm" onclick="return confirm('Retirer ce fournisseur retenu ?')">
                                                    <i class="fas fa-times me-1"></i> Retirer
                                                </button>
                                            </form>
                                            @else
                                            <form action="{{ route('demande-cotations.select-fournisseur', ['demandeCotation' => $demandeCotation->id, 'fournisseurDemandeCotation' => $fournisseur->id]) }}" method="POST" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="portee" value="complet">
                                                <button type="submit" class="app-btn app-btn-success app-btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir retenir ce fournisseur?')">
                                                    <i class="fas fa-check me-1"></i> Retenir
                                                </button>
                                            </form>
                                            @endif
                                        @endif
                                        @if($fournisseur->repondu && $peutMettreAJourPieceJointe && $peutUpload)
                                            <button type="button" class="app-btn {{ $fournisseur->devis_fichier ? 'app-btn-outline-warning' : 'app-btn-outline-secondary' }} app-btn-sm" data-bs-toggle="modal" data-bs-target="#uploadDevisModal{{ $fournisseur->id }}" title="{{ $fournisseur->devis_fichier ? 'Remplacer la proforma sans supprimer la ligne' : 'Ajouter une proforma / pièce jointe' }}">
                                                <i class="fas fa-{{ $fournisseur->devis_fichier ? 'exchange-alt' : 'paperclip' }} me-1"></i>
                                                {{ $fournisseur->devis_fichier ? 'Remplacer proforma' : 'Joindre proforma' }}
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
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
                            <i class="fas fa-box me-2"></i>Articles
                        </span>
                        <span class="app-fw-bold">{{ $demandeCotation->lignes->count() }}</span>
                    </div>
                    <div class="app-d-flex app-justify-content-between app-align-items-center mb-3 pb-3 border-bottom">
                        <span class="text-muted">
                            <i class="fas fa-truck me-2"></i>Fournisseurs
                        </span>
                        <span class="app-fw-bold">{{ $demandeCotation->fournisseurs->count() }}</span>
                    </div>
                    <div class="app-d-flex app-justify-content-between app-align-items-center mb-3 pb-3 border-bottom">
                        <span class="text-muted">
                            <i class="fas fa-reply me-2"></i>Réponses reçues
                        </span>
                        <span class="app-fw-bold">{{ $demandeCotation->fournisseurs->where('repondu', true)->count() }}</span>
                    </div>
                    @php
                        $retenuMateriaux = $demandeCotation->fournisseurRetenuPour('articles');
                        $retenuTransport = $demandeCotation->fournisseurRetenuPour('prestations');
                        $fournisseurRetenu = $demandeCotation->fournisseurs->where('retenu', true)->first();
                    @endphp
                    @if($demandeCotation->estMixte())
                        @if($retenuMateriaux)
                        <div class="app-d-flex app-justify-content-between app-align-items-center mb-2">
                            <span class="text-muted"><i class="fas fa-boxes me-2"></i>Matériaux</span>
                            <span class="app-fw-bold text-success">{{ $retenuMateriaux->fournisseur->nom_raison_sociale }}</span>
                        </div>
                        @endif
                        @if($retenuTransport)
                        <div class="app-d-flex app-justify-content-between app-align-items-center">
                            <span class="text-muted"><i class="fas fa-truck me-2"></i>Transport</span>
                            <span class="app-fw-bold text-success">{{ $retenuTransport->fournisseur->nom_raison_sociale }}</span>
                        </div>
                        @endif
                    @elseif($fournisseurRetenu)
                    <div class="app-d-flex app-justify-content-between app-align-items-center">
                        <span class="text-muted">
                            <i class="fas fa-check-circle me-2"></i>Fournisseur retenu
                        </span>
                        <span class="app-fw-bold text-success">{{ $fournisseurRetenu->fournisseur->nom_raison_sociale ?? $fournisseurRetenu->fournisseur->nom }}</span>
                    </div>
                    @endif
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
                    <a href="{{ route('demande-cotations.index') }}" class="app-btn app-btn-outline-secondary w-100">
                        <i class="fas fa-arrow-left me-2"></i>Retour à la liste
                    </a>
                    
                    <button class="app-btn app-btn-info w-100" onclick="window.print()">
                        <i class="fas fa-print me-2"></i>Imprimer
                    </button>

                    @if(auth()->user()->hasPermission('demande-cotations.pdf'))
                    <a href="{{ route('demande-cotations.pdf', $demandeCotation) }}" class="app-btn app-btn-outline-danger w-100" target="_blank">
                        <i class="fas fa-file-pdf me-2"></i>PDF
                    </a>
                    @endif
                    
                    @if($demandeCotation->estOuverteAuTraitement())
                    @if(auth()->user()->hasPermission('demande-cotations.edit') || auth()->user()->hasPermission('demande-cotasion.edit'))
                    <a href="{{ route('demande-cotations.edit', $demandeCotation) }}" class="app-btn app-btn-warning w-100">
                        <i class="fas fa-edit me-2"></i>Modifier
                    </a>
                    @endif
                    @endif

                    @if($demandeCotation->estOuverteAuTraitement() && auth()->user()->peutApprouverDemandeCotation())
                    <form action="{{ route('demande-cotations.valider', $demandeCotation) }}" method="POST">
                        @csrf
                        <button type="submit" class="app-btn app-btn-success w-100">
                            <i class="fas fa-check me-2"></i>Approuver
                        </button>
                    </form>
                    @endif

                    @if($demandeCotation->estApprouvee() && auth()->user()->peutValiderDemandeCotationDg())
                    <form action="{{ route('demande-cotations.terminate', $demandeCotation) }}" method="POST">
                        @csrf
                        <button type="submit" class="app-btn app-btn-primary w-100" onclick="return confirm('Valider cette demande et la passer à Terminé ?')">
                            <i class="fas fa-stamp me-2"></i>Valider (DG)
                        </button>
                    </form>
                    @endif

                    @if(in_array($demandeCotation->statut, ['en cours', 'validée'], true) && auth()->user()->peutApprouverDemandeCotation())
                    <form action="{{ route('demande-cotations.cancel', $demandeCotation) }}" method="POST">
                        @csrf
                        <button type="submit" class="app-btn app-btn-outline-danger w-100" onclick="return confirm('Refuser cette demande de cotation ?')">
                            <i class="fas fa-times me-2"></i>Refuser
                        </button>
                    </form>
                    @endif

                    @if($demandeCotation->estOuverteAuTraitement())
                    @if(auth()->user()->hasPermission('demande-cotations.destroy'))
                    <button type="button" class="app-btn app-btn-danger w-100" data-bs-toggle="modal" data-bs-target="#deleteModal">
                        <i class="fas fa-trash me-2"></i>Supprimer
                    </button>
                    @endif
                    @endif
                    
                    @php
                        $peutCreerBc = auth()->user()->hasPermission('commande-bon.create') || auth()->user()->hasPermission('bon-commandes.create');
                        $peutVoirBc = $peutCreerBc || auth()->user()->hasPermission('bon-commandes.show') || auth()->user()->hasPermission('bon-commandes.index');
                    @endphp
                    @foreach($demandeCotation->actionsBonCommande() as $actionBc)
                        @if($actionBc['existant'] && $peutVoirBc)
                        <a href="{{ $actionBc['url'] }}" class="app-btn app-btn-outline-primary w-100">
                            <i class="fas fa-shopping-cart me-2"></i>{{ $actionBc['label'] }}
                        </a>
                        @elseif(! $actionBc['existant'] && $peutCreerBc)
                            @if(! empty($actionBc['actif']) && ! empty($actionBc['url']))
                            <a href="{{ $actionBc['url'] }}" class="app-btn app-btn-primary w-100">
                                <i class="fas fa-shopping-cart me-2"></i>{{ $actionBc['label'] }}
                            </a>
                            @else
                            <button type="button"
                                    class="app-btn app-btn-secondary w-100"
                                    disabled
                                    style="opacity: 0.55; cursor: not-allowed;"
                                    title="{{ $actionBc['raison'] ?? 'Conditions non remplies pour créer le bon de commande.' }}">
                                <i class="fas fa-shopping-cart me-2"></i>{{ $actionBc['label'] }}
                            </button>
                            @endif
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modals pour chaque fournisseur -->
@foreach($demandeCotation->fournisseurs as $fournisseur)
<!-- Modal pour enregistrer la réponse du fournisseur -->
<div class="modal fade" id="responseModal{{ $fournisseur->id }}" tabindex="-1" aria-labelledby="responseModalLabel{{ $fournisseur->id }}" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content app-modal">
            <div class="app-modal-header">
                <h5 class="app-modal-title" id="responseModalLabel{{ $fournisseur->id }}">
                    <i class="fas fa-reply me-2"></i>{{ $fournisseur->repondu ? 'Modifier la réponse de' : 'Enregistrer une réponse —' }} {{ $fournisseur->fournisseur->nom_raison_sociale }}
                </h5>
                <button type="button" class="app-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="{{ route('demande-cotations.save-fournisseur-response', ['demandeCotation' => $demandeCotation->id, 'fournisseurDemandeCotation' => $fournisseur->id]) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="app-modal-body">
                    <div class="app-form-group">
                        <label for="date_reponse_{{ $fournisseur->id }}" class="app-form-label">
                            <i class="fas fa-calendar me-2"></i>Date de réponse <span class="text-danger">*</span>
                        </label>
                        <input type="date" name="date_reponse" id="date_reponse_{{ $fournisseur->id }}" class="app-form-control @error('date_reponse') is-invalid @enderror" value="{{ old('date_reponse', optional($fournisseur->date_reponse)->format('Y-m-d') ?: date('Y-m-d')) }}" required>
                        <div class="app-form-text">Date à laquelle le fournisseur a répondu</div>
                    </div>
                    <div class="app-form-group">
                        <label for="montant_total_{{ $fournisseur->id }}" class="app-form-label">
                            <i class="fas fa-money-bill-wave me-2"></i>Montant total (FCFA) <span class="text-danger">*</span>
                        </label>
                        <input type="number" name="montant_total" id="montant_total_{{ $fournisseur->id }}" class="app-form-control @error('montant_total') is-invalid @enderror" min="0" step="0.01" required placeholder="Ex. 1699790" value="{{ old('montant_total', $fournisseur->montant_total) }}">
                        <div class="app-form-text">Montant total proposé (chiffres uniquement, sans espaces)</div>
                    </div>
                    <div class="app-form-group">
                        <label for="commentaire_{{ $fournisseur->id }}" class="app-form-label">
                            <i class="fas fa-comment-alt me-2"></i>Commentaire
                        </label>
                        <textarea name="commentaire" id="commentaire_{{ $fournisseur->id }}" class="app-form-control" rows="3" placeholder="Commentaire sur la réponse...">{{ old('commentaire', $fournisseur->commentaire) }}</textarea>
                        <div class="app-form-text">Commentaire ou observations</div>
                    </div>
                    <div class="app-form-group">
                        <label for="devis_fichier_response_{{ $fournisseur->id }}" class="app-form-label">
                            <i class="fas fa-paperclip me-2"></i>Proforma / devis
                        </label>
                        @if($fournisseur->devis_fichier)
                            <div class="app-form-text mb-1 text-success">
                                <i class="fas fa-check-circle me-1"></i>Fichier actuel : {{ $fournisseur->devis_fichier_nom ?: basename($fournisseur->devis_fichier) }} — laissez vide pour le conserver, ou choisissez un nouveau fichier pour le remplacer.
                            </div>
                        @endif
                        <input type="file" name="devis_fichier" id="devis_fichier_response_{{ $fournisseur->id }}" class="app-form-control @error('devis_fichier') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                        <div class="app-form-text">PDF ou image (JPEG, PNG), max. 10 Mo — remplace le fichier sans supprimer la ligne fournisseur</div>
                    </div>
                </div>
                <div class="app-modal-footer">
                    <button type="button" class="app-btn app-btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Annuler
                    </button>
                    <button type="submit" class="app-btn app-btn-primary">
                        <i class="fas fa-save me-2"></i>Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@foreach($demandeCotation->fournisseurs as $fournisseur)
@if($fournisseur->repondu && $peutMettreAJourPieceJointe)
<div class="modal fade" id="uploadDevisModal{{ $fournisseur->id }}" tabindex="-1" aria-labelledby="uploadDevisModalLabel{{ $fournisseur->id }}" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content app-modal">
            <div class="app-modal-header">
                <h5 class="app-modal-title" id="uploadDevisModalLabel{{ $fournisseur->id }}">
                    <i class="fas fa-file-upload me-2"></i>Pièce jointe — {{ $fournisseur->fournisseur->nom_raison_sociale }}
                </h5>
                <button type="button" class="app-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="{{ route('demande-cotations.upload-fournisseur-devis', ['demandeCotation' => $demandeCotation->id, 'fournisseurDemandeCotation' => $fournisseur->id]) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="app-modal-body">
                    <div class="app-form-group mb-0">
                        <label for="devis_fichier_upload_{{ $fournisseur->id }}" class="app-form-label">
                            {{ $fournisseur->devis_fichier ? 'Nouvelle proforma' : 'Proforma / pièce jointe' }} <span class="text-danger">*</span>
                        </label>
                        @if($fournisseur->devis_fichier)
                            <div class="app-form-text mb-1">
                                Fichier actuel : <strong>{{ $fournisseur->devis_fichier_nom ?: basename($fournisseur->devis_fichier) }}</strong>.
                                Le nouveau fichier remplace l’ancien ; la ligne fournisseur (montant, retenues) est conservée.
                            </div>
                        @endif
                        <input type="file" name="devis_fichier" id="devis_fichier_upload_{{ $fournisseur->id }}" class="app-form-control @error('devis_fichier') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                        <div class="app-form-text">PDF ou image (JPEG, PNG), max. 10 Mo</div>
                    </div>
                </div>
                <div class="app-modal-footer">
                    <button type="button" class="app-btn app-btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Annuler
                    </button>
                    <button type="submit" class="app-btn app-btn-primary">
                        <i class="fas fa-save me-2"></i>{{ $fournisseur->devis_fichier ? 'Remplacer la proforma' : 'Enregistrer la pièce jointe' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endforeach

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
                <p>Êtes-vous sûr de vouloir supprimer cette demande de cotation ?</p>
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
                <form action="{{ route('demande-cotations.destroy', $demandeCotation) }}" method="POST" style="display: inline;">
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    @php
        $openModal = session('open_fournisseur_modal');
    @endphp
    @if(is_array($openModal) && ! empty($openModal['id']))
        (function () {
            var type = @json($openModal['type'] ?? 'response');
            var id = @json((int) $openModal['id']);
            var modalId = type === 'upload'
                ? 'uploadDevisModal' + id
                : 'responseModal' + id;
            var el = document.getElementById(modalId);
            if (el && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(el).show();
            }
        })();
    @endif
});
</script>
@endpush
@endsection