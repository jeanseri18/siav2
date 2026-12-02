@extends('layouts.app')

@section('title', 'Détail de la demande de dépense')
@section('page-title', 'Détail de la demande de dépense')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('caisse.demande-liste') }}">Demandes de Dépenses</a></li>
<li class="breadcrumb-item active">Détail</li>
@endsection

@section('content')
@php
    $role = strtolower((string) Auth::user()->role);
    $typeBenefLabels = [
        'employe' => 'Employé',
        'fournisseur' => 'Fournisseur',
        'artisan' => 'Artisan',
    ];
    $typeBenef = $typeBenefLabels[$demande->type_beneficiaire] ?? ($demande->type_beneficiaire ?: '—');
    $moyenReglement = $demande->moyen_reglement ?: '—';
    if ($demande->moyen_reglement === 'BANQUE' && $demande->banque) {
        $moyenReglement = 'BANQUE — '.$demande->banque->nom;
    } elseif ($demande->moyen_reglement === 'JULAYA' && $demande->compteJulaya) {
        $moyenReglement = 'JULAYA — '.$demande->compteJulaya->nom;
    }
    $peutResponsable = $demande->statut === 'en_attente_responsable'
        && ((int) $demande->responsable_hierarchique_id === (int) Auth::id() || in_array($role, ['admin', 'dg'], true));
    $peutRaf = $demande->statut === 'approuve_responsable' && in_array($role, ['admin', 'dg', 'raf'], true);
    $peutDg = $demande->statut === 'approuve_raf' && in_array($role, ['admin', 'dg'], true);
@endphp

