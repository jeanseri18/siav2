{{-- Page Index - Liste des Demandes de Dépenses --}}
@extends('layouts.app')

@section('title', 'Demandes de Dépenses')
@section('page-title', 'Demandes de Dépenses')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('caisse.brouillard') }}">Caisse</a></li>
<li class="breadcrumb-item active">Demandes de Dépenses</li>
@endsection

@section('content')

<div class="app-fade-in">
    @php
        $ongletCourant = $onglet ?? 'en_cours';
        $afficherFiltres = in_array($ongletCourant, ['en_cours', 'termine'], true);
        $periodeChoisie = $periode ?? '';
        $filtreProjetId = $filtreProjetId ?? '';
        $filtreModePaiement = $filtreModePaiement ?? '';
        $filtreMoyenReglement = $filtreMoyenReglement ?? '';
        $dateDebut = $dateDebut ?? '';
        $dateFin = $dateFin ?? '';
    @endphp

    @if($afficherFiltres)
    <div class="app-card mb-3">
        <div class="app-card-header">
            <h2 class="app-card-title"><i class="fas fa-filter me-2"></i>Actions & filtres</h2>
        </div>
        <div class="app-card-body">
            <form method="GET" action="{{ route('caisse.demande-liste') }}" id="form-filtres-demandes-depenses">
                <input type="hidden" name="onglet" value="termine">
                <input type="hidden" name="statut" value="valide_dg">
                <input type="hidden" name="filtre_panel" value="1">

                <div class="d-flex gap-2 align-items-end flex-wrap mb-3">
                    <div style="min-width: 180px; flex: 1;">
                        <label for="projet_id" class="form-label">Projets</label>
                        <select name="projet_id" id="projet_id" class="form-select">
                            <option value="">Tous</option>
                            @foreach($projets ?? [] as $projet)
                            <option value="{{ $projet->id }}" {{ (string) $filtreProjetId === (string) $projet->id ? 'selected' : '' }}>
                                {{ $projet->nom_projet }}{{ $projet->ref_projet ? ' ('.$projet->ref_projet.')' : '' }}
                            </option>
                            @endforeach
                            <option value="autre" {{ (string) $filtreProjetId === 'autre' ? 'selected' : '' }}>Autre</option>
                        </select>
                    </div>
                    <div style="min-width: 160px; flex: 1;">
                        <label for="mode_paiement" class="form-label">Mode de paiement</label>
                        <select name="mode_paiement" id="mode_paiement" class="form-select">
                            <option value="">Tous</option>
                            @foreach($modesPaiement ?? [] as $mode)
                            <option value="{{ $mode->nom }}" {{ $filtreModePaiement === $mode->nom ? 'selected' : '' }}>
                                {{ $mode->nom }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div style="min-width: 160px;">
                        <label for="moyen_reglement" class="form-label">Moyen de règlement</label>
                        <select name="moyen_reglement" id="moyen_reglement" class="form-select">
                            <option value="">Tous</option>
                            <option value="CAISSE PHYSIQUE" {{ $filtreMoyenReglement === 'CAISSE PHYSIQUE' ? 'selected' : '' }}>CAISSE PHYSIQUE</option>
                            <option value="JULAYA" {{ $filtreMoyenReglement === 'JULAYA' ? 'selected' : '' }}>JULAYA</option>
                            <option value="BANQUE" {{ $filtreMoyenReglement === 'BANQUE' ? 'selected' : '' }}>BANQUE</option>
                        </select>
                    </div>
                    <div style="min-width: 150px;">
                        <label for="statut_filtre" class="form-label">Statut</label>
                        <select id="statut_filtre" class="form-select" disabled>
                            <option value="valide_dg" selected>Validé DG</option>
                        </select>
                    </div>
                </div>

                <div class="border rounded p-3 mb-3 bg-light">
                    <div class="form-label fw-semibold mb-2">
                        <i class="fas fa-calendar-alt me-1"></i>Période
                    </div>
                    <div class="d-flex gap-3 align-items-center flex-wrap">
                        <div class="form-check">
                            <input class="form-check-input periode-option" type="radio" name="periode" id="periode_aucune" value=""
                                {{ $periodeChoisie === '' ? 'checked' : '' }}>
                            <label class="form-check-label" for="periode_aucune">Toutes les dates</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input periode-option" type="radio" name="periode" id="periode_semaine" value="semaine_derniere"
                                {{ $periodeChoisie === 'semaine_derniere' ? 'checked' : '' }}>
                            <label class="form-check-label" for="periode_semaine">La semaine dernière</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input periode-option" type="radio" name="periode" id="periode_mois" value="mois_dernier"
                                {{ $periodeChoisie === 'mois_dernier' ? 'checked' : '' }}>
                            <label class="form-check-label" for="periode_mois">Le mois dernier</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input periode-option" type="radio" name="periode" id="periode_entre" value="entre"
                                {{ $periodeChoisie === 'entre' ? 'checked' : '' }}>
                            <label class="form-check-label" for="periode_entre">Entre :</label>
                        </div>
                        <div class="d-flex gap-2 align-items-center flex-wrap" id="periode-dates">
                            <input type="date" name="date_debut" id="date_debut" class="form-control" style="width: auto; min-width: 150px;"
                                value="{{ $dateDebut }}" {{ $periodeChoisie === 'entre' ? '' : 'disabled' }} placeholder="jj/mm/aaaa">
                            <span class="text-muted">et</span>
                            <input type="date" name="date_fin" id="date_fin" class="form-control" style="width: auto; min-width: 150px;"
                                value="{{ $dateFin }}" {{ $periodeChoisie === 'entre' ? '' : 'disabled' }} placeholder="jj/mm/aaaa">
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <button type="submit" class="app-btn app-btn-primary">Appliquer</button>
                    <a href="{{ route('caisse.demande-liste', ['onglet' => $ongletCourant]) }}" class="app-btn app-btn-outline-secondary">Réinitialiser</a>
                    <a href="{{ route('sublayouts_caisse') }}" class="app-btn app-btn-secondary">Retour</a>
                </div>
            </form>
        </div>
    </div>
    @endif

    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-money-bill-wave me-2"></i>Liste des Demandes de Dépenses
            </h2>
            <div class="app-card-actions">
                @if(auth()->user()->hasPermission('caisse.demandesEnAttente'))
                <a href="{{ route('caisse.demandesEnAttente') }}" class="app-btn app-btn-outline-warning">
                    <i class="fas fa-clock me-1"></i> Demandes en attente
                </a>
                @endif
            </div>
        </div>

        <div class="app-card-body">
            @php
                $wrapFormEncaisse = $peutEnregistrerDepensesEnCaisse ?? false;
            @endphp
            @if($wrapFormEncaisse)
                <div class="alert alert-info d-flex align-items-start gap-2 mb-3" role="alert">
                    <i class="fas fa-info-circle mt-1"></i>
                    <div>
                        <strong>Enregistrement caisse</strong> — Les approbations (responsable, RAF) et la validation DG ne modifient pas le solde.
                        Cochez une ou plusieurs lignes au statut <strong>Validée DG</strong>, puis cliquez sur <strong>Enregistrer en caisse</strong> pour créer les sorties au <strong>brouillard de la BU de la demande</strong> et mettre à jour les soldes (recalcul automatique).
                    </div>
                </div>
                <form action="{{ route('caisse.enregistrerDepensesEnCaisse') }}" method="POST" id="formEncaissementDepenses" onsubmit="return validerSelectionDepensesCaisse();" class="d-none">
                    @csrf
                </form>
                <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
                    <button type="submit" class="app-btn app-btn-success" id="btnEnregistrerDepensesCaisse" disabled form="formEncaissementDepenses">
                        <i class="fas fa-cash-register me-1"></i> Enregistrer en caisse (sélection)
                    </button>
                </div>
            @endif

            @include('partials.stock-statut-tabs', [
                'ongletCourant' => $ongletCourant,
                'routeName' => 'caisse.demande-liste',
                'counts' => $counts ?? [],
                'labelTermine' => 'Validée',
            ])

            <div class="app-table-responsive">
            <table id="Table" class="app-table">
                <thead>
                    <tr>
                        @if($wrapFormEncaisse)
                            <th class="text-center" style="width: 44px;" data-orderable="false">
                                <input type="checkbox" id="demandeDepenseCheckAll" class="form-check-input" title="Tout sélectionner (lignes éligibles)">
                            </th>
                        @endif
                        <th>Date</th>
                        <th>Demandeur</th>
                        <th>BU</th>
                        <th>Montant</th>
                        <th>Objet de la demande</th>
                        <th>Type de bénéficiaire</th>
                        <th>Bénéficiaire</th>
                        <th>Projet</th>
                        <th>Mode paiement</th>
                        <th>Moyen de règlement</th>
                        <th>Responsable</th>
                        <th>RAF</th>
                        <th>Statut</th>
                        <th style="width: 250px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php $payloadsModif = []; @endphp
                    @foreach($demandesDepenses as $demande)
                        @php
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
                        @endphp
                        <tr>
                            @if($wrapFormEncaisse)
                                <td class="text-center align-middle">
                                    @if($demande->statut == 'valide_dg')
                                        <input type="checkbox" class="form-check-input js-depense-caisse-cb" name="demande_ids[]" value="{{ $demande->id }}" form="formEncaissementDepenses">
                                    @endif
                                </td>
                            @endif
                            <td data-order="{{ optional($demande->created_at)->format('Y-m-d H:i:s') }}">{{ $demande->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $demande->user ? $demande->user->nom . ' ' . $demande->user->prenom : 'N/A' }}</td>
                            <td>{{ $demande->bu ? $demande->bu->nom : 'N/A' }}</td>
                            <td class="app-fw-bold">{{ number_format($demande->montant, 0, ',', ' ') }} FCFA</td>
                            <td>{{ $demande->objet ?: $demande->motif }}</td>
                            <td>{{ $typeBenef }}</td>
                            <td>{{ $demande->beneficiaire_libelle ?: '—' }}</td>
                            <td>{{ $demande->projet?->nom_projet ?: ($demande->projet_autre ?: '—') }}</td>
                            <td>{{ $demande->mode_paiement ?: '—' }}</td>
                            <td>{{ $moyenReglement }}</td>
                            <td>{{ $demande->responsableHierarchique ? $demande->responsableHierarchique->nom . ' ' . $demande->responsableHierarchique->prenom : 'N/A' }}</td>
                            <td>{{ $demande->raf ? $demande->raf->nom . ' ' . $demande->raf->prenom : 'N/A' }}</td>
                            <td>
                                @if($demande->statut == 'en_attente_responsable')
                                    <span class="app-badge app-badge-warning app-badge-pill">
                                        <i class="fas fa-clock me-1"></i> En attente responsable
                                    </span>
                                @elseif($demande->statut == 'approuve_responsable')
                                    <span class="app-badge app-badge-info app-badge-pill">
                                        <i class="fas fa-user-check me-1"></i> Approuvé responsable
                                    </span>
                                @elseif($demande->statut == 'approuve_raf')
                                    <span class="app-badge app-badge-primary app-badge-pill">
                                        <i class="fas fa-check-double me-1"></i> Approuvé RAF
                                    </span>
                                @elseif($demande->statut == 'valide_dg')
                                    <span class="app-badge app-badge-success app-badge-pill">
                                        <i class="fas fa-stamp me-1"></i> Validée DG
                                    </span>
                                @elseif($demande->statut == 'validée')
                                    <span class="app-badge app-badge-success app-badge-pill">
                                        <i class="fas fa-check-circle me-1"></i> Validée (caisse)
                                    </span>
                                @elseif($demande->statut == 'rejete')
                                    <span class="app-badge app-badge-danger app-badge-pill">
                                        <i class="fas fa-times-circle me-1"></i> Rejetée
                                    </span>
                                @elseif($demande->statut == 'annulée')
                                    <span class="app-badge app-badge-danger app-badge-pill">
                                        <i class="fas fa-times-circle me-1"></i> Annulée
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="app-d-flex app-gap-1 flex-wrap">
                                    <a href="{{ route('caisse.voirDemandeDepense', $demande->id) }}" class="app-btn app-btn-outline-primary app-btn-sm app-btn-icon" title="Voir le détail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('caisse.voirDemandeDepensePDF', $demande->id) }}" target="_blank" class="app-btn app-btn-primary app-btn-sm app-btn-icon" title="Voir en PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    @if((int) $demande->user_id === (int) Auth::id())
                                        @if($demande->statut === 'en_attente_responsable')
                                            @php
                                                $payloadModif = [
                                                    'id' => $demande->id,
                                                    'mois' => $demande->mois,
                                                    'objet' => $demande->objet ?: $demande->motif,
                                                    'type_beneficiaire' => $demande->type_beneficiaire,
                                                    'beneficiaire_id' => $demande->beneficiaire_id,
                                                    'projet_id' => $demande->projet_autre ? 'autre' : $demande->projet_id,
                                                    'projet_autre' => $demande->projet_autre,
                                                    'mode_paiement' => $demande->mode_paiement,
                                                    'banque_id' => $demande->banque_id,
                                                    'compte_julaya_id' => $demande->compte_julaya_id,
                                                    'date_emission' => optional($demande->date_emission)->format('Y-m-d\TH:i'),
                                                    'responsable_hierarchique_id' => $demande->responsable_hierarchique_id,
                                                    'lignes' => $demande->lignes->map(function ($ligne) {
                                                        return [
                                                            'description' => $ligne->description,
                                                            'unite' => $ligne->unite,
                                                            'quantite' => (float) $ligne->quantite,
                                                            'prix_unitaire' => (float) $ligne->prix_unitaire_ht,
                                                        ];
                                                    })->values(),
                                                ];
                                            @endphp
                                            @php $payloadsModif[(string) $demande->id] = $payloadModif; @endphp
                                            <button type="button" class="app-btn app-btn-warning app-btn-sm" title="Modifier" onclick="event.stopPropagation(); ouvrirModificationDepense({{ (int) $demande->id }})">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                        @elseif(in_array($demande->statut, ['approuve_responsable', 'approuve_raf', 'valide_dg', 'validée'], true))
                                            <button type="button" class="app-btn app-btn-secondary app-btn-sm" disabled title="Modification impossible : le responsable a déjà approuvé">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                        @endif
                                    @endif
                                    @if($demande->statut == 'en_attente_responsable' && ($demande->responsable_hierarchique_id == Auth::id() || in_array(Auth::user()->role, ['admin', 'dg'])))
                                        <button type="button" class="app-btn app-btn-success app-btn-sm" onclick="approuverDemande({{ $demande->id }}, 'responsable', 'approuver')" title="Approuver">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="button" class="app-btn app-btn-danger app-btn-sm" onclick="approuverDemande({{ $demande->id }}, 'responsable', 'rejeter')" title="Rejeter">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    @endif
                                    @if($demande->statut == 'approuve_responsable' && in_array(strtolower((string) Auth::user()->role), ['admin', 'dg', 'raf'], true))
                                        <button type="button" class="app-btn app-btn-success app-btn-sm" onclick="approuverDemande({{ $demande->id }}, 'raf', 'approuver')" title="Approuver RAF">
                                            <i class="fas fa-check-double"></i>
                                        </button>
                                        <button type="button" class="app-btn app-btn-danger app-btn-sm" onclick="approuverDemande({{ $demande->id }}, 'raf', 'rejeter')" title="Rejeter RAF">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    @endif
                                    @if($demande->statut == 'approuve_raf' && in_array(strtolower((string) Auth::user()->role), ['admin', 'dg'], true))
                                        <button type="button" class="app-btn app-btn-success app-btn-sm" onclick="approuverDemande({{ $demande->id }}, 'dg', 'approuver')" title="Valider (DG)">
                                            <i class="fas fa-stamp"></i>
                                        </button>
                                        <button type="button" class="app-btn app-btn-danger app-btn-sm" onclick="approuverDemande({{ $demande->id }}, 'dg', 'rejeter')" title="Rejeter (DG)">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    @endif
                                    @if($demande->peutGenererBonCommande() && (auth()->user()->hasPermission('bon-commandes.create') || auth()->user()->hasPermission('commande-bon.create')))
                                        @php $bcLie = $demande->bonCommandeActif(); @endphp
                                        @if($bcLie)
                                            <a href="{{ route('bon-commandes.show', $bcLie) }}" class="app-btn app-btn-outline-primary app-btn-sm" title="Voir le bon de commande {{ $bcLie->reference }}">
                                                <i class="fas fa-file-invoice me-1"></i> BC
                                            </a>
                                        @else
                                            <a href="{{ route('bon-commandes.create', ['demande_depense_id' => $demande->id]) }}" class="app-btn app-btn-info app-btn-sm" title="Générer un bon de commande">
                                                <i class="fas fa-file-invoice me-1"></i> Générer BC
                                            </a>
                                        @endif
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
</div>

<!-- Modal d'approbation -->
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

<div class="modal fade" id="modifierDepenseModal" tabindex="-1" aria-labelledby="modifierDepenseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modifierDepenseModalLabel">Modifier la demande de dépense</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                @include('caisse.partials.demande-depense-form')
            </div>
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
    let ligneCounter = 0;
    const modifierDepenseUrl = @json(url('caisse/modifier-demande-depense'));
    const demandesDepenseAModifier = @json($payloadsModif ?? []);

    function ajouterLigne() {
        ligneCounter++;
        const tbody = document.getElementById('lignes_depense_body');
        const template = document.getElementById('ligne_template');
        if (!tbody || !template) return;
        const newRow = template.cloneNode(true);
        newRow.id = 'ligne_' + ligneCounter;
        newRow.querySelector('.ligne-numero').textContent = tbody.children.length + 1;
        newRow.querySelectorAll('input, select, textarea').forEach(function (input) {
            const name = input.getAttribute('name');
            if (!name) return;
            input.setAttribute('name', name.replace(/\[\d+\]/, '[' + ligneCounter + ']'));
            if (input.tagName === 'SELECT') {
                input.selectedIndex = 0;
            } else {
                input.value = '';
            }
        });
        const qte = newRow.querySelector('.quantite-input');
        if (qte) qte.value = '1';
        const prix = newRow.querySelector('.prix-input');
        if (prix) prix.value = '0';
        const desc = newRow.querySelector('.designation-input');
        if (desc) desc.value = '';
        newRow.querySelector('.ligne-total').textContent = '0.00';
        tbody.appendChild(newRow);
        calculerTotalGeneral();
    }

    function supprimerLigne(button) {
        const row = button.closest('tr');
        const tbody = document.getElementById('lignes_depense_body');
        if (tbody.children.length > 1) {
            row.remove();
            tbody.querySelectorAll('tr').forEach(function (r, index) {
                r.querySelector('.ligne-numero').textContent = index + 1;
            });
            calculerTotalGeneral();
        } else {
            alert('Vous devez conserver au moins une ligne de dépense.');
        }
    }

    function calculerTotal(input) {
        const row = input.closest('tr');
        const quantite = parseFloat(row.querySelector('.quantite-input').value) || 0;
        const prix = parseFloat(row.querySelector('.prix-input').value) || 0;
        row.querySelector('.ligne-total').textContent = (quantite * prix).toFixed(2);
        calculerTotalGeneral();
    }

    function calculerTotalGeneral() {
        let total = 0;
        document.querySelectorAll('#lignes_depense_body .ligne-total').forEach(function (el) {
            total += parseFloat(el.textContent) || 0;
        });
        const totalEl = document.getElementById('total_general');
        const montantEl = document.getElementById('montant_total');
        if (totalEl) totalEl.textContent = total.toFixed(2);
        if (montantEl) montantEl.value = total.toFixed(2);
    }

    function remplirLignesDepense(lignes) {
        const tbody = document.getElementById('lignes_depense_body');
        if (!tbody) return;
        while (tbody.children.length > 1) {
            tbody.removeChild(tbody.lastChild);
        }
        const rows = lignes && lignes.length ? lignes : [{ description: '', unite: '', quantite: 1, prix_unitaire: 0 }];
        rows.forEach(function (ligne, index) {
            if (index > 0) ajouterLigne();
            const row = tbody.children[index];
            row.querySelector('.designation-input').value = ligne.description || '';
            const unite = row.querySelector('.unite-input');
            if (unite) unite.value = ligne.unite || '';
            row.querySelector('.quantite-input').value = ligne.quantite ?? 1;
            row.querySelector('.prix-input').value = ligne.prix_unitaire ?? 0;
            calculerTotal(row.querySelector('.quantite-input'));
        });
    }

    function valeurChamp(id, valeur) {
        const el = document.getElementById(id);
        if (el) el.value = valeur == null ? '' : valeur;
        return el;
    }

    function ouvrirModificationDepense(id) {
        const data = demandesDepenseAModifier[id] || demandesDepenseAModifier[String(id)];
        const modalEl = document.getElementById('modifierDepenseModal');
        const form = document.getElementById('demandeDepenseForm');
        if (!data || !modalEl || !form) return;
        if (modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }

        form.action = modifierDepenseUrl + '/' + data.id;
        const label = document.getElementById('demandeDepenseSubmitLabel');
        if (label) label.textContent = 'Enregistrer les modifications';

        try {
            const moisSelect = document.getElementById('mois_demande');
            const moisHidden = form.querySelector('input[name="mois"]');
            const moisVisible = document.getElementById('mois_demande_visible');
            if (moisSelect) moisSelect.value = data.mois || '';
            if (moisHidden) moisHidden.value = data.mois || moisHidden.value;
            if (moisVisible) moisVisible.value = data.mois || moisVisible.value;

            valeurChamp('objet_demande', data.objet || '');
            valeurChamp('projet_id', data.projet_id || '');
            if (typeof ddToggleProjetAutre === 'function') ddToggleProjetAutre();
            if (String(data.projet_id) === 'autre') valeurChamp('projet_autre', data.projet_autre || '');
            valeurChamp('type_beneficiaire', data.type_beneficiaire || '');
            if (typeof ddBeneficiaireOnTypeChange === 'function') ddBeneficiaireOnTypeChange();
            valeurChamp('beneficiaire_id', data.beneficiaire_id || '');
            if (typeof ddBeneficiaireOnSelect === 'function') ddBeneficiaireOnSelect();

            valeurChamp('mode_paiement', data.mode_paiement || '');
            if (typeof ddUpdateMoyenReglement === 'function') ddUpdateMoyenReglement();
            valeurChamp('banque_id', data.banque_id || '');
            valeurChamp('compte_julaya_id', data.compte_julaya_id || '');
            valeurChamp('date_emission', data.date_emission || '');
            remplirLignesDepense(data.lignes || []);
        } catch (err) {
            console.error(err);
        }

        setTimeout(function () {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }, 0);
    }

    $(document).ready(function () {
        $('#Table').DataTable({
            responsive: {
                details: { type: 'inline', target: 0 }
            },
            dom: '<"dt-header"Bf>rt<"dt-footer"ip>',
            @if($wrapFormEncaisse ?? false)
            order: [[1, 'desc']],
            columnDefs: [
                { orderable: false, searchable: false, targets: 0 },
                { type: 'string', targets: 1 }
            ],
            @else
            order: [[0, 'desc']],
            @endif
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

        @if($wrapFormEncaisse ?? false)
        (function () {
            function updateDepenseCaisseSubmitBtn() {
                const n = document.querySelectorAll('input.js-depense-caisse-cb:checked').length;
                const btn = document.getElementById('btnEnregistrerDepensesCaisse');
                if (btn) {
                    btn.disabled = n === 0;
                }
            }
            const checkAll = document.getElementById('demandeDepenseCheckAll');
            if (checkAll) {
                checkAll.addEventListener('change', function () {
                    document.querySelectorAll('input.js-depense-caisse-cb').forEach(function (cb) {
                        cb.checked = checkAll.checked;
                    });
                    updateDepenseCaisseSubmitBtn();
                });
            }
            document.getElementById('Table')?.addEventListener('change', function (e) {
                if (e.target && e.target.classList.contains('js-depense-caisse-cb')) {
                    updateDepenseCaisseSubmitBtn();
                }
            });
        })();
        @endif
    });

    function validerSelectionDepensesCaisse() {
        @if($wrapFormEncaisse ?? false)
        const n = document.querySelectorAll('input.js-depense-caisse-cb:checked').length;
        if (n === 0) {
            alert('Veuillez cocher au moins une demande au statut « Validée DG ».');
            return false;
        }
        return confirm('Enregistrer ' + n + ' dépense(s) au brouillard de caisse et mettre à jour les soldes des BU concernées ?');
        @else
        return false;
        @endif
    }

    // Fonction pour gérer les approbations
    function approuverDemande(demandeId, type, action) {
        const modal = new bootstrap.Modal(document.getElementById('approbationModal'));
        const form = document.getElementById('approbationForm');
        const title = document.getElementById('approbationModalTitle');
        const submitBtn = document.getElementById('approbationSubmitBtn');
        const actionInput = document.getElementById('approbationAction');
        
        // Configurer le formulaire selon le type et l'action
        if (type === 'responsable') {
            form.action = `{{ url('caisse/approuver-responsable') }}/${demandeId}`;
            if (action === 'approuver') {
                title.textContent = 'Approuver la demande (Responsable)';
                submitBtn.textContent = 'Approuver';
                submitBtn.className = 'btn btn-success';
            } else {
                title.textContent = 'Rejeter la demande (Responsable)';
                submitBtn.textContent = 'Rejeter';
                submitBtn.className = 'btn btn-danger';
            }
        } else if (type === 'raf') {
            form.action = `{{ url('caisse/approuver-raf') }}/${demandeId}`;
            if (action === 'approuver') {
                title.textContent = 'Approuver la demande (RAF)';
                submitBtn.textContent = 'Approuver';
                submitBtn.className = 'btn btn-success';
            } else {
                title.textContent = 'Rejeter la demande (RAF)';
                submitBtn.textContent = 'Rejeter';
                submitBtn.className = 'btn btn-danger';
            }
        } else if (type === 'dg') {
            form.action = `{{ url('caisse/valider-dg') }}/${demandeId}`;
            if (action === 'approuver') {
                title.textContent = 'Valider la demande (DG)';
                submitBtn.textContent = 'Valider';
                submitBtn.className = 'btn btn-success';
            } else {
                title.textContent = 'Rejeter la demande (DG)';
                submitBtn.textContent = 'Rejeter';
                submitBtn.className = 'btn btn-danger';
            }
        }
        
        actionInput.value = action;
        document.getElementById('commentaire').value = '';
        modal.show();
    }

    (function () {
        const dateDebut = document.getElementById('date_debut');
        const dateFin = document.getElementById('date_fin');
        const options = document.querySelectorAll('.periode-option');
        if (!options.length) return;

        function syncPeriodeDates() {
            const selected = document.querySelector('.periode-option:checked');
            const entre = selected && selected.value === 'entre';
            if (dateDebut) dateDebut.disabled = !entre;
            if (dateFin) dateFin.disabled = !entre;
            if (entre && dateDebut && !dateDebut.value) dateDebut.focus();
        }

        options.forEach(function (opt) {
            opt.addEventListener('change', syncPeriodeDates);
        });
        syncPeriodeDates();
    })();
</script>
@endpush
@endsection