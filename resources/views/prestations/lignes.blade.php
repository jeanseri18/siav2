@extends('layouts.app')

@section('title', 'Lignes de Prestation')

@section('content')
<div class="container-fluid">
    @if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
    @endif
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-1">
                        <i class="fas fa-list me-2"></i>Lignes de Prestation
                    </h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('prestations.index') }}">Prestations</a></li>
                            <li class="breadcrumb-item active">Lignes</li>
                        </ol>
                    </nav>
                </div>
                <div>
                    <a href="{{ route('prestations.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Retour
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Affichage des catégories, sous-catégories et rubriques dans un tableau -->
    @if($dqe)
    <form action="{{ route('prestations.storeLignes', $prestation->id) }}" method="POST" id="formLignesPrestation">
        @csrf
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-folder-tree me-2"></i>Structure du DQE - {{ $dqe->reference }}
                </h5>
            </div>
            <div class="card-body">
                @if(($lignesOrphelines ?? collect())->isNotEmpty())
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        {{ $lignesOrphelines->count() }} ligne(s) déjà enregistrée(s) en dehors de la structure actuelle du DQE.
                    </div>
                    @foreach($lignesOrphelines as $ligneSauvee)
                        <div class="ligne-prestation card mb-2 border-success" data-lot="hors">
                            <div class="card-body">
                                <div class="row align-items-end">
                                    <input type="hidden" name="lignes[orpheline_{{ $ligneSauvee->id }}][id]" value="{{ $ligneSauvee->id }}">
                                    <input type="hidden" name="lignes[orpheline_{{ $ligneSauvee->id }}][id_rubrique]" value="{{ $ligneSauvee->id_rubrique }}">
                                    <div class="col-md-3">
                                        <label class="form-label">Désignation</label>
                                        <input type="text" class="form-control form-control-sm" name="lignes[orpheline_{{ $ligneSauvee->id }}][designation]" value="{{ $ligneSauvee->designation }}" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Unité</label>
                                        <input type="text" class="form-control form-control-sm" name="lignes[orpheline_{{ $ligneSauvee->id }}][unite]" value="{{ $ligneSauvee->unite }}" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Quantité</label>
                                        <input type="number" step="0.01" class="form-control form-control-sm quantite-input" name="lignes[orpheline_{{ $ligneSauvee->id }}][quantite]" value="{{ $ligneSauvee->quantite }}" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Coût unitaire</label>
                                        <input type="number" step="0.01" class="form-control form-control-sm cout-input" name="lignes[orpheline_{{ $ligneSauvee->id }}][cout_unitaire]" value="{{ $ligneSauvee->cout_unitaire }}" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Montant</label>
                                        <input type="text" class="form-control form-control-sm montant-display" value="{{ number_format((float) $ligneSauvee->montant, 2, ',', ' ') }} FCFA" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
                @php $totalGeneralLots = 0; @endphp
                @if($categories && $categories->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <tbody>
                                @foreach($categories as $categorie)
                                    @php
                                        $sousTotalLot = 0;
                                        foreach ($categorie->sousCategories ?? [] as $sousCategorieTotal) {
                                            foreach ($sousCategorieTotal->rubriques ?? [] as $rubriqueTotal) {
                                                foreach ($lignesExistantes[(string) $rubriqueTotal->id] ?? [] as $ligneTotal) {
                                                    $sousTotalLot += (float) $ligneTotal->montant;
                                                }
                                            }
                                        }
                                        $totalGeneralLots += $sousTotalLot;
                                    @endphp
                                    <!-- Ligne Catégorie -->
                                    <tr class="table-primary">
                                        <td colspan="2">
                                            <i class="fas fa-folder me-2"></i>
                                            <strong>{{ $categorie->nom }}</strong>
                                        </td>
                                    </tr>
                                    
                                    @if($categorie->sousCategories && $categorie->sousCategories->count() > 0)
                                        @foreach($categorie->sousCategories as $sousCategorie)
                                            <!-- Ligne Sous-catégorie -->
                                            <tr class="table-info">
                                                <td colspan="2" class="ps-4">
                                                    <i class="fas fa-folder-open me-2"></i>
                                                    {{ $sousCategorie->nom }}
                                                </td>
                                            </tr>
                                            
                                            @if($sousCategorie->rubriques && $sousCategorie->rubriques->count() > 0)
                                                @foreach($sousCategorie->rubriques as $rubrique)
                                                    @php
                                                        $lignesRubrique = $lignesExistantes[(string) $rubrique->id] ?? collect();
                                                        $rubriqueOuverte = $lignesRubrique->isNotEmpty();
                                                    @endphp
                                                    <!-- Ligne Rubrique avec checkbox -->
                                                    <tr>
                                                        <td class="ps-5" colspan="2">
                                                            <div class="form-check">
                                                                <input class="form-check-input rubrique-checkbox" 
                                                                       type="checkbox" 
                                                                       id="rubrique_{{ $rubrique->id }}"
                                                                       onchange="toggleLignesForm({{ $rubrique->id }})"
                                                                       {{ $rubriqueOuverte ? 'checked' : '' }}>
                                                                <label class="form-check-label" for="rubrique_{{ $rubrique->id }}">
                                                                    <i class="fas fa-file-alt me-2 text-secondary"></i>
                                                                    {{ $rubrique->nom }}
                                                                    @if($rubriqueOuverte)
                                                                        <span class="badge bg-success ms-2">{{ $lignesRubrique->count() }} ligne(s) enregistrée(s)</span>
                                                                    @endif
                                                                </label>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    
                                                    <!-- Formulaire pour les lignes de prestation (ouvert si des lignes existent) -->
                                                    <tr id="lignes_form_{{ $rubrique->id }}" class="lignes-form-row" style="{{ $rubriqueOuverte ? '' : 'display: none;' }}">
                                                        <td colspan="2" class="ps-5 bg-light">
                                                            <div class="p-3">
                                                                <h6 class="mb-3">
                                                                    <i class="fas fa-list me-2 text-primary"></i>
                                                                    Lignes du DQE pour : {{ $rubrique->nom }}
                                                                </h6>
                                                                
                                                                @if($lignesRubrique->isNotEmpty())
                                                                    <div class="alert alert-success mb-3">
                                                                        <i class="fas fa-check-circle me-2"></i>
                                                                        {{ $lignesRubrique->count() }} ligne(s) déjà enregistrée(s) pour cette rubrique.
                                                                    </div>
                                                                    <div id="lignes_sauvees_{{ $rubrique->id }}" class="mb-3" data-lot="{{ $categorie->id }}">
                                                                        @foreach($lignesRubrique as $ligneSauvee)
                                                                            <div id="ligne_{{ $rubrique->id }}_saved_{{ $ligneSauvee->id }}" class="ligne-prestation card mb-2 border-success" data-lot="{{ $categorie->id }}">
                                                                                <div class="card-body">
                                                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                                                        <span class="badge bg-success">Ligne enregistrée</span>
                                                                                    </div>
                                                                                    <div class="row align-items-end">
                                                                                        <input type="hidden" name="lignes[{{ $rubrique->id }}_saved_{{ $ligneSauvee->id }}][id]" value="{{ $ligneSauvee->id }}">
                                                                                        <input type="hidden" name="lignes[{{ $rubrique->id }}_saved_{{ $ligneSauvee->id }}][id_rubrique]" value="{{ $rubrique->id }}">
                                                                                        <div class="col-md-3">
                                                                                            <label class="form-label">Désignation <span class="text-danger">*</span></label>
                                                                                            <input type="text" class="form-control form-control-sm" name="lignes[{{ $rubrique->id }}_saved_{{ $ligneSauvee->id }}][designation]" value="{{ $ligneSauvee->designation }}" required>
                                                                                        </div>
                                                                                        <div class="col-md-2">
                                                                                            <label class="form-label">Unité <span class="text-danger">*</span></label>
                                                                                            <input type="text" class="form-control form-control-sm" name="lignes[{{ $rubrique->id }}_saved_{{ $ligneSauvee->id }}][unite]" value="{{ $ligneSauvee->unite }}" required>
                                                                                        </div>
                                                                                        <div class="col-md-2">
                                                                                            <label class="form-label">Quantité <span class="text-danger">*</span></label>
                                                                                            <input type="number" step="0.01" class="form-control form-control-sm quantite-input" name="lignes[{{ $rubrique->id }}_saved_{{ $ligneSauvee->id }}][quantite]" value="{{ $ligneSauvee->quantite }}" onchange="calculerMontant({{ $rubrique->id }}, 'saved_{{ $ligneSauvee->id }}')" required>
                                                                                        </div>
                                                                                        <div class="col-md-2">
                                                                                            <label class="form-label">Coût unitaire <span class="text-danger">*</span></label>
                                                                                            <input type="number" step="0.01" class="form-control form-control-sm cout-input" name="lignes[{{ $rubrique->id }}_saved_{{ $ligneSauvee->id }}][cout_unitaire]" value="{{ $ligneSauvee->cout_unitaire }}" onchange="calculerMontant({{ $rubrique->id }}, 'saved_{{ $ligneSauvee->id }}')" required>
                                                                                        </div>
                                                                                        <div class="col-md-2">
                                                                                            <label class="form-label">Montant</label>
                                                                                            <input type="text" class="form-control form-control-sm montant-display" id="montant_{{ $rubrique->id }}_saved_{{ $ligneSauvee->id }}" value="{{ number_format((float) $ligneSauvee->montant, 2, ',', ' ') }} FCFA" readonly style="background-color: #e9ecef;">
                                                                                        </div>
                                                                                        <div class="col-md-1">
                                                                                            <button type="button" class="btn btn-sm btn-danger" onclick="supprimerLigne({{ $rubrique->id }}, 'saved_{{ $ligneSauvee->id }}')">
                                                                                                <i class="fas fa-trash"></i>
                                                                                            </button>
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        @endforeach
                                                                    </div>
                                                                @endif

                                                                <!-- Lignes DQE existantes -->
                                                                @if($lignesRubrique->isEmpty() && $rubrique->dqeLignes && $rubrique->dqeLignes->count() > 0)
                                                                    <div class="alert alert-info mb-3">
                                                                        <i class="fas fa-info-circle me-2"></i>
                                                                        {{ $rubrique->dqeLignes->count() }} ligne(s) trouvée(s) dans le DQE. Vous pouvez les modifier avant l'enregistrement.
                                                                    </div>
                                                                    
                                                                    <div id="lignes_dqe_container_{{ $rubrique->id }}" class="mb-3" data-lot="{{ $categorie->id }}">
                                                                        @foreach($rubrique->dqeLignes as $indexDqe => $ligneDqe)
                                                                            <div id="ligne_{{ $rubrique->id }}_dqe_{{ $indexDqe }}" class="ligne-prestation card mb-2 border-primary" data-lot="{{ $categorie->id }}">
                                                                                <div class="card-body">
                                                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                                                        <span class="badge bg-primary">Ligne DQE</span>
                                                                                        <small class="text-muted">Code: {{ $ligneDqe->code }}</small>
                                                                                    </div>
                                                                                    <div class="row align-items-end">
                                                                                        <input type="hidden" name="lignes[{{ $rubrique->id }}_dqe_{{ $indexDqe }}][id_rubrique]" value="{{ $rubrique->id }}">
                                                                                        
                                                                                        <div class="col-md-3">
                                                                                            <label class="form-label">Désignation <span class="text-danger">*</span></label>
                                                                                            <input type="text" 
                                                                                                   class="form-control form-control-sm" 
                                                                                                   name="lignes[{{ $rubrique->id }}_dqe_{{ $indexDqe }}][designation]" 
                                                                                                   value="{{ $ligneDqe->designation }}"
                                                                                                   required>
                                                                                        </div>
                                                                                        
                                                                        <div class="col-md-2">
                                                                            <label class="form-label">Unité <span class="text-danger">*</span></label>
                                                                            <input type="text" 
                                                                                   class="form-control form-control-sm" 
                                                                                   name="lignes[{{ $rubrique->id }}_dqe_{{ $indexDqe }}][unite]" 
                                                                                   value="{{ $ligneDqe->unite }}"
                                                                                   readonly
                                                                                   style="background-color: #e9ecef;"
                                                                                   required>
                                                                        </div>
                                                                                        
                                                                        <div class="col-md-2">
                                                                            <label class="form-label">Quantité <span class="text-danger">*</span></label>
                                                                            <input type="number" 
                                                                                   step="0.01" 
                                                                                   class="form-control form-control-sm quantite-input" 
                                                                                   name="lignes[{{ $rubrique->id }}_dqe_{{ $indexDqe }}][quantite]" 
                                                                                   value="{{ $ligneDqe->quantite }}"
                                                                                   readonly
                                                                                   style="background-color: #e9ecef;"
                                                                                   required>
                                                                        </div>
                                                                        
                                                                        <div class="col-md-2">
                                                                            <label class="form-label">Coût unitaire <span class="text-danger">*</span></label>
                                                                            <input type="number" 
                                                                                   step="0.01" 
                                                                                   class="form-control form-control-sm cout-input" 
                                                                                   name="lignes[{{ $rubrique->id }}_dqe_{{ $indexDqe }}][cout_unitaire]" 
                                                                                   value=""
                                                                                   onchange="calculerMontant({{ $rubrique->id }}, 'dqe_{{ $indexDqe }}')"
                                                                                   placeholder="Saisir le coût"
                                                                                   required>
                                                                        </div>
                                                                                        
                                                                        <div class="col-md-2">
                                                                            <label class="form-label">Montant</label>
                                                                            <input type="text" 
                                                                                   class="form-control form-control-sm montant-display" 
                                                                                   id="montant_{{ $rubrique->id }}_dqe_{{ $indexDqe }}" 
                                                                                   value=""
                                                                                   placeholder="0,00 FCFA"
                                                                                   readonly 
                                                                                   style="background-color: #e9ecef;">
                                                                        </div>
                                                                                        
                                                                                        <div class="col-md-1">
                                                                                            <button type="button" 
                                                                                                    class="btn btn-sm btn-danger" 
                                                                                                    onclick="supprimerLigne({{ $rubrique->id }}, 'dqe_{{ $indexDqe }}')">
                                                                                                <i class="fas fa-trash"></i>
                                                                                            </button>
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        @endforeach
                                                                    </div>
                                                                @endif
                                                                
                                                                <h6 class="mb-3 mt-4">
                                                                    <i class="fas fa-plus-circle me-2 text-success"></i>
                                                                    Ajouter de nouvelles lignes
                                                                </h6>
                                                                
                                                                <div id="lignes_container_{{ $rubrique->id }}" data-lot="{{ $categorie->id }}">
                                                                    <!-- Les nouvelles lignes seront ajoutées ici -->
                                                                </div>
                                                                
                                                                <button type="button" 
                                                                        class="btn btn-sm btn-success mt-2" 
                                                                        onclick="ajouterLigne({{ $rubrique->id }})">
                                                                    <i class="fas fa-plus me-1"></i>Ajouter une ligne
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            @else
                                                <tr>
                                                    <td colspan="2" class="text-muted fst-italic ps-5">
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        Aucune rubrique dans cette sous-catégorie
                                                    </td>
                                                </tr>
                                            @endif
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="2" class="text-muted fst-italic ps-4">
                                                <i class="fas fa-exclamation-triangle me-2"></i>
                                                Aucune sous-catégorie dans cette catégorie
                                            </td>
                                        </tr>
                                    @endif
                                    <tr class="table-warning fw-bold" data-lot-sous-total="{{ $categorie->id }}">
                                        <td colspan="2" class="text-end">
                                            Sous-total {{ $categorie->nom }} :
                                            <span id="sous_total_lot_{{ $categorie->id }}">{{ number_format($sousTotalLot, 2, ',', ' ') }} FCFA</span>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr class="table-success fw-bold">
                                    <td colspan="2" class="text-end">
                                        Total général :
                                        <span id="total_general_lignes">{{ number_format($totalGeneralLots + (float) (($lignesOrphelines ?? collect())->sum('montant')), 2, ',', ' ') }} FCFA</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Aucune catégorie trouvée pour ce DQE
                    </div>
                @endif
            </div>
        </div>

        @if(auth()->user()->hasPermission('prestations.storeLignes'))
        <div class="text-end mt-3">
            <button type="button" class="btn btn-primary btn-lg" onclick="preparerEtEnvoyerLignes()">
                <i class="fas fa-save me-2"></i>Enregistrer les lignes de prestation
            </button>
        </div>
        @endif
    </form>
    @else
    <div class="card">
        <div class="card-body">
            @if(($lignesExistantes ?? collect())->flatten(1)->isNotEmpty())
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i>
                    Lignes déjà enregistrées pour cette prestation.
                </div>
                <ul class="mb-3">
                    @foreach($lignesExistantes->flatten(1) as $ligneSauvee)
                        <li>{{ $ligneSauvee->designation }} — {{ $ligneSauvee->quantite }} {{ $ligneSauvee->unite }} × {{ number_format((float) $ligneSauvee->cout_unitaire, 2, ',', ' ') }} FCFA</li>
                    @endforeach
                </ul>
            @endif
            <div class="alert alert-warning mb-0">
                <i class="fas fa-exclamation-triangle me-2"></i>
                Aucun DQE validé trouvé pour ce contrat. Veuillez d'abord valider un DQE.
            </div>
        </div>
    </div>
    @endif
</div>

<script>
// Compteur global pour les lignes
let ligneCounters = {};

// Unités de mesure disponibles
const unitesMesure = @json($unites ?? []);

// Toggle du formulaire de lignes
function toggleLignesForm(rubriqueId) {
    const checkbox = document.getElementById('rubrique_' + rubriqueId);
    const formRow = document.getElementById('lignes_form_' + rubriqueId);
    
    if (checkbox.checked) {
        formRow.style.display = 'table-row';
        // Ajouter une première ligne par défaut
        if (!ligneCounters[rubriqueId]) {
            ajouterLigne(rubriqueId);
        }
    } else {
        formRow.style.display = 'none';
        // Vider le container
        document.getElementById('lignes_container_' + rubriqueId).innerHTML = '';
        ligneCounters[rubriqueId] = 0;
    }
    recalculerTotauxLots();
}

// Ajouter une ligne de prestation
function ajouterLigne(rubriqueId) {
    if (!ligneCounters[rubriqueId]) {
        ligneCounters[rubriqueId] = 0;
    }
    
    const lineIndex = ligneCounters[rubriqueId]++;
    const container = document.getElementById('lignes_container_' + rubriqueId);
    const lotId = container ? (container.dataset.lot || '') : '';
    
    // Créer les options pour le select des unités
    let optionsUnites = '<option value="">-- Sélectionner --</option>';
    unitesMesure.forEach(unite => {
        optionsUnites += `<option value="${unite.nom}">${unite.nom}</option>`;
    });
    
    const ligneHtml = `
        <div class="ligne-prestation card mb-2" id="ligne_${rubriqueId}_${lineIndex}" data-lot="${lotId}">
            <div class="card-body">
                <div class="row align-items-end">
                    <input type="hidden" name="lignes[${rubriqueId}_${lineIndex}][id_rubrique]" value="${rubriqueId}">
                    
                    <div class="col-md-3">
                        <label class="form-label">Désignation <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control form-control-sm" 
                               name="lignes[${rubriqueId}_${lineIndex}][designation]" 
                               required>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Unité <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm" 
                                name="lignes[${rubriqueId}_${lineIndex}][unite]" 
                                required>
                            ${optionsUnites}
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Quantité <span class="text-danger">*</span></label>
                        <input type="number" 
                               step="0.01" 
                               class="form-control form-control-sm quantite-input" 
                               name="lignes[${rubriqueId}_${lineIndex}][quantite]" 
                               onchange="calculerMontant(${rubriqueId}, ${lineIndex})"
                               required>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Coût unitaire <span class="text-danger">*</span></label>
                        <input type="number" 
                               step="0.01" 
                               class="form-control form-control-sm cout-input" 
                               name="lignes[${rubriqueId}_${lineIndex}][cout_unitaire]" 
                               onchange="calculerMontant(${rubriqueId}, ${lineIndex})"
                               required>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Montant</label>
                        <input type="text" 
                               class="form-control form-control-sm montant-display" 
                               id="montant_${rubriqueId}_${lineIndex}" 
                               readonly 
                               style="background-color: #e9ecef;">
                    </div>
                    
                    <div class="col-md-1">
                        <button type="button" 
                                class="btn btn-sm btn-danger" 
                                onclick="supprimerLigne(${rubriqueId}, ${lineIndex})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    container.insertAdjacentHTML('beforeend', ligneHtml);
    recalculerTotauxLots();
}

// Calculer le montant automatiquement
function calculerMontant(rubriqueId, lineIndex) {
    const quantiteInput = document.querySelector(`input[name="lignes[${rubriqueId}_${lineIndex}][quantite]"]`);
    const coutInput = document.querySelector(`input[name="lignes[${rubriqueId}_${lineIndex}][cout_unitaire]"]`);
    const montantDisplay = document.getElementById(`montant_${rubriqueId}_${lineIndex}`);
    
    if (quantiteInput && coutInput && montantDisplay) {
        const quantite = parseFloat(quantiteInput.value) || 0;
        const cout = parseFloat(coutInput.value) || 0;
        const montant = quantite * cout;
        
        montantDisplay.value = montant.toLocaleString('fr-FR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + ' FCFA';
    }
    recalculerTotauxLots();
}

function formaterMontantFcfa(montant) {
    return (Number(montant) || 0).toLocaleString('fr-FR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }) + ' FCFA';
}

function montantLignePrestation(card) {
    const quantiteInput = card.querySelector('[name$="[quantite]"]');
    const coutInput = card.querySelector('[name$="[cout_unitaire]"]');
    if (quantiteInput && coutInput && quantiteInput.value !== '' && coutInput.value !== '') {
        return (parseFloat(quantiteInput.value) || 0) * (parseFloat(coutInput.value) || 0);
    }
    return 0;
}

function recalculerTotauxLots() {
    const sousTotaux = {};
    let totalGeneral = 0;

    document.querySelectorAll('.ligne-prestation').forEach(function (card) {
        const row = card.closest('tr');
        if (row && row.style.display === 'none') {
            return;
        }
        const lot = card.dataset.lot || 'hors';
        const montant = montantLignePrestation(card);
        sousTotaux[lot] = (sousTotaux[lot] || 0) + montant;
        totalGeneral += montant;
    });

    document.querySelectorAll('[data-lot-sous-total]').forEach(function (row) {
        const lot = row.getAttribute('data-lot-sous-total');
        const span = document.getElementById('sous_total_lot_' + lot);
        if (span) {
            span.textContent = formaterMontantFcfa(sousTotaux[lot] || 0);
        }
    });

    const totalEl = document.getElementById('total_general_lignes');
    if (totalEl) {
        totalEl.textContent = formaterMontantFcfa(totalGeneral);
    }
}

function preparerEtEnvoyerLignes() {
    const form = document.getElementById('formLignesPrestation');
    if (!form) {
        return;
    }

    form.querySelectorAll('input, select, textarea').forEach(function (el) {
        el.disabled = false;
    });

    document.querySelectorAll('.lignes-form-row').forEach(function (row) {
        if (row.style.display === 'none') {
            row.querySelectorAll('input, select, textarea').forEach(function (el) {
                el.required = false;
                el.disabled = true;
            });
        }
    });

    let hasLine = false;
    document.querySelectorAll('.ligne-prestation').forEach(function (card) {
        const cout = card.querySelector('[name$="[cout_unitaire]"]');
        const designation = card.querySelector('[name$="[designation]"]');
        const unite = card.querySelector('[name$="[unite]"]');
        const quantite = card.querySelector('[name$="[quantite]"]');
        const complete = cout && !cout.disabled && cout.value !== ''
            && designation && designation.value !== ''
            && unite && unite.value !== ''
            && quantite && quantite.value !== '';

        if (!complete) {
            card.querySelectorAll('input, select, textarea').forEach(function (el) {
                el.required = false;
                el.disabled = true;
            });
            return;
        }
        hasLine = true;
    });

    if (!hasLine) {
        form.querySelectorAll('input, select, textarea').forEach(function (el) {
            el.disabled = false;
        });
        alert('Saisissez au moins une ligne complète, avec un coût unitaire.');
        return;
    }

    form.submit();
}

// Supprimer une ligne
function supprimerLigne(rubriqueId, lineIndex) {
    const ligne = document.getElementById(`ligne_${rubriqueId}_${lineIndex}`);
    if (ligne) {
        ligne.remove();
    }
    recalculerTotauxLots();
}

document.addEventListener('input', function (e) {
    const name = e.target && e.target.name ? e.target.name : '';
    if (name.endsWith('[quantite]') || name.endsWith('[cout_unitaire]')) {
        recalculerTotauxLots();
    }
});
recalculerTotauxLots();
</script>

@endsection