<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-file-invoice-dollar me-2"></i>Demande du {{ $demande->created_at->format('d/m/Y H:i') }}
            </h2>
            <div class="app-card-actions d-flex flex-wrap gap-1">
                <a href="{{ route('caisse.demande-liste') }}" class="app-btn app-btn-outline-secondary app-btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Retour
                </a>
                @if(auth()->user()->hasPermission('caisse.voirDemandeDepensePDF'))
                <a href="{{ route('caisse.voirDemandeDepensePDF', $demande->id) }}" target="_blank" class="app-btn app-btn-primary app-btn-sm">
                    <i class="fas fa-file-pdf me-1"></i> PDF
                </a>
                @endif
                @if($demande->peutGenererBonCommande() && (auth()->user()->hasPermission('bon-commandes.create') || auth()->user()->hasPermission('commande-bon.create')))
                    @php $bcLie = $demande->bonCommandeActif(); @endphp
                    @if($bcLie)
                        <a href="{{ route('bon-commandes.show', $bcLie) }}" class="app-btn app-btn-outline-primary app-btn-sm">
                            <i class="fas fa-file-invoice me-1"></i> Bon de commande
                        </a>
                    @else
                        <a href="{{ route('bon-commandes.create', ['demande_depense_id' => $demande->id]) }}" class="app-btn app-btn-info app-btn-sm">
                            <i class="fas fa-file-invoice me-1"></i> Générer BC
                        </a>
                    @endif
                @endif
                @if($peutResponsable)
                    <button type="button" class="app-btn app-btn-success app-btn-sm" onclick="approuverDemande({{ $demande->id }}, 'responsable', 'approuver')">
                        <i class="fas fa-check me-1"></i> Approuver
                    </button>
                    <button type="button" class="app-btn app-btn-danger app-btn-sm" onclick="approuverDemande({{ $demande->id }}, 'responsable', 'rejeter')">
                        <i class="fas fa-times me-1"></i> Rejeter
                    </button>
                @endif
                @if($peutRaf)
                    <button type="button" class="app-btn app-btn-success app-btn-sm" onclick="approuverDemande({{ $demande->id }}, 'raf', 'approuver')">
                        <i class="fas fa-check-double me-1"></i> Approuver
                    </button>
                    <button type="button" class="app-btn app-btn-danger app-btn-sm" onclick="approuverDemande({{ $demande->id }}, 'raf', 'rejeter')">
                        <i class="fas fa-times me-1"></i> Rejeter
                    </button>
                @endif
                @if($peutDg)
                    <button type="button" class="app-btn app-btn-success app-btn-sm" onclick="approuverDemande({{ $demande->id }}, 'dg', 'approuver')">
                        <i class="fas fa-stamp me-1"></i> Valider
                    </button>
                    <button type="button" class="app-btn app-btn-danger app-btn-sm" onclick="approuverDemande({{ $demande->id }}, 'dg', 'rejeter')">
                        <i class="fas fa-times me-1"></i> Rejeter
                    </button>
                @endif
            </div>
        </div>
        <div class="app-card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="text-muted">Demandeur</div>
                    <div class="fw-bold">{{ $demande->user ? trim($demande->user->prenom.' '.$demande->user->nom) : '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted">BU</div>
                    <div class="fw-bold">{{ $demande->bu?->nom ?: '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted">Montant</div>
                    <div class="fw-bold">{{ number_format($demande->montant, 0, ',', ' ') }} FCFA</div>
                </div>
                <div class="col-md-8">
                    <div class="text-muted">Objet</div>
                    <div>{{ $demande->objet ?: $demande->motif }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted">Statut</div>
                    <div>
                        @if($demande->statut == 'en_attente_responsable')
                            <span class="app-badge app-badge-warning app-badge-pill">En attente responsable</span>
                        @elseif($demande->statut == 'approuve_responsable')
                            <span class="app-badge app-badge-info app-badge-pill">Approuvé responsable</span>
                        @elseif($demande->statut == 'approuve_raf')
                            <span class="app-badge app-badge-primary app-badge-pill">Approuvé RAF</span>
                        @elseif($demande->statut == 'valide_dg')
                            <span class="app-badge app-badge-success app-badge-pill">Validée DG</span>
                        @elseif($demande->statut == 'validée')
                            <span class="app-badge app-badge-success app-badge-pill">Validée (caisse)</span>
                        @elseif(in_array($demande->statut, ['rejete', 'annulée'], true))
                            <span class="app-badge app-badge-danger app-badge-pill">{{ $demande->statut === 'annulée' ? 'Annulée' : 'Rejetée' }}</span>
                        @endif
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted">Bénéficiaire</div>
                    <div>{{ $typeBenef }} — {{ $demande->beneficiaire_libelle ?: '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted">Projet</div>
                    <div>{{ $demande->projet?->nom_projet ?: ($demande->projet_autre ?: '—') }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted">Règlement</div>
                    <div>{{ $demande->mode_paiement ?: '—' }} — {{ $moyenReglement }}</div>
                </div>
            </div>

            <h3 class="h6 mb-2">Lignes de la dépense</h3>
            <div class="app-table-responsive mb-4">
                <table class="app-table">
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Description</th>
                            <th>Unité</th>
                            <th class="text-end">Quantité</th>
                            <th class="text-end">Prix unitaire</th>
                            <th class="text-end">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($demande->lignes as $ligne)
                        <tr>
                            <td>{{ $ligne->numero_ligne }}</td>
                            <td>{{ $ligne->description }}</td>
                            <td>{{ $ligne->unite ?: '—' }}</td>
                            <td class="text-end">{{ number_format((float) $ligne->quantite, 3, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format((float) $ligne->prix_unitaire_ht, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format((float) $ligne->montant_ht, 0, ',', ' ') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted">Aucune ligne</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="row g-3">
                <div class="col-md-4">
                    <div class="text-muted">Responsable hiérarchique</div>
                    <div>{{ $demande->responsableHierarchique ? trim($demande->responsableHierarchique->prenom.' '.$demande->responsableHierarchique->nom) : '—' }}</div>
                    @if($demande->date_approbation_responsable)
                        <div class="small text-muted">Le {{ $demande->date_approbation_responsable->format('d/m/Y H:i') }}</div>
                    @endif
                    @if($demande->commentaire_responsable)
                        <div class="small">{{ $demande->commentaire_responsable }}</div>
                    @endif
                </div>
                <div class="col-md-4">
                    <div class="text-muted">RAF</div>
                    <div>{{ $demande->raf ? trim($demande->raf->prenom.' '.$demande->raf->nom) : '—' }}</div>
                    @if($demande->date_approbation_raf)
                        <div class="small text-muted">Le {{ $demande->date_approbation_raf->format('d/m/Y H:i') }}</div>
                    @endif
                    @if($demande->commentaire_raf)
                        <div class="small">{{ $demande->commentaire_raf }}</div>
                    @endif
                </div>
                <div class="col-md-4">
                    <div class="text-muted">DG</div>
                    <div>{{ $demande->valideParDg ? trim($demande->valideParDg->prenom.' '.$demande->valideParDg->nom) : '—' }}</div>
                    @if($demande->date_approbation_dg)
                        <div class="small text-muted">Le {{ $demande->date_approbation_dg->format('d/m/Y H:i') }}</div>
                    @endif
                    @if($demande->commentaire_dg)
                        <div class="small">{{ $demande->commentaire_dg }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="approbationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="approbationModalTitle">Approbation de la demande</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="approbationForm" method="POST">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="action" id="approbationAction">
                    <div class="mb-3">
                        <label for="commentaire" class="form-label">Commentaire (optionnel)</label>
                        <textarea class="form-control" name="commentaire" id="commentaire" rows="3" placeholder="Ajoutez un commentaire..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn" id="approbationSubmitBtn">Confirmer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function approuverDemande(demandeId, type, action) {
        const modal = new bootstrap.Modal(document.getElementById('approbationModal'));
        const form = document.getElementById('approbationForm');
        const title = document.getElementById('approbationModalTitle');
        const submitBtn = document.getElementById('approbationSubmitBtn');
        const actionInput = document.getElementById('approbationAction');

        if (type === 'responsable') {
            form.action = `{{ url('caisse/approuver-responsable') }}/${demandeId}`;
            title.textContent = action === 'approuver' ? 'Approuver la demande (Responsable)' : 'Rejeter la demande (Responsable)';
        } else if (type === 'raf') {
            form.action = `{{ url('caisse/approuver-raf') }}/${demandeId}`;
            title.textContent = action === 'approuver' ? 'Approuver la demande (RAF)' : 'Rejeter la demande (RAF)';
        } else if (type === 'dg') {
            form.action = `{{ url('caisse/valider-dg') }}/${demandeId}`;
            title.textContent = action === 'approuver' ? 'Valider la demande (DG)' : 'Rejeter la demande (DG)';
        }

        submitBtn.textContent = action === 'approuver' ? (type === 'dg' ? 'Valider' : 'Approuver') : 'Rejeter';
        submitBtn.className = action === 'approuver' ? 'btn btn-success' : 'btn btn-danger';
        actionInput.value = action;
        document.getElementById('commentaire').value = '';
        modal.show();
    }
</script>
@endpush
