{{-- Page Show - Détails d'une Demande d'Approvisionnement --}}
@extends('layouts.app')

@section('title', 'Détails d\'une Demande d\'Approvisionnement')
@section('page-title', 'Détails d\'une Demande d\'Approvisionnement')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('demande-approvisionnements.index') }}">Demandes d'Approvisionnement</a></li>
<li class="breadcrumb-item active">{{ $demandeApprovisionnement->reference }}</li>
@endsection

@section('content')

<div class="container app-fade-in">
    <x-stock-flux-nav module="approvisionnement" context="show" />
    <div class="app-card" style="background: var(--primary); color: var(--white); margin-bottom: var(--spacing-lg);">
        <div class="app-card-body">
            <h2 class="app-fw-bold app-mb-3">Détails de la Demande d'Approvisionnement</h2>
            <div class="app-d-flex app-gap-3 flex-wrap">
                <a href="{{ route('demande-approvisionnements.index') }}" class="app-btn" 
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-arrow-left me-2"></i>Retour à la liste
                </a>
                @if($demandeApprovisionnement->statut === 'terminée' && auth()->user()->peutLancerDemandeAchat())
                    <a href="{{ route('demande-achats.create', ['demande_approvisionnement_id' => $demandeApprovisionnement->id]) }}" class="app-btn"
                       style="background: var(--primary-light); color: var(--white); width: 220px;">
                        <i class="fas fa-shopping-cart me-2"></i>Demande d'achat
                    </a>
                @endif
                @if($demandeApprovisionnement->statut === 'approuvée')
                    @if(auth()->user()->peutValiderDemandeApprovisionnementDg())
                    <form action="{{ route('demande-approvisionnements.valider-dg', $demandeApprovisionnement) }}" method="POST" style="display:inline;">
                        @csrf
                        <button type="submit" class="app-btn" style="background: var(--primary-light); color: var(--white); width: 220px;" onclick="return confirm('Valider cette approbation et passer la demande à Terminé ?')">
                            <i class="fas fa-stamp me-2"></i>Valider (DG)
                        </button>
                    </form>
                    @endif
                    @if(auth()->user()->peutApprouverDemandeApprovisionnement())
                    <form action="{{ route('demande-approvisionnements.reject', $demandeApprovisionnement) }}" method="POST" style="display:inline;" onsubmit="var m = prompt('Motif du refus'); if (!m) { return false; } this.motif_rejet.value = m; return true;">
                        @csrf
                        <input type="hidden" name="motif_rejet" value="">
                        <button type="submit" class="app-btn" style="background: #dc3545; color: var(--white); width: 180px;">
                            <i class="fas fa-times me-2"></i>Refuser
                        </button>
                    </form>
                    @endif
                @endif
                <a href="javascript:window.print()" class="app-btn" 
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-print me-2"></i>Imprimer
                </a>
            </div>
        </div>
    </div>

    <div class="app-card app-hover-shadow" id="printable-content">
        <div class="app-card-body">
            <div class="row">
                <div class="col-md-12 app-text-center app-mb-4">
                    <h3 class="app-fw-bold">DEMANDE D'APPROVISIONNEMENT</h3>
                    <h4 class="app-fw-medium">{{ $demandeApprovisionnement->reference }}</h4>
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
                                    <td>{{ $demandeApprovisionnement->reference }}</td>
                                </tr>
                                <tr>
                                    <th>Date de la demande</th>
                                    <td>{{ $demandeApprovisionnement->date_demande->format('d/m/Y') }}</td>
                                </tr>
                                <tr>
                                    <th>Objet de la demande</th>
                                    <td>{{ $demandeApprovisionnement->objet_demande ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Projet</th>
                                    <td>{{ $demandeApprovisionnement->projet ? $demandeApprovisionnement->projet->nom_projet : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Demandeur</th>
                                    <td>{{ $demandeApprovisionnement->user ? $demandeApprovisionnement->user->nom : 'N/A' }}</td>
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
                                        @if($demandeApprovisionnement->statut == 'en attente')
                                            <span class="app-badge app-badge-warning app-badge-pill">
                                                <i class="fas fa-clock me-1"></i> En attente
                                            </span>
                                        @elseif($demandeApprovisionnement->statut == 'approuvée')
                                            <span class="app-badge app-badge-success app-badge-pill">
                                                <i class="fas fa-check-circle me-1"></i> Approuvée
                                            </span>
                                        @elseif($demandeApprovisionnement->statut == 'rejetée')
                                            <span class="app-badge app-badge-danger app-badge-pill">
                                                <i class="fas fa-times-circle me-1"></i> Rejetée
                                            </span>
                                        @elseif($demandeApprovisionnement->statut == 'terminée')
                                            <span class="app-badge app-badge-secondary app-badge-pill">
                                                <i class="fas fa-check me-1"></i> Terminée
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                                @if($demandeApprovisionnement->statut == 'approuvée' || $demandeApprovisionnement->statut == 'rejetée')
                                    <tr>
                                        <th>Approuvé/Rejeté par</th>
                                        <td>{{ $demandeApprovisionnement->approbateur ? $demandeApprovisionnement->approbateur->name : 'N/A' }}</td>
                                    </tr>
                                @endif
                                @if($demandeApprovisionnement->statut == 'rejetée')
                                    <tr>
                                        <th>Motif du rejet</th>
                                        <td>{{ $demandeApprovisionnement->motif_rejet }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <th>Créé le</th>
                                    <td>{{ $demandeApprovisionnement->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            @if($demandeApprovisionnement->description)
                <div class="app-card app-mb-4">
                    <div class="app-card-header">
                        <h3 class="app-card-title">
                            <i class="fas fa-align-left me-2"></i>Description
                        </h3>
                    </div>
                    <div class="app-card-body">
                        <p>{{ $demandeApprovisionnement->description }}</p>
                    </div>
                </div>
            @endif
            
            <div class="app-card app-mb-4">
                <div class="app-card-header">
                    <h3 class="app-card-title">
                        <i class="fas fa-box me-2"></i>Articles demandés
                    </h3>
                </div>
                <div class="app-card-body app-table-responsive">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th style="width: 15%;">Référence</th>
                                <th style="width: 30%;">Désignation</th>
                                <th style="width: 12%;">Unité</th>
                                <th style="width: 10%;">Quantité demandée</th>
                                @if($demandeApprovisionnement->statut == 'approuvée')
                                    <th style="width: 10%;">Quantité approuvée</th>
                                @endif
                                <th>Commentaire</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($demandeApprovisionnement->lignes as $ligne)
                                <tr>
                                    <td>
                                        @if($ligne->article)
                                            {{ $ligne->article->reference }}
                                        @else
                                            <span class="app-badge app-badge-secondary">Prestation</span>
                                        @endif
                                    </td>
                                    <td>{{ $ligne->libelle_ligne }}</td>
                                    <td>{{ $ligne->article?->uniteMesure?->ref ?? ($ligne->article_id ? '' : 'Forfait') }}</td>
                                    <td class="app-fw-bold">{{ trim($ligne->quantite_demandee) }} </td>
                                    @if($demandeApprovisionnement->statut == 'approuvée')
                                        <td class="app-fw-bold">{{ $ligne->quantite_approuvee }} </td>
                                    @endif 
                                    <td>{{ $ligne->commentaire }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            
            @if($demandeApprovisionnement->statut == 'en attente')
                <div class="row app-mt-4 no-print">
                    <div class="col-md-12">
                        <div class="app-d-flex app-justify-content-between">
                            <div>
                                <a href="{{ route('demande-approvisionnements.edit', $demandeApprovisionnement) }}" class="app-btn app-btn-warning app-btn-icon">
                                    <i class="fas fa-edit me-2"></i> Modifier
                                </a>
                                <button type="button" class="app-btn app-btn-danger app-btn-icon" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                    <i class="fas fa-trash me-2"></i> Supprimer
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                @if(auth()->user()->peutApprouverDemandeApprovisionnement())
                    <!-- Section d'approbation -->
                    <div class="app-card app-mt-4 no-print">
                        <div class="app-card-header">
                            <h3 class="app-card-title">
                                <i class="fas fa-check-circle me-2"></i>Approbation de la demande
                            </h3>
                        </div>
                        <div class="app-card-body">
                            <form id="form-approbation-da" action="{{ route('demande-approvisionnements.approve', $demandeApprovisionnement) }}" method="POST" class="app-mb-4">
                                @csrf
                                <h5 class="app-mb-3">Quantités à approuver :</h5>
                                <p class="text-muted small app-mb-3">Unité de mesure dans une colonne dédiée. Vous pouvez retirer une ligne avant approbation si besoin.</p>
                                <div class="app-table-responsive">
                                    <table class="app-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 12%;">Référence</th>
                                                <th style="width: 24%;">Désignation</th>
                                                <th style="width: 11%;" class="text-end">Qté demandée</th>
                                                <th style="width: 9%;">Unité</th>
                                                <th style="width: 13%;" class="text-end">Qté approuvée</th>
                                                <th style="width: 9%;" class="text-center">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbody-lignes-approbation">
                                            @foreach($demandeApprovisionnement->lignes as $ligne)
                                                <tr data-ligne-id="{{ $ligne->id }}">
                                                    <td>
                                                        @if($ligne->article)
                                                            {{ $ligne->article->reference }}
                                                        @else
                                                            <span class="app-badge app-badge-secondary">Prestation</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ $ligne->libelle_ligne }}</td>
                                                    <td class="text-end app-fw-bold">{{ rtrim(rtrim(number_format((float) $ligne->quantite_demandee, 3, ',', ' '), '0'), ',') }}</td>
                                                    <td><span class="app-badge app-badge-secondary">{{ $ligne->article?->uniteMesure?->ref ?? ($ligne->article_id ? 'u' : 'Forfait') }}</span></td>
                                                    <td class="text-end">
                                                        <input type="number"
                                                               name="quantite_approuvee[{{ $ligne->id }}]"
                                                               class="app-form-control text-end"
                                                               lang="en"
                                                               inputmode="decimal"
                                                               min="0"
                                                               step="0.001"
                                                               value="{{ rtrim(rtrim(number_format((float) $ligne->quantite_demandee, 3, '.', ''), '0'), '.') ?: '0' }}"
                                                               style="width: 120px; max-width: 100%; display: inline-block;"
                                                               required>
                                                    </td>
                                                    <td class="text-center">
                                                        <button type="button"
                                                                class="app-btn app-btn-outline-danger app-btn-sm btn-retirer-ligne-approbation"
                                                                title="Retirer cette ligne de la demande">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="app-mt-3">
                                    <button type="submit" class="app-btn app-btn-success">
                                        <i class="fas fa-check me-2"></i>Approuver la demande
                                    </button>
                                </div>
                            </form>
                            
                            <hr class="app-my-4">
                            
                            <form action="{{ route('demande-approvisionnements.reject', $demandeApprovisionnement) }}" method="POST">
                                @csrf
                                <h5 class="app-mb-3">Ou refuser la demande :</h5>
                                <div class="app-form-group app-mb-3">
                                    <label for="motif_rejet" class="app-form-label">
                                        <i class="fas fa-comment-alt me-2"></i>Motif du rejet <span class="text-danger">*</span>
                                    </label>
                                    <textarea name="motif_rejet" id="motif_rejet" class="app-form-control" rows="3" required placeholder="Veuillez indiquer la raison du rejet de cette demande..."></textarea>
                                </div>
                                <button type="submit" class="app-btn app-btn-danger">
                                    <i class="fas fa-times me-2"></i>Refuser la demande
                                </button>
                            </form>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>

<!-- Modal de suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel">
    <div class="modal-dialog">
        <div class="app-modal">
            <div class="app-modal-header">
                <h3 class="app-modal-title" id="deleteModalLabel">
                    <i class="fas fa-trash-alt me-2"></i>Confirmer la suppression
                </h3>
                <button type="button" class="app-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="app-modal-body">
                <p>Êtes-vous sûr de vouloir supprimer cette demande d'approvisionnement ?</p>
                <p class="app-fw-bold">Cette action est irréversible.</p>
            </div>
            <div class="app-modal-footer">
                <button type="button" class="app-btn app-btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Annuler
                </button>
                <form action="{{ route('demande-approvisionnements.destroy', $demandeApprovisionnement) }}" method="POST">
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



<style>
    @media print {
        .no-print {
            display: none !important;
        }
        
        body {
            padding: 0;
            margin: 0;
        }
        
        .container {
            width: 100%;
            max-width: 100%;
            padding: 0;
            margin: 0;
        }
        
        .app-card {
            border: none !important;
            box-shadow: none !important;
        }
        
        .app-table {
            width: 100%;
        }
        
        .app-badge {
            border: 1px solid #000;
            color: #000 !important;
            background-color: transparent !important;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Gérer l'accessibilité du modal de suppression
    const deleteModal = document.querySelector('#deleteModal');
    if (deleteModal) {
        // Quand le modal s'ouvre, supprimer aria-hidden
        deleteModal.addEventListener('shown.bs.modal', function() {
            this.removeAttribute('aria-hidden');
        });
    }

    const formAppro = document.getElementById('form-approbation-da');
    const tbodyAppro = document.getElementById('tbody-lignes-approbation');
    if (formAppro && tbodyAppro) {
        formAppro.querySelectorAll('.btn-retirer-ligne-approbation').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const tr = this.closest('tr');
                if (!tr) return;
                const ligneId = tr.getAttribute('data-ligne-id');
                if (tbodyAppro.querySelectorAll('tr').length <= 1) {
                    alert('Vous devez conserver au moins une ligne d\'article pour pouvoir approuver la demande.');
                    return;
                }
                if (!confirm('Retirer cette ligne de la demande avant approbation ?')) {
                    return;
                }
                const h = document.createElement('input');
                h.type = 'hidden';
                h.name = 'lignes_a_supprimer[]';
                h.value = ligneId;
                formAppro.appendChild(h);
                tr.remove();
            });
        });
    }
});
</script>
@endsection