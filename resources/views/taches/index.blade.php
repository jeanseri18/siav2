@extends('layouts.app')

@section('content')
@include('sublayouts.contrat')

@php
    $canManageTaches = auth()->user()->hasPermission('taches.storeLot')
        || auth()->user()->hasPermission('taches.storeTache')
        || auth()->user()->hasPermission('taches.updateTache')
        || auth()->user()->hasPermission('taches.updateField')
        || auth()->user()->hasPermission('taches.storeNiveau')
        || auth()->user()->hasPermission('taches.storeLocalisation')
        || auth()->user()->hasPermission('taches.storeCorpsDeMetier');
@endphp

<style>
.taches-suivi-wrap {
    overflow-x: auto;
    overflow-y: visible;
    padding-bottom: 8px;
}

.taches-suivi-wrap .table {
    margin-bottom: 0;
}

.table th {
    background-color: #033d71;
    color: white;
    font-weight: 600;
    font-size: 0.85rem;
    padding: 0.75rem;
    white-space: nowrap;
    vertical-align: middle;
}

.table td {
    font-size: 0.85rem;
    padding: 0.5rem;
    vertical-align: middle;
}

.progress {
    border: 1px solid #dee2e6;
}

.btn-group .btn {
    margin-left: 0.25rem;
}

.modal-body {
    max-height: 70vh;
    overflow-y: auto;
}

.table-hover tbody tr:hover {
    background-color: #f8f9fa;
}

.taches-actions-dropdown .dropdown-menu {
    z-index: 2000;
    min-width: 12rem;
}

.progression-input {
    width: 72px;
    min-width: 72px;
    font-weight: bold;
    text-align: center;
}

.effectif-input {
    width: 64px;
    min-width: 64px;
    text-align: center;
}

.badge {
    font-size: 0.75rem;
    padding: 0.35rem 0.65rem;
    font-weight: 500;
}

/* Styles pour les champs éditables */
.table td input[type="number"],
.table td select {
    transition: all 0.2s ease;
}

.table td input[type="number"]:hover,
.table td select:hover {
    transform: scale(1.05);
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

.table td input[type="number"]:focus,
.table td select:focus {
    outline: 2px solid #033d71;
    box-shadow: 0 0 0 0.2rem rgba(3, 61, 113, 0.25);
}

/* Styles pour les options du select de statut */
.table td select option {
    color: #000;
    background-color: #fff;
}

.col-org {
    width: 150px;
    max-width: 170px;
}

.col-compact {
    width: 78px;
    max-width: 92px;
    white-space: normal !important;
    line-height: 1.15;
}

.btn-add-context,
.btn-org-delete {
    float: right;
    clear: right;
    padding: 0.1rem 0.35rem;
    font-size: 0.7rem;
    margin-left: 0.35rem;
    opacity: 0.85;
}

.btn-add-context:hover {
    opacity: 1;
}
</style>

<div class="container-fluid mt-4">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2>Suivie des tâches</h2>
                    <small class="text-muted"><i class="fas fa-info-circle"></i> Utilisez les boutons "+" dans chaque colonne pour ajouter des éléments</small>
                </div>
                <div>
                    @if(auth()->user()->hasPermission('taches.debug') || auth()->user()->role === 'admin')
                    <a href="{{ route('taches.debug') }}" class="btn btn-sm btn-outline-info me-2">
                        <i class="fas fa-bug"></i> Mode débogage
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Tableau du suivi des tâches -->
    <div class="row">
        <div class="col-12">
            <div class="taches-suivi-wrap">
                <table class="table table-bordered table-hover table-sm">
                    <thead class="table-dark">
                        <tr>
                            <th class="col-org">
                                Lot
                                @if($canManageTaches)
                                <button class="btn btn-sm btn-success ms-1" onclick="openAddLotModal()" title="Ajouter un Lot">
                                    <i class="fas fa-plus"></i>
                                </button>
                                @endif
                            </th>
                            <th class="col-org">Niveau</th>
                            <th class="col-org">Localisation</th>
                            <th class="col-org">Corps de métier</th>
                            <th>Description des travaux</th>
                            <th class="col-compact">Jours prévus</th>
                            <th class="col-compact">Début</th>
                            <th class="col-compact">Fin</th>
                            <th class="col-compact">Fin effective</th>
                            <th class="col-compact">Jours réalisés</th>
                            <th>Nbre ouvriers</th>
                            <th>Nbre aides</th>
                            <th>Progression</th>
                            <th>Statut</th>
                            <th>Image</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totalRows = 0;
                            
                            // Fonction pour compter le nombre total de lignes (tâches) pour chaque élément
                            function countTachesInLot($lot) {
                                $count = 0;
                                foreach($lot->niveaux as $niveau) {
                                    foreach($niveau->localisations as $localisation) {
                                        foreach($localisation->corpsDeMetiers as $corps) {
                                            $count += max(1, $corps->taches->count());
                                        }
                                    }
                                }
                                return max(1, $count);
                            }
                            
                            function countTachesInNiveau($niveau) {
                                $count = 0;
                                foreach($niveau->localisations as $localisation) {
                                    foreach($localisation->corpsDeMetiers as $corps) {
                                        $count += max(1, $corps->taches->count());
                                    }
                                }
                                return max(1, $count);
                            }
                            
                            function countTachesInLocalisation($localisation) {
                                $count = 0;
                                foreach($localisation->corpsDeMetiers as $corps) {
                                    $count += max(1, $corps->taches->count());
                                }
                                return max(1, $count);
                            }
                            
                            function countTachesInCorpsDeMetier($corps) {
                                return max(1, $corps->taches->count());
                            }

                            $tachesPourEdition = [];
                        @endphp
                        
                        @forelse($lots as $lot)
                            @php
                                $lotRowspan = countTachesInLot($lot);
                                $firstLotRow = true;
                            @endphp
                            
                            @if($lot->niveaux->isEmpty())
                                <tr class="table-light">
                                    <td>
                                        <strong>{{ $lot->titre }}</strong>
                                        @if($canManageTaches)<button class="btn btn-primary btn-add-context rounded-circle" onclick="openAddNiveauModal({{ $lot->id }})" data-org-delete="lot" data-org-id="{{ $lot->id }}" title="Ajouter un Niveau">
                                            <i class="fas fa-plus"></i>
                                        </button>@endif
                                    </td>
                                    <td colspan="15" class="text-muted"><em>Aucun niveau ajouté</em></td>
                                </tr>
                            @else
                                @foreach($lot->niveaux as $niveau)
                                    @php
                                        $niveauRowspan = countTachesInNiveau($niveau);
                                        $firstNiveauRow = true;
                                    @endphp
                                    
                                    @if($niveau->localisations->isEmpty())
                                        <tr class="table-light">
                                            @if($firstLotRow)
                                                <td rowspan="{{ $lotRowspan }}" class="align-middle bg-white">
                                                    <strong>{{ $lot->titre }}</strong>
                                                    @if($canManageTaches)<button class="btn btn-primary btn-add-context rounded-circle" onclick="openAddNiveauModal({{ $lot->id }})" data-org-delete="lot" data-org-id="{{ $lot->id }}" title="Ajouter un Niveau">
                                                        <i class="fas fa-plus"></i>
                                                    </button>@endif
                                                </td>
                                                @php $firstLotRow = false; @endphp
                                            @endif
                                            <td>
                                                <strong>{{ $niveau->titre_niveau }}</strong>
                                                @if($canManageTaches)<button class="btn btn-info btn-add-context rounded-circle text-white" onclick="openAddLocalisationModal({{ $niveau->id }})" data-org-delete="niveau" data-org-id="{{ $niveau->id }}" title="Ajouter une Localisation">
                                                    <i class="fas fa-plus"></i>
                                                </button>@endif
                                            </td>
                                            <td colspan="14" class="text-muted"><em>Aucune localisation ajoutée</em></td>
                                        </tr>
                                    @else
                                        @foreach($niveau->localisations as $localisation)
                                            @php
                                                $localisationRowspan = countTachesInLocalisation($localisation);
                                                $firstLocalisationRow = true;
                                            @endphp
                                            
                                            @if($localisation->corpsDeMetiers->isEmpty())
                                                <tr class="table-light">
                                                    @if($firstLotRow)
                                                        <td rowspan="{{ $lotRowspan }}" class="align-middle bg-white">
                                                            <strong>{{ $lot->titre }}</strong>
                                                            @if($canManageTaches)<button class="btn btn-primary btn-add-context rounded-circle" onclick="openAddNiveauModal({{ $lot->id }})" data-org-delete="lot" data-org-id="{{ $lot->id }}" title="Ajouter un Niveau">
                                                                <i class="fas fa-plus"></i>
                                                            </button>@endif
                                                        </td>
                                                        @php $firstLotRow = false; @endphp
                                                    @endif
                                                    @if($firstNiveauRow)
                                                        <td rowspan="{{ $niveauRowspan }}" class="align-middle bg-white">
                                                            <strong>{{ $niveau->titre_niveau }}</strong>
                                                            @if($canManageTaches)<button class="btn btn-info btn-add-context rounded-circle text-white" onclick="openAddLocalisationModal({{ $niveau->id }})" data-org-delete="niveau" data-org-id="{{ $niveau->id }}" title="Ajouter une Localisation">
                                                                <i class="fas fa-plus"></i>
                                                            </button>@endif
                                                        </td>
                                                        @php $firstNiveauRow = false; @endphp
                                                    @endif
                                                    <td>
                                                        <strong>{{ $localisation->titre_localisation }}</strong>
                                                        @if($canManageTaches)<button class="btn btn-warning btn-add-context rounded-circle text-dark" onclick="openAddCorpsModal({{ $localisation->id }})" data-org-delete="localisation" data-org-id="{{ $localisation->id }}" title="Associer un Corps de Métier">
                                                            <i class="fas fa-plus"></i>
                                                        </button>@endif
                                                    </td>
                                                    <td colspan="13" class="text-muted"><em>Aucun corps de métier ajouté</em></td>
                                                </tr>
                                            @else
                                                @foreach($localisation->corpsDeMetiers as $corpsDeMetier)
                                                    @php
                                                        $corpsRowspan = countTachesInCorpsDeMetier($corpsDeMetier);
                                                        $firstCorpsRow = true;
                                                    @endphp
                                                    
                                                    @if($corpsDeMetier->taches->isEmpty())
                                                        <tr class="table-light">
                                                            @if($firstLotRow)
                                                                <td rowspan="{{ $lotRowspan }}" class="align-middle bg-white">
                                                                    <strong>{{ $lot->titre }}</strong>
                                                                    @if($canManageTaches)<button class="btn btn-primary btn-add-context rounded-circle" onclick="openAddNiveauModal({{ $lot->id }})" data-org-delete="lot" data-org-id="{{ $lot->id }}" title="Ajouter un Niveau">
                                                                        <i class="fas fa-plus"></i>
                                                                    </button>@endif
                                                                </td>
                                                                @php $firstLotRow = false; @endphp
                                                            @endif
                                                            @if($firstNiveauRow)
                                                                <td rowspan="{{ $niveauRowspan }}" class="align-middle bg-white">
                                                                    <strong>{{ $niveau->titre_niveau }}</strong>
                                                                    @if($canManageTaches)<button class="btn btn-info btn-add-context rounded-circle text-white" onclick="openAddLocalisationModal({{ $niveau->id }})" data-org-delete="niveau" data-org-id="{{ $niveau->id }}" title="Ajouter une Localisation">
                                                                        <i class="fas fa-plus"></i>
                                                                    </button>@endif
                                                                </td>
                                                                @php $firstNiveauRow = false; @endphp
                                                            @endif
                                                            @if($firstLocalisationRow)
                                                                <td rowspan="{{ $localisationRowspan }}" class="align-middle bg-white">
                                                                    <strong>{{ $localisation->titre_localisation }}</strong>
                                                                    @if($canManageTaches)<button class="btn btn-warning btn-add-context rounded-circle text-dark" onclick="openAddCorpsModal({{ $localisation->id }})" data-org-delete="localisation" data-org-id="{{ $localisation->id }}" title="Associer un Corps de Métier">
                                                                        <i class="fas fa-plus"></i>
                                                                    </button>@endif
                                                                </td>
                                                                @php $firstLocalisationRow = false; @endphp
                                                            @endif
                                                            <td>
                                                                <strong>{{ $corpsDeMetier->nom }}</strong>
                                                                @if($canManageTaches)<button class="btn btn-success btn-add-context rounded-circle text-white" onclick="openAddTacheModal({{ $corpsDeMetier->pivot->id ?? $corpsDeMetier->id }}, {{ $localisation->id }})" title="Ajouter une Tâche">
                                                                    <i class="fas fa-plus"></i>
                                                                </button>@endif
                                                            </td>
                                                            <td colspan="12" class="text-muted"><em>Aucune tâche ajoutée</em></td>
                                                        </tr>
                                                    @else
                                                        @foreach($corpsDeMetier->taches as $tache)
                                                            @php
                                                                $tachesPourEdition[$tache->id] = [
                                                                    'id' => $tache->id,
                                                                    'id_corps_de_metier' => $tache->id_corps_de_metier,
                                                                    'description' => $tache->descriptionComposee(),
                                                                    'categorie_id' => $tache->categorie_id,
                                                                    'categorie_libelle' => $tache->categorie_libelle,
                                                                    'sous_categorie_id' => $tache->sous_categorie_id,
                                                                    'sous_categorie_libelle' => $tache->sous_categorie_libelle,
                                                                    'rubrique_id' => $tache->rubrique_id,
                                                                    'rubrique_libelle' => $tache->rubrique_libelle,
                                                                    'nature_travaux' => $tache->nature_travaux ?: (
                                                                        $tache->rubrique_id ? '' : $tache->description
                                                                    ),
                                                                    'date_debut' => $tache->date_debut?->format('Y-m-d'),
                                                                    'date_fin' => $tache->date_fin?->format('Y-m-d'),
                                                                    'nbre_jr_previsionnelle' => (int) $tache->nbre_jr_previsionnelle,
                                                                    'nbre_ouvriers' => (int) ($tache->nbre_ouvriers ?? 0),
                                                                    'nbre_aides' => (int) ($tache->nbre_aides ?? 0),
                                                                    'progression' => (int) round((float) $tache->progression),
                                                                    'statut' => $tache->statut,
                                                                    'images' => collect($tache->imagesSlots())->map(fn ($path, $slot) => [
                                                                        'slot' => $slot,
                                                                        'url' => $path ? \App\Models\Tache::imagePublicUrl($path) : null,
                                                                    ])->values()->all(),
                                                                ];
                                                            @endphp
                                                            <tr id="row-tache-{{ $tache->id }}">
                                                                @if($firstLotRow)
                                                                    <td rowspan="{{ $lotRowspan }}" class="align-middle bg-white">
                                                                        <strong>{{ $lot->titre }}</strong>
                                                                        @if($canManageTaches)<button class="btn btn-primary btn-add-context rounded-circle" onclick="openAddNiveauModal({{ $lot->id }})" data-org-delete="lot" data-org-id="{{ $lot->id }}" title="Ajouter un Niveau">
                                                                            <i class="fas fa-plus"></i>
                                                                        </button>@endif
                                                                    </td>
                                                                    @php $firstLotRow = false; @endphp
                                                                @endif
                                                                @if($firstNiveauRow)
                                                                    <td rowspan="{{ $niveauRowspan }}" class="align-middle bg-white">
                                                                        <strong>{{ $niveau->titre_niveau }}</strong>
                                                                        @if($canManageTaches)<button class="btn btn-info btn-add-context rounded-circle text-white" onclick="openAddLocalisationModal({{ $niveau->id }})" data-org-delete="niveau" data-org-id="{{ $niveau->id }}" title="Ajouter une Localisation">
                                                                            <i class="fas fa-plus"></i>
                                                                        </button>@endif
                                                                    </td>
                                                                    @php $firstNiveauRow = false; @endphp
                                                                @endif
                                                                @if($firstLocalisationRow)
                                                                    <td rowspan="{{ $localisationRowspan }}" class="align-middle bg-white">
                                                                        <strong>{{ $localisation->titre_localisation }}</strong>
                                                                        @if($canManageTaches)<button class="btn btn-warning btn-add-context rounded-circle text-dark" onclick="openAddCorpsModal({{ $localisation->id }})" data-org-delete="localisation" data-org-id="{{ $localisation->id }}" title="Associer un Corps de Métier">
                                                                            <i class="fas fa-plus"></i>
                                                                        </button>@endif
                                                                    </td>
                                                                    @php $firstLocalisationRow = false; @endphp
                                                                @endif
                                                                @if($firstCorpsRow)
                                                                    <td rowspan="{{ $corpsRowspan }}" class="align-middle bg-white">
                                                                        <strong>{{ $corpsDeMetier->nom }}</strong>
                                                                        <!-- Note: Nous devons passer l'ID de la relation pivot ou l'ID correct pour la création de tâche -->
                                                                        @if($canManageTaches)<button class="btn btn-success btn-add-context rounded-circle text-white" onclick="openAddTacheModal({{ $corpsDeMetier->pivot->id ?? $corpsDeMetier->id }}, {{ $localisation->id }})" title="Ajouter une Tâche">
                                                                            <i class="fas fa-plus"></i>
                                                                        </button>@endif
                                                                    </td>
                                                                    @php $firstCorpsRow = false; @endphp
                                                                @endif
                                                                <td style="word-break: break-word;">{{ $tache->descriptionComposee() }}</td>
                                                                <td class="text-center">
                                                                    @if($tache->date_debut && $tache->date_fin)
                                                                        {{ \App\Models\Tache::joursInclusifs($tache->date_debut, $tache->date_fin) }}
                                                                    @else
                                                                        {{ (int) $tache->nbre_jr_previsionnelle }}
                                                                    @endif
                                                                </td>
                                                                <td class="text-center">{{ $tache->date_debut ? $tache->date_debut->format('d/m/Y') : '-' }}</td>
                                                                <td class="text-center">{{ $tache->date_fin ? $tache->date_fin->format('d/m/Y') : '-' }}</td>
                                                                <td class="text-center">{{ $tache->date_fin_effective ? $tache->date_fin_effective->format('d/m/Y') : '-' }}</td>
                                                                <td class="text-center">{{ (int) $tache->nbre_de_jr_realise }}</td>
                                                                <td class="text-center" style="padding: 2px;">
                                                                    @if($canManageTaches)
                                                                        <input type="number"
                                                                               class="form-control form-control-sm effectif-input"
                                                                               value="{{ (int) ($tache->nbre_ouvriers ?? 0) }}"
                                                                               min="0" step="1"
                                                                               onchange="updateTacheField({{ $tache->id }}, 'nbre_ouvriers', this.value)"
                                                                               title="Nombre d'ouvriers">
                                                                    @else
                                                                        {{ (int) ($tache->nbre_ouvriers ?? 0) }}
                                                                    @endif
                                                                </td>
                                                                <td class="text-center" style="padding: 2px;">
                                                                    @if($canManageTaches)
                                                                        <input type="number"
                                                                               class="form-control form-control-sm effectif-input"
                                                                               value="{{ (int) ($tache->nbre_aides ?? 0) }}"
                                                                               min="0" step="1"
                                                                               onchange="updateTacheField({{ $tache->id }}, 'nbre_aides', this.value)"
                                                                               title="Nombre d'aides">
                                                                    @else
                                                                        {{ (int) ($tache->nbre_aides ?? 0) }}
                                                                    @endif
                                                                </td>
                                                                <td class="text-center" style="padding: 2px;">
                                                                    <div class="d-flex align-items-center justify-content-center gap-1">
                                                                        <input type="number"
                                                                               class="form-control form-control-sm progression-input"
                                                                               value="{{ (int) round((float) $tache->progression) }}"
                                                                               min="0"
                                                                               max="100"
                                                                               step="1"
                                                                               style="background-color: {{ (float) $tache->progression >= 100 ? '#d4edda' : '#fff3cd' }};"
                                                                               onchange="updateTacheField({{ $tache->id }}, 'progression', this.value)"
                                                                               title="Progression en %">
                                                                        <span class="text-muted">%</span>
                                                                    </div>
                                                                </td>
                                                                <td class="text-center" style="padding: 2px;">
                                                                    <select class="form-select form-select-sm"
                                                                            data-statut="{{ $tache->statut }}"
                                                                            style="font-size: 0.75rem; padding: 0.25rem 0.5rem; background-color: {{ $tache->statut_color }}; color: white; border: none; font-weight: 600;"
                                                                            onchange="changerStatutTache(this, {{ $tache->id }})">
                                                                        <option value="non_debute" {{ $tache->statut == 'non_debute' ? 'selected' : '' }}>Non débuté</option>
                                                                        <option value="en_cours" {{ $tache->statut == 'en_cours' ? 'selected' : '' }}>En cours</option>
                                                                        <option value="suspendu" {{ $tache->statut == 'suspendu' ? 'selected' : '' }}>Suspendu</option>
                                                                        <option value="receptionne" {{ $tache->statut == 'receptionne' ? 'selected' : '' }}>Réceptionné</option>
                                                                        <option value="termine" {{ $tache->statut == 'termine' ? 'selected' : '' }}>Terminé</option>
                                                                    </select>
                                                                    @if($tache->suspensions->isNotEmpty())
                                                                        <div class="text-start mt-1" style="font-size: 0.68rem; color: #333; white-space: normal; line-height: 1.3;">
                                                                            @foreach($tache->suspensions as $suspension)
                                                                                <div>
                                                                                    Susp. {{ $suspension->suspendu_le->format('d/m/Y') }}
                                                                                    @if($suspension->reprise_le)
                                                                                        — reprise {{ $suspension->reprise_le->format('d/m/Y') }}, fin {{ $suspension->date_fin_nouvelle?->format('d/m/Y') ?? '—' }}
                                                                                    @else
                                                                                        — en cours
                                                                                    @endif
                                                                                </div>
                                                                            @endforeach
                                                                        </div>
                                                                    @endif
                                                                </td>
                                                                <td class="text-center">
                                                                    @php
                                                                        $imagesTache = $tache->imagesListe();
                                                                        $nbImagesTache = count($imagesTache);
                                                                    @endphp
                                                                    <div id="tache-images-cell-{{ $tache->id }}">
                                                                        @if($nbImagesTache > 0)
                                                                            <button type="button"
                                                                                    class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"
                                                                                    title="Voir les images associées ({{ $nbImagesTache }})"
                                                                                    onclick="voirImagesTache({{ $tache->id }})">
                                                                                <i class="fas fa-images"></i>
                                                                                <span class="badge text-bg-primary">{{ $nbImagesTache }}</span>
                                                                            </button>
                                                                        @else
                                                                            <span class="text-muted">-</span>
                                                                        @endif
                                                                    </div>
                                                                </td>
                                                                <td class="text-center">
                                                                    @if($canManageTaches || $nbImagesTache > 0)
                                                                    <div class="dropdown taches-actions-dropdown dropstart">
                                                                        <button class="btn btn-sm btn-secondary dropdown-toggle" type="button"
                                                                                data-bs-toggle="dropdown"
                                                                                data-bs-popper-config='{"strategy":"fixed"}'
                                                                                aria-expanded="false">Actions</button>
                                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                                            @if($canManageTaches)
                                                                            <li>
                                                                                <button type="button" class="dropdown-item" onclick="editTache({{ $tache->id }})">
                                                                                    <i class="fas fa-edit me-2"></i>Modifier
                                                                                </button>
                                                                            </li>
                                                                            <li>
                                                                                <button type="button" class="dropdown-item" onclick="openTacheCommentaires({{ $tache->id }})">
                                                                                    <i class="fas fa-comments me-2"></i>Commentaires
                                                                                </button>
                                                                            </li>
                                                                            <li>
                                                                                <button type="button" class="dropdown-item" onclick="openTacheImages({{ $tache->id }})">
                                                                                    <i class="fas fa-camera me-2"></i>Insérer image
                                                                                </button>
                                                                            </li>
                                                                            @endif
                                                                            @if($nbImagesTache > 0)
                                                                            <li>
                                                                                <button type="button" class="dropdown-item" onclick="voirImagesTache({{ $tache->id }})">
                                                                                    <i class="fas fa-images me-2"></i>Voir les images associées
                                                                                </button>
                                                                            </li>
                                                                            @endif
                                                                            @if($canManageTaches)
                                                                            @if($tache->statut !== 'termine')
                                                                            <li>
                                                                                <button type="button" class="dropdown-item text-success" onclick="terminerTache({{ $tache->id }})">
                                                                                    <i class="fas fa-check-circle me-2"></i>Terminé
                                                                                </button>
                                                                            </li>
                                                                            @endif
                                                                            <li><hr class="dropdown-divider"></li>
                                                                            <li>
                                                                                <button type="button" class="dropdown-item text-danger" onclick="deleteTache({{ $tache->id }})">
                                                                                    <i class="fas fa-trash me-2"></i>Supprimer
                                                                                </button>
                                                                            </li>
                                                                            @endif
                                                                        </ul>
                                                                    </div>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    @endif
                                                @endforeach
                                            @endif
                                        @endforeach
                                    @endif
                                @endforeach
                            @endif
                        @empty
                            <tr>
                                <td colspan="16" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                    Aucun lot créé. Commencez par cliquer sur le bouton "+" dans la colonne "Lot" pour démarrer le suivi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modals pour l'ajout contextuel -->

<!-- Modal Lot -->
<div class="modal fade" id="modalLot" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ajouter un Lot</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formLot" onsubmit="event.preventDefault(); saveLot();">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Titre du lot</label>
                        <input type="text" class="form-control" id="input-lot-titre" required placeholder="Ex: ENSEMBLE, CUISINE">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Niveau -->
<div class="modal fade" id="modalNiveau" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ajouter un Niveau</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formNiveau" onsubmit="event.preventDefault(); saveNiveau();">
                <div class="modal-body">
                    <input type="hidden" id="input-niveau-lot-id">
                    <div class="mb-3">
                        <label class="form-label">Titre du niveau</label>
                        <input type="text" class="form-control" id="input-niveau-titre" required placeholder="Ex: INSTAL CHANTIER, RDC">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Localisation -->
<div class="modal fade" id="modalLocalisation" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ajouter une Localisation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formLocalisation" onsubmit="event.preventDefault(); saveLocalisation();">
                <div class="modal-body">
                    <input type="hidden" id="input-localisation-niveau-id">
                    <div class="mb-3">
                        <label class="form-label">Titre de la localisation</label>
                        <input type="text" class="form-control" id="input-loc-titre" required placeholder="Ex: Mur Nord, Sol">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-info">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Corps de Métier -->
<div class="modal fade" id="modalCorpsDeMetier" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Associer un Corps de Métier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCorpsDeMetier" onsubmit="event.preventDefault(); saveCorpsDeMetier();">
                <div class="modal-body">
                    <input type="hidden" id="input-corps-localisation-id">
                    <div class="mb-3">
                        <label class="form-label">Corps de métier</label>
                        <select class="form-select" id="input-corps-select" required>
                            <option value="">Sélectionner un corps de métier</option>
                            @foreach($corpsMetiers as $corpMetier)
                                <option value="{{ $corpMetier->id }}">{{ $corpMetier->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning">Associer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tâche -->
<div class="modal fade" id="modalTache" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTacheTitre">Ajouter une Tâche</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formTache" onsubmit="event.preventDefault(); saveTache();">
                <div class="modal-body">
                    <input type="hidden" id="input-tache-id">
                    <input type="hidden" id="input-tache-corps-id">
                    <input type="hidden" id="input-tache-categorie-libelle">
                    <input type="hidden" id="input-tache-sous-categorie-libelle">
                    <input type="hidden" id="input-tache-rubrique-libelle">

                    <div class="row">
                        <div class="col-12 mb-2">
                            <div class="small text-muted">
                                Sélectionnez une rubrique du déboursé (Catégorie\Sous-catégorie\Rubrique), puis décrivez la nature des travaux.
                            </div>
                            <div id="tache-hierarchie-alerte" class="alert alert-warning py-2 small d-none mb-2"></div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Catégorie <span class="text-danger">*</span></label>
                            <select class="form-select" id="input-tache-categorie" required onchange="tacheOnCategorieChange()">
                                <option value="">Sélectionner…</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Sous-catégorie <span class="text-danger">*</span></label>
                            <select class="form-select" id="input-tache-sous-categorie" required onchange="tacheOnSousCategorieChange()" disabled>
                                <option value="">Sélectionner…</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Rubrique <span class="text-danger">*</span></label>
                            <select class="form-select" id="input-tache-rubrique" required onchange="tacheOnRubriqueChange()" disabled>
                                <option value="">Sélectionner…</option>
                            </select>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Nature des travaux à exécuter <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="input-tache-nature" name="nature_travaux" rows="3"
                                      placeholder="Décrire la nature des travaux à exécuter pour cette rubrique…" required></textarea>
                            <div class="form-text" id="tache-chemin-preview"></div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Date de début</label>
                            <input type="date" class="form-control" id="input-tache-debut" name="date_debut" onchange="calculerJoursTache()">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Date de fin</label>
                            <input type="date" class="form-control" id="input-tache-fin" name="date_fin" onchange="calculerJoursTache()">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">
                                Nbre de jours prévisionnels de réalisation
                                <span class="badge bg-success text-white" style="font-size: 0.7rem;">
                                    <i class="fas fa-calculator"></i> Auto
                                </span>
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="input-tache-nbjours" name="nbre_jr_previsionnelle" value="0" required style="background-color: #e8f5e9;" readonly>
                            </div>
                            <small class="text-muted">Calcul inclusif : fin − début + 1</small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Nbre ouvriers</label>
                            <input type="number" class="form-control" id="input-tache-ouvriers" name="nbre_ouvriers" value="0" min="0" step="1">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Nbre aides</label>
                            <input type="number" class="form-control" id="input-tache-aides" name="nbre_aides" value="0" min="0" step="1">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Progression (%)</label>
                            <input type="number" class="form-control" id="input-tache-progression" name="progression" value="0" min="0" max="100" step="1">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Statut</label>
                            <select class="form-select" id="input-tache-statut" name="statut" required>
                                <option value="non_debute">Non débuté</option>
                                <option value="en_cours">En cours</option>
                                <option value="suspendu">Suspendu</option>
                                <option value="receptionne">Réceptionné</option>
                                <option value="termine">Terminé</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Image -->
<div class="modal fade" id="modalTacheCommentaires" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-comments me-2"></i>Commentaires
                    <small class="text-muted d-block fw-normal" id="tacheCommentairesTitre" style="font-size:0.85rem;"></small>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="tacheCommentairesId">
                <div id="tacheCommentairesListe" class="mb-3" style="max-height: 360px; overflow-y: auto;">
                    <div class="text-muted text-center py-3">Chargement…</div>
                </div>
                <hr>
                <label class="form-label">Nouveau commentaire</label>
                <div class="small text-muted mb-2">
                    La date sera enregistrée automatiquement :
                    <strong id="tacheCommentairesDateAuto">{{ now()->format('d/m/Y H:i') }}</strong>
                </div>
                <textarea id="tacheCommentairesTexte" class="form-control" rows="3"
                          placeholder="Saisissez votre commentaire…" maxlength="5000"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-primary" onclick="ajouterTacheCommentaire()">
                    <i class="fas fa-plus me-1"></i>Ajouter le commentaire
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTacheImages" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-camera me-2"></i>Évidences photos
                    <small class="text-muted d-block fw-normal" id="tacheImagesTitre" style="font-size:0.85rem;"></small>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="tacheImagesId">
                <p class="text-muted small mb-3">
                    Ajoutez jusqu’à <strong>3 photos</strong> pour documenter l’exécution effective de la tâche.
                </p>
                <div class="row g-3" id="tacheImagesSlots"></div>
                <hr>
                <div class="d-flex flex-wrap align-items-end gap-2">
                    <div class="flex-grow-1">
                        <label class="form-label" for="tacheImagesInput">Ajouter des photos</label>
                        <input type="file" class="form-control" id="tacheImagesInput" accept="image/*" multiple>
                        <div class="form-text">Formats image, max 4 Mo chacune. Emplacements libres uniquement.</div>
                    </div>
                    <button type="button" class="btn btn-primary" id="tacheImagesUploadBtn" onclick="uploadTacheImages()">
                        <i class="fas fa-upload me-1"></i>Enregistrer
                    </button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="location.reload()">Fermer</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalImage" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Image de la tâche</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="imagePreview" src="" alt="Image" style="max-width: 100%; height: auto;">
            </div>
        </div>
    </div>
</div>

{{-- Galerie lecture seule des images associées à une tâche --}}
<div class="modal fade" id="modalVoirImagesTache" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-images me-2"></i>Images associées
                    <small class="text-muted d-block fw-normal" id="voirImagesTacheTitre" style="font-size:0.85rem;"></small>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="voirImagesTacheContenu" class="text-center text-muted py-4">Chargement…</div>
            </div>
            <div class="modal-footer justify-content-between">
                <span class="text-muted small" id="voirImagesTacheCompteur"></span>
                <div class="d-flex gap-2">
                    @if($canManageTaches)
                    <button type="button" class="btn btn-outline-primary" id="voirImagesTacheGererBtn" onclick="ouvrirGestionDepuisGalerie()">
                        <i class="fas fa-camera me-1"></i>Gérer les photos
                    </button>
                    @endif
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Fonction pour gérer les erreurs
function handleError(error) {
    console.error('Erreur:', error);
    alert('Une erreur est survenue. Vérifiez la console pour plus de détails.');
}

// --- Fonctions d'ouverture des modals ---

function openAddLotModal() {
    new bootstrap.Modal(document.getElementById('modalLot')).show();
}

function openAddNiveauModal(lotId) {
    document.getElementById('input-niveau-lot-id').value = lotId;
    new bootstrap.Modal(document.getElementById('modalNiveau')).show();
}

function openAddLocalisationModal(niveauId) {
    document.getElementById('input-localisation-niveau-id').value = niveauId;
    new bootstrap.Modal(document.getElementById('modalLocalisation')).show();
}

function openAddCorpsModal(localisationId) {
    document.getElementById('input-corps-localisation-id').value = localisationId;
    new bootstrap.Modal(document.getElementById('modalCorpsDeMetier')).show();
}

const tacheContratId = @json($contratIdPourHierarchie ?? session('contrat_id'));
const tacheDebourseHierarchieUrl = @json(url('rapports-journaliers/debourse-hierarchie'));
let tacheHierarchieCategories = [];
let tacheHierarchiePromise = null;

function resetTacheHierarchieSelects() {
    const cat = document.getElementById('input-tache-categorie');
    const sous = document.getElementById('input-tache-sous-categorie');
    const rub = document.getElementById('input-tache-rubrique');
    cat.innerHTML = '<option value="">Sélectionner…</option>';
    sous.innerHTML = '<option value="">Sélectionner…</option>';
    rub.innerHTML = '<option value="">Sélectionner…</option>';
    sous.disabled = true;
    rub.disabled = true;
    document.getElementById('input-tache-categorie-libelle').value = '';
    document.getElementById('input-tache-sous-categorie-libelle').value = '';
    document.getElementById('input-tache-rubrique-libelle').value = '';
    document.getElementById('tache-chemin-preview').textContent = '';
}

function chargerTacheHierarchie() {
    if (tacheHierarchiePromise) return tacheHierarchiePromise;
    const alerte = document.getElementById('tache-hierarchie-alerte');
    if (!tacheContratId) {
        alerte.textContent = 'Aucun contrat sélectionné : impossible de charger les rubriques du déboursé.';
        alerte.classList.remove('d-none');
        return Promise.resolve([]);
    }
    alerte.classList.add('d-none');
    tacheHierarchiePromise = fetch(`${tacheDebourseHierarchieUrl}/${tacheContratId}`, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                alerte.textContent = data.message || 'Impossible de charger la hiérarchie du déboursé.';
                alerte.classList.remove('d-none');
                tacheHierarchieCategories = [];
                return [];
            }
            tacheHierarchieCategories = data.categories || [];
            if (!tacheHierarchieCategories.length) {
                alerte.textContent = 'Aucune rubrique trouvée dans le déboursé chantier de ce contrat.';
                alerte.classList.remove('d-none');
            }
            return tacheHierarchieCategories;
        })
        .catch(() => {
            alerte.textContent = 'Erreur lors du chargement des rubriques du déboursé.';
            alerte.classList.remove('d-none');
            tacheHierarchieCategories = [];
            tacheHierarchiePromise = null;
            return [];
        });
    return tacheHierarchiePromise;
}

function peuplerTacheCategories(selectedId) {
    const cat = document.getElementById('input-tache-categorie');
    cat.innerHTML = '<option value="">Sélectionner…</option>';
    tacheHierarchieCategories.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = c.nom;
        if (String(c.id) === String(selectedId || '')) opt.selected = true;
        cat.appendChild(opt);
    });
}

function tacheFindCategorie(catId) {
    return tacheHierarchieCategories.find(c => String(c.id) === String(catId));
}

function tacheFindSous(cat, sousId) {
    return (cat?.sous_categories || []).find(s => String(s.id) === String(sousId));
}

function tacheFindRubrique(sous, rubId) {
    return (sous?.rubriques || []).find(r => String(r.id) === String(rubId));
}

function tacheOnCategorieChange() {
    const catId = document.getElementById('input-tache-categorie').value;
    const cat = tacheFindCategorie(catId);
    document.getElementById('input-tache-categorie-libelle').value = cat ? (cat.nom || '') : '';
    const sous = document.getElementById('input-tache-sous-categorie');
    const rub = document.getElementById('input-tache-rubrique');
    sous.innerHTML = '<option value="">Sélectionner…</option>';
    rub.innerHTML = '<option value="">Sélectionner…</option>';
    rub.disabled = true;
    document.getElementById('input-tache-sous-categorie-libelle').value = '';
    document.getElementById('input-tache-rubrique-libelle').value = '';
    if (!cat) {
        sous.disabled = true;
        updateTacheCheminPreview();
        return;
    }
    (cat.sous_categories || []).forEach(s => {
        const opt = document.createElement('option');
        opt.value = s.id;
        opt.textContent = s.nom;
        sous.appendChild(opt);
    });
    sous.disabled = false;
    updateTacheCheminPreview();
}

function tacheOnSousCategorieChange() {
    const cat = tacheFindCategorie(document.getElementById('input-tache-categorie').value);
    const sousId = document.getElementById('input-tache-sous-categorie').value;
    const sous = tacheFindSous(cat, sousId);
    document.getElementById('input-tache-sous-categorie-libelle').value = sous ? (sous.nom || '') : '';
    const rub = document.getElementById('input-tache-rubrique');
    rub.innerHTML = '<option value="">Sélectionner…</option>';
    document.getElementById('input-tache-rubrique-libelle').value = '';
    if (!sous) {
        rub.disabled = true;
        updateTacheCheminPreview();
        return;
    }
    (sous.rubriques || []).forEach(r => {
        const opt = document.createElement('option');
        opt.value = r.id;
        opt.textContent = r.nom;
        rub.appendChild(opt);
    });
    rub.disabled = false;
    updateTacheCheminPreview();
}

function tacheOnRubriqueChange() {
    const cat = tacheFindCategorie(document.getElementById('input-tache-categorie').value);
    const sous = tacheFindSous(cat, document.getElementById('input-tache-sous-categorie').value);
    const rubId = document.getElementById('input-tache-rubrique').value;
    const rub = tacheFindRubrique(sous, rubId);
    document.getElementById('input-tache-rubrique-libelle').value = rub ? (rub.nom || '') : '';
    updateTacheCheminPreview();
}

function updateTacheCheminPreview() {
    const parts = [
        document.getElementById('input-tache-categorie-libelle').value,
        document.getElementById('input-tache-sous-categorie-libelle').value,
        document.getElementById('input-tache-rubrique-libelle').value,
        (document.getElementById('input-tache-nature').value || '').trim()
    ].filter(Boolean);
    const preview = document.getElementById('tache-chemin-preview');
    preview.textContent = parts.length
        ? 'Aperçu : ' + parts.join('\\')
        : '';
}

function appliquerTacheHierarchieSelection(tache) {
    resetTacheHierarchieSelects();
    peuplerTacheCategories(tache?.categorie_id);
    if (tache?.categorie_id) {
        document.getElementById('input-tache-categorie').value = String(tache.categorie_id);
        tacheOnCategorieChange();
        if (tache.sous_categorie_id) {
            document.getElementById('input-tache-sous-categorie').value = String(tache.sous_categorie_id);
            tacheOnSousCategorieChange();
            if (tache.rubrique_id) {
                document.getElementById('input-tache-rubrique').value = String(tache.rubrique_id);
                tacheOnRubriqueChange();
            }
        }
        // Libellés sauvegardés (si absents du déboursé actuel)
        if (tache.categorie_libelle) document.getElementById('input-tache-categorie-libelle').value = tache.categorie_libelle;
        if (tache.sous_categorie_libelle) document.getElementById('input-tache-sous-categorie-libelle').value = tache.sous_categorie_libelle;
        if (tache.rubrique_libelle) document.getElementById('input-tache-rubrique-libelle').value = tache.rubrique_libelle;
    }
    updateTacheCheminPreview();
}

function openAddTacheModal(corpsId, localisationId) {
    document.getElementById('input-tache-id').value = '';
    document.getElementById('input-tache-corps-id').value = corpsId;
    document.getElementById('modalTacheTitre').textContent = 'Ajouter une Tâche';

    document.getElementById('input-tache-nature').value = '';
    document.getElementById('input-tache-debut').value = '';
    document.getElementById('input-tache-fin').value = '';
    document.getElementById('input-tache-nbjours').value = '0';
    document.getElementById('input-tache-ouvriers').value = '0';
    document.getElementById('input-tache-aides').value = '0';
    document.getElementById('input-tache-progression').value = '0';
    document.getElementById('input-tache-statut').value = 'non_debute';
    resetTacheHierarchieSelects();

    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTache')).show();
    chargerTacheHierarchie().then(() => {
        peuplerTacheCategories();
        updateTacheCheminPreview();
    });
}

const tachesPourEdition = @json($tachesPourEdition ?? []);

function editTache(id) {
    const tache = tachesPourEdition[id] || tachesPourEdition[String(id)];
    if (!tache) {
        alert('Impossible d\'ouvrir cette tâche.');
        return;
    }

    const bouton = document.querySelector('#row-tache-' + id + ' .taches-actions-dropdown [data-bs-toggle="dropdown"]');
    if (bouton) {
        bootstrap.Dropdown.getOrCreateInstance(bouton).hide();
    }

    document.getElementById('input-tache-id').value = tache.id || '';
    document.getElementById('input-tache-corps-id').value = tache.id_corps_de_metier || '';
    document.getElementById('modalTacheTitre').textContent = 'Modifier la tâche';
    document.getElementById('input-tache-nature').value = tache.nature_travaux || '';
    document.getElementById('input-tache-debut').value = tache.date_debut || '';
    document.getElementById('input-tache-fin').value = tache.date_fin || '';
    document.getElementById('input-tache-nbjours').value = tache.nbre_jr_previsionnelle || 0;
    document.getElementById('input-tache-ouvriers').value = tache.nbre_ouvriers || 0;
    document.getElementById('input-tache-aides').value = tache.nbre_aides || 0;
    document.getElementById('input-tache-progression').value = tache.progression || 0;
    document.getElementById('input-tache-statut').value = tache.statut || 'non_debute';
    calculerJoursTache();

    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTache')).show();
    chargerTacheHierarchie().then(() => appliquerTacheHierarchieSelection(tache));
}

document.getElementById('input-tache-nature')?.addEventListener('input', updateTacheCheminPreview);

// --- Fonctions de sauvegarde ---

// Sauvegarder un lot
function saveLot() {
    const titre = document.getElementById('input-lot-titre').value;
    
    if (!titre) {
        alert('Veuillez saisir un titre pour le lot');
        return;
    }
    
    const formData = new FormData();
    formData.append('titre', titre);
    
    fetch('{{ route("taches.storeLot") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalLot')).hide();
            showSuccessMessage('Lot créé avec succès !');
            setTimeout(() => location.reload(), 500);
        } else {
            alert('Erreur: ' + (data.message || 'Erreur inconnue'));
        }
    })
    .catch(error => handleError(error));
}

// Sauvegarder un niveau
function saveNiveau() {
    const id_lot = document.getElementById('input-niveau-lot-id').value;
    const titre = document.getElementById('input-niveau-titre').value;
    
    if (!id_lot || !titre) {
        alert('Erreur interne: Lot ID manquant ou titre vide');
        return;
    }
    
    const formData = new FormData();
    formData.append('id_lot', id_lot);
    formData.append('titre_niveau', titre);
    
    fetch('{{ route("taches.storeNiveau") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            document.getElementById('input-niveau-titre').value = '';
            bootstrap.Modal.getInstance(document.getElementById('modalNiveau')).hide();
            showSuccessMessage('Niveau créé avec succès !');
            setTimeout(() => location.reload(), 500);
        } else {
            alert('Erreur: ' + (data.message || 'Erreur inconnue'));
        }
    })
    .catch(error => handleError(error));
}

// Sauvegarder une localisation
function saveLocalisation() {
    const id_niveau = document.getElementById('input-localisation-niveau-id').value;
    const titre = document.getElementById('input-loc-titre').value;
    
    if (!id_niveau || !titre) {
        alert('Erreur interne: Niveau ID manquant ou titre vide');
        return;
    }
    
    const formData = new FormData();
    formData.append('id_niveau', id_niveau);
    formData.append('titre_localisation', titre);
    
    fetch('{{ route("taches.storeLocalisation") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            document.getElementById('input-loc-titre').value = '';
            bootstrap.Modal.getInstance(document.getElementById('modalLocalisation')).hide();
            showSuccessMessage('Localisation créée avec succès !');
            setTimeout(() => location.reload(), 500);
        } else {
            alert('Erreur: ' + (data.message || 'Erreur inconnue'));
        }
    })
    .catch(error => handleError(error));
}

// Sauvegarder un corps de métier
function saveCorpsDeMetier() {
    const id_localisation = document.getElementById('input-corps-localisation-id').value;
    const id_corpmetier = document.getElementById('input-corps-select').value;
    
    if (!id_localisation || !id_corpmetier) {
        alert('Veuillez sélectionner un corps de métier');
        return;
    }
    
    const formData = new FormData();
    formData.append('id_localisation', id_localisation);
    formData.append('id_corpmetier', id_corpmetier);
    
    fetch('{{ route("taches.storeCorpsDeMetier") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            document.getElementById('input-corps-select').value = '';
            bootstrap.Modal.getInstance(document.getElementById('modalCorpsDeMetier')).hide();
            showSuccessMessage('Corps de métier associé avec succès !');
            setTimeout(() => location.reload(), 500);
        } else {
            alert('Erreur: ' + (data.message || 'Erreur inconnue'));
        }
    })
    .catch(error => handleError(error));
}

// Sauvegarder une tâche
function saveTache() {
    const tacheId = document.getElementById('input-tache-id').value;
    const id_corps_de_metier = document.getElementById('input-tache-corps-id').value;
    const categorie_id = document.getElementById('input-tache-categorie').value;
    const sous_categorie_id = document.getElementById('input-tache-sous-categorie').value;
    const rubrique_id = document.getElementById('input-tache-rubrique').value;
    const categorie_libelle = document.getElementById('input-tache-categorie-libelle').value;
    const sous_categorie_libelle = document.getElementById('input-tache-sous-categorie-libelle').value;
    const rubrique_libelle = document.getElementById('input-tache-rubrique-libelle').value;
    const nature_travaux = (document.getElementById('input-tache-nature').value || '').trim();
    const date_debut = document.getElementById('input-tache-debut').value;
    const date_fin = document.getElementById('input-tache-fin').value;
    const nbre_jr_previsionnelle = document.getElementById('input-tache-nbjours').value;
    const nbre_ouvriers = document.getElementById('input-tache-ouvriers').value;
    const nbre_aides = document.getElementById('input-tache-aides').value;
    const progression = document.getElementById('input-tache-progression').value;
    const statut = document.getElementById('input-tache-statut').value;

    if (!tacheId && !id_corps_de_metier) {
        alert('Corps de métier manquant.');
        return;
    }
    if (!categorie_id || !sous_categorie_id || !rubrique_id) {
        alert('Veuillez sélectionner Catégorie, Sous-catégorie et Rubrique.');
        return;
    }
    if (!nature_travaux) {
        alert('Veuillez décrire la nature des travaux à exécuter.');
        return;
    }

    const formData = new FormData();
    if (id_corps_de_metier) {
        formData.append('id_corps_de_metier', id_corps_de_metier);
    }
    formData.append('categorie_id', categorie_id);
    formData.append('categorie_libelle', categorie_libelle);
    formData.append('sous_categorie_id', sous_categorie_id);
    formData.append('sous_categorie_libelle', sous_categorie_libelle);
    formData.append('rubrique_id', rubrique_id);
    formData.append('rubrique_libelle', rubrique_libelle);
    formData.append('nature_travaux', nature_travaux);
    formData.append('date_debut', date_debut);
    formData.append('date_fin', date_fin);
    formData.append('nbre_jr_previsionnelle', nbre_jr_previsionnelle || 0);
    formData.append('nbre_ouvriers', nbre_ouvriers || 0);
    formData.append('nbre_aides', nbre_aides || 0);
    formData.append('progression', progression || 0);
    formData.append('statut', statut);

    let url = '{{ route("taches.storeTache") }}';
    if (tacheId) {
        url = '{{ url('/taches') }}/' + tacheId;
        formData.append('_method', 'PUT');
    }

    fetch(url, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(response => response.json().then(data => ({ ok: response.ok, data })))
    .then(({ ok, data }) => {
        if (ok && data.success) {
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalTache'));
            if (modal) modal.hide();
            showSuccessMessage(tacheId ? 'Tâche modifiée avec succès !' : 'Tâche créée avec succès !');
            setTimeout(() => location.reload(), 500);
        } else {
            const validation = data.errors ? Object.values(data.errors).flat()[0] : null;
            alert('Erreur: ' + (data.message || validation || 'Erreur inconnue'));
        }
    })
    .catch(error => handleError(error));
}

// Calculer nombre de jours pour tâche (inclusif : fin - début + 1)
function calculerJoursTache() {
    const dateDebut = document.getElementById('input-tache-debut').value;
    const dateFin = document.getElementById('input-tache-fin').value;
    const champNbreJours = document.getElementById('input-tache-nbjours');

    if (dateDebut && dateFin) {
        const debut = new Date(dateDebut + 'T00:00:00');
        const fin = new Date(dateFin + 'T00:00:00');
        const differenceMs = fin - debut;
        const differenceJours = Math.round(differenceMs / (1000 * 60 * 60 * 24));
        champNbreJours.value = differenceJours >= 0 ? (differenceJours + 1) : 0;
    } else {
        champNbreJours.value = 0;
    }
}

// Afficher message de succès
function showSuccessMessage(message) {
    const toast = document.createElement('div');
    toast.className = 'position-fixed top-0 end-0 p-3';
    toast.style.zIndex = '9999';
    toast.innerHTML = `
        <div class="toast show" role="alert">
            <div class="toast-header bg-success text-white">
                <i class="fas fa-check-circle me-2"></i>
                <strong class="me-auto">Succès</strong>
                <button type="button" class="btn-close btn-close-white" onclick="this.closest('.position-fixed').remove()"></button>
            </div>
            <div class="toast-body">
                ${message}
            </div>
        </div>
    `;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Message rapide et discret
function showQuickMessage(message) {
    const toast = document.createElement('div');
    toast.className = 'position-fixed bottom-0 end-0 p-3';
    toast.style.zIndex = '9999';
    toast.innerHTML = `
        <div class="alert alert-success alert-dismissible fade show m-0" role="alert" style="min-width: 200px;">
            ${message}
        </div>
    `;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.remove();
    }, 1500);
}

document.querySelectorAll('[data-org-delete]').forEach(function (btn) {
    const del = document.createElement('button');
    del.type = 'button';
    del.className = 'btn btn-outline-danger btn-org-delete';
    const titres = { lot: 'Supprimer ce lot', niveau: 'Supprimer ce niveau', localisation: 'Supprimer cette localisation' };
    del.title = titres[btn.dataset.orgDelete] || 'Supprimer';
    del.innerHTML = '<i class="fas fa-trash"></i>';
    del.addEventListener('click', function () {
        supprimerOrganisation(btn.dataset.orgDelete, btn.dataset.orgId);
    });
    btn.insertAdjacentElement('afterend', del);
});

function supprimerOrganisation(type, id) {
    const libelles = { lot: 'ce lot', niveau: 'ce niveau', localisation: 'cette localisation' };
    if (!confirm('Supprimer ' + (libelles[type] || 'cet élément') + ' créé par erreur ?')) return;
    const bases = { lot: '{{ url('/taches/lots') }}', niveau: '{{ url('/taches/niveaux') }}', localisation: '{{ url('/taches/localisations') }}' };
    const url = `${bases[type]}/${id}`;
    fetch(url, {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json().then(data => ({ ok: response.ok, data })))
    .then(({ ok, data }) => {
        if (!ok || !data.success) {
            alert(data.message || 'Suppression impossible');
            return;
        }
        location.reload();
    })
    .catch(() => alert('Erreur lors de la suppression'));
}

function changerStatutTache(select, tacheId) {
    const previous = select.dataset.statut || '';
    const value = select.value;
    const extra = {};
    if (previous === 'suspendu' && value !== 'suspendu') {
        const dateFin = window.prompt('Reprise des travaux : indiquez la nouvelle date de fin (AAAA-MM-JJ).');
        if (!dateFin) {
            select.value = previous;
            return;
        }
        extra.date_fin = dateFin;
    }
    updateTacheField(tacheId, 'statut', value, extra, select, previous);
}

// Mettre à jour un champ de tâche (progression ou statut)
function updateTacheField(tacheId, field, value, extra, select, previous) {
    const formData = new FormData();
    formData.append('field', field);
    formData.append('value', value);
    if (extra && extra.date_fin) {
        formData.append('date_fin', extra.date_fin);
    }
    
    fetch(`/taches/${tacheId}/update-field`, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: formData
    })
    .then(response => response.json().then(data => ({ ok: response.ok, data })))
    .then(({ ok, data }) => {
        if (ok && data.success) {
            if (field === 'progression') {
                const input = event.target;
                if (value >= 100) {
                    input.style.backgroundColor = '#d4edda';
                } else {
                    input.style.backgroundColor = '#fff3cd';
                }
                if (value >= 100 && data.tache && data.tache.nbre_de_jr_realise) {
                    setTimeout(() => location.reload(), 500);
                }
            } else if (field === 'statut') {
                setTimeout(() => location.reload(), 400);
                return;
            }
            showQuickMessage('✓ Mis à jour');
        } else {
            if (select && previous !== undefined) {
                select.value = previous;
            }
            const message = (data && data.message) || (data && data.errors && Object.values(data.errors).flat()[0]) || 'Erreur inconnue';
            alert('Erreur: ' + message);
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        if (select && previous !== undefined) {
            select.value = previous;
        }
        alert('Erreur lors de la mise à jour');
    });
}

function terminerTache(id) {
    if (!confirm('Marquer cette tâche comme terminée ?\nLa date de fin effective sera aujourd\'hui, la progression passera à 100 % et les jours réalisés seront recalculés.')) {
        return;
    }
    fetch(`/taches/${id}/terminer`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage('Tâche terminée');
            setTimeout(() => location.reload(), 400);
        } else {
            alert(data.message || 'Erreur');
        }
    })
    .catch(() => alert('Erreur lors de la clôture de la tâche'));
}

function showImageModal(imageUrl) {
    document.getElementById('imagePreview').src = imageUrl;
    new bootstrap.Modal(document.getElementById('modalImage')).show();
}

let voirImagesTacheIdCourant = null;
let voirImagesTacheIndex = 0;
let voirImagesTacheUrls = [];

function voirImagesTache(tacheId, startIndex) {
    voirImagesTacheIdCourant = tacheId;
    voirImagesTacheIndex = Math.max(0, parseInt(startIndex || 0, 10) || 0);
    voirImagesTacheUrls = [];

    const contenu = document.getElementById('voirImagesTacheContenu');
    const titre = document.getElementById('voirImagesTacheTitre');
    const compteur = document.getElementById('voirImagesTacheCompteur');
    contenu.innerHTML = '<div class="text-muted py-4">Chargement…</div>';
    titre.textContent = 'Tâche #' + tacheId;
    compteur.textContent = '';

    const gererBtn = document.getElementById('voirImagesTacheGererBtn');
    if (gererBtn) {
        gererBtn.dataset.tacheId = String(tacheId);
    }

    new bootstrap.Modal(document.getElementById('modalVoirImagesTache')).show();

    fetch(`/taches/${tacheId}/images`, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            contenu.innerHTML = '<div class="alert alert-danger mb-0">Impossible de charger les images.</div>';
            return;
        }
        titre.textContent = data.description || ('Tâche #' + tacheId);
        voirImagesTacheUrls = (data.images || [])
            .filter(img => !!img.url)
            .map(img => img.url);

        if (!voirImagesTacheUrls.length) {
            contenu.innerHTML = '<div class="text-muted py-4"><i class="fas fa-image fa-2x mb-2 d-block"></i>Aucune image associée à cette tâche.</div>';
            compteur.textContent = '0 image';
            return;
        }

        if (voirImagesTacheIndex >= voirImagesTacheUrls.length) {
            voirImagesTacheIndex = 0;
        }
        renderVoirImagesGalerie();
    })
    .catch(() => {
        contenu.innerHTML = '<div class="alert alert-danger mb-0">Erreur lors du chargement des images.</div>';
    });
}

function renderVoirImagesGalerie() {
    const contenu = document.getElementById('voirImagesTacheContenu');
    const compteur = document.getElementById('voirImagesTacheCompteur');
    const total = voirImagesTacheUrls.length;
    if (!total) return;

    const url = voirImagesTacheUrls[voirImagesTacheIndex];
    const hasNav = total > 1;

    contenu.innerHTML = `
        <div class="d-flex align-items-center justify-content-center gap-2">
            ${hasNav ? `
            <button type="button" class="btn btn-outline-secondary btn-lg" onclick="naviguerVoirImages(-1)" title="Précédente">
                <i class="fas fa-chevron-left"></i>
            </button>` : ''}
            <div class="flex-grow-1 text-center" style="min-width:0;">
                <img src=${JSON.stringify(url)} alt="Image ${voirImagesTacheIndex + 1}"
                     class="img-fluid rounded border"
                     style="max-height:70vh; object-fit:contain; cursor:zoom-in;"
                     onclick='showImageModal(${JSON.stringify(url)})'>
            </div>
            ${hasNav ? `
            <button type="button" class="btn btn-outline-secondary btn-lg" onclick="naviguerVoirImages(1)" title="Suivante">
                <i class="fas fa-chevron-right"></i>
            </button>` : ''}
        </div>
        ${hasNav ? `
        <div class="d-flex justify-content-center gap-2 mt-3 flex-wrap">
            ${voirImagesTacheUrls.map((u, i) => `
                <button type="button" class="btn p-0 border ${i === voirImagesTacheIndex ? 'border-primary border-2' : ''}"
                        style="width:64px;height:64px;overflow:hidden;border-radius:6px;"
                        onclick="voirImagesTacheIndex=${i};renderVoirImagesGalerie();"
                        title="Image ${i + 1}">
                    <img src=${JSON.stringify(u)} alt="Miniature ${i + 1}"
                         style="width:100%;height:100%;object-fit:cover;">
                </button>
            `).join('')}
        </div>` : ''}
    `;
    compteur.textContent = `Image ${voirImagesTacheIndex + 1} / ${total}`;
}

function naviguerVoirImages(delta) {
    const total = voirImagesTacheUrls.length;
    if (!total) return;
    voirImagesTacheIndex = (voirImagesTacheIndex + delta + total) % total;
    renderVoirImagesGalerie();
}

function ouvrirGestionDepuisGalerie() {
    const tacheId = voirImagesTacheIdCourant
        || document.getElementById('voirImagesTacheGererBtn')?.dataset?.tacheId;
    if (!tacheId) return;
    const modalEl = document.getElementById('modalVoirImagesTache');
    const modal = bootstrap.Modal.getInstance(modalEl);
    if (modal) modal.hide();
    setTimeout(() => openTacheImages(tacheId), 250);
}

function deleteTache(id) {
    if(confirm('Êtes-vous sûr de vouloir supprimer cette tâche ?')) {
        fetch(`/taches/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                showSuccessMessage('Tâche supprimée');
                setTimeout(() => location.reload(), 500);
            }
        });
    }
}

function openTacheCommentaires(tacheId) {
    document.getElementById('tacheCommentairesId').value = tacheId;
    document.getElementById('tacheCommentairesTexte').value = '';
    document.getElementById('tacheCommentairesListe').innerHTML = '<div class="text-muted text-center py-3">Chargement…</div>';
    const now = new Date();
    document.getElementById('tacheCommentairesDateAuto').textContent =
        now.toLocaleDateString('fr-FR') + ' ' + now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    new bootstrap.Modal(document.getElementById('modalTacheCommentaires')).show();
    chargerTacheCommentaires(tacheId);
}

function openTacheImages(tacheId) {
    document.getElementById('tacheImagesId').value = tacheId;
    document.getElementById('tacheImagesInput').value = '';
    document.getElementById('tacheImagesSlots').innerHTML =
        '<div class="col-12 text-muted text-center py-3">Chargement…</div>';
    new bootstrap.Modal(document.getElementById('modalTacheImages')).show();
    chargerTacheImages(tacheId);
}

function renderTacheImagesSlots(images) {
    const wrap = document.getElementById('tacheImagesSlots');
    const list = images || [];
    wrap.innerHTML = list.map((img) => {
        if (img.url) {
            return `
                <div class="col-md-4">
                    <div class="border rounded p-2 h-100 text-center">
                        <div class="small text-muted mb-2">Photo ${img.slot} / 3</div>
                        <img src=${JSON.stringify(img.url)} alt="Photo ${img.slot}"
                             class="img-fluid rounded mb-2"
                             style="max-height:160px; object-fit:cover; cursor:pointer;"
                             onclick='showImageModal(${JSON.stringify(img.url)})'>
                        <div class="d-grid gap-1">
                            <label class="btn btn-sm btn-outline-primary mb-0">
                                <i class="fas fa-sync-alt me-1"></i>Remplacer
                                <input type="file" accept="image/*" class="d-none"
                                       onchange="remplacerTacheImage(${img.slot}, this)">
                            </label>
                            <button type="button" class="btn btn-sm btn-outline-danger"
                                    onclick="supprimerTacheImage(${img.slot})">
                                <i class="fas fa-trash me-1"></i>Supprimer
                            </button>
                        </div>
                    </div>
                </div>`;
        }
        return `
            <div class="col-md-4">
                <div class="border rounded p-3 h-100 text-center bg-light">
                    <div class="small text-muted mb-2">Emplacement ${img.slot} / 3</div>
                    <div class="text-muted py-4">
                        <i class="fas fa-image fa-2x mb-2 d-block"></i>
                        Libre
                    </div>
                    <label class="btn btn-sm btn-outline-success mb-0">
                        <i class="fas fa-plus me-1"></i>Choisir
                        <input type="file" accept="image/*" class="d-none"
                               onchange="remplacerTacheImage(${img.slot}, this)">
                    </label>
                </div>
            </div>`;
    }).join('');

    const libres = list.filter(i => !i.url).length;
    const input = document.getElementById('tacheImagesInput');
    const btn = document.getElementById('tacheImagesUploadBtn');
    input.disabled = libres === 0;
    btn.disabled = libres === 0;
    input.title = libres === 0
        ? 'Maximum 3 photos atteint'
        : `Vous pouvez encore ajouter ${libres} photo(s)`;
}

function chargerTacheImages(tacheId) {
    fetch(`/taches/${tacheId}/images`, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            document.getElementById('tacheImagesSlots').innerHTML =
                '<div class="col-12"><div class="alert alert-danger mb-0">Impossible de charger les photos.</div></div>';
            return;
        }
        document.getElementById('tacheImagesTitre').textContent = data.description || ('Tâche #' + tacheId);
        renderTacheImagesSlots(data.images || []);
    })
    .catch(() => {
        document.getElementById('tacheImagesSlots').innerHTML =
            '<div class="col-12"><div class="alert alert-danger mb-0">Erreur lors du chargement.</div></div>';
    });
}

function uploadTacheImages() {
    const tacheId = document.getElementById('tacheImagesId').value;
    const input = document.getElementById('tacheImagesInput');
    const files = input.files ? Array.from(input.files) : [];
    if (!files.length) {
        alert('Sélectionnez au moins une photo.');
        return;
    }
    if (files.length > 3) {
        alert('Maximum 3 photos par tâche.');
        return;
    }

    const formData = new FormData();
    files.forEach((file) => formData.append('images[]', file));

    fetch(`/taches/${tacheId}/images`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: formData
    })
    .then(r => r.json().then(data => ({ ok: r.ok, data })))
    .then(({ ok, data }) => {
        if (ok && data.success) {
            input.value = '';
            showQuickMessage('✓ Photo(s) enregistrée(s)');
            renderTacheImagesSlots(data.images || []);
        } else {
            alert(data.message || 'Erreur lors de l\'enregistrement');
        }
    })
    .catch(() => alert('Erreur lors de l\'enregistrement des photos'));
}

function remplacerTacheImage(slot, inputEl) {
    const tacheId = document.getElementById('tacheImagesId').value;
    const file = inputEl && inputEl.files ? inputEl.files[0] : null;
    if (!file) return;

    const formData = new FormData();
    formData.append('slot', slot);
    formData.append('images[]', file);

    fetch(`/taches/${tacheId}/images`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: formData
    })
    .then(r => r.json().then(data => ({ ok: r.ok, data })))
    .then(({ ok, data }) => {
        if (ok && data.success) {
            showQuickMessage('✓ Photo mise à jour');
            renderTacheImagesSlots(data.images || []);
        } else {
            alert(data.message || 'Erreur lors du remplacement');
        }
    })
    .catch(() => alert('Erreur lors du remplacement de la photo'));
}

function supprimerTacheImage(slot) {
    const tacheId = document.getElementById('tacheImagesId').value;
    if (!confirm('Supprimer cette photo ?')) return;

    fetch(`/taches/${tacheId}/images?slot=${slot}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showQuickMessage('✓ Photo supprimée');
            renderTacheImagesSlots(data.images || []);
        } else {
            alert(data.message || 'Erreur lors de la suppression');
        }
    })
    .catch(() => alert('Erreur lors de la suppression de la photo'));
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function renderTacheCommentaires(list) {
    const wrap = document.getElementById('tacheCommentairesListe');
    if (!list || !list.length) {
        wrap.innerHTML = '<div class="text-muted text-center py-3">Aucun commentaire pour cette tâche.</div>';
        return;
    }
    wrap.innerHTML = list.map(c => `
        <div class="border rounded p-3 mb-2" data-commentaire-id="${c.id}">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="small text-muted mb-1">
                        <i class="far fa-calendar-alt me-1"></i>${escapeHtml(c.date)}
                        <span class="mx-1">·</span>
                        <i class="far fa-user me-1"></i>${escapeHtml(c.auteur)}
                    </div>
                    <div style="white-space: pre-wrap;">${escapeHtml(c.commentaire)}</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger" title="Supprimer"
                        onclick="supprimerTacheCommentaire(${c.id})">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `).join('');
}

function chargerTacheCommentaires(tacheId) {
    fetch(`/taches/${tacheId}/commentaires`, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            document.getElementById('tacheCommentairesListe').innerHTML =
                '<div class="alert alert-danger mb-0">Impossible de charger les commentaires.</div>';
            return;
        }
        document.getElementById('tacheCommentairesTitre').textContent = data.description || ('Tâche #' + tacheId);
        renderTacheCommentaires(data.commentaires || []);
    })
    .catch(() => {
        document.getElementById('tacheCommentairesListe').innerHTML =
            '<div class="alert alert-danger mb-0">Erreur lors du chargement.</div>';
    });
}

function ajouterTacheCommentaire() {
    const tacheId = document.getElementById('tacheCommentairesId').value;
    const texte = (document.getElementById('tacheCommentairesTexte').value || '').trim();
    if (!texte) {
        alert('Veuillez saisir un commentaire.');
        return;
    }
    const formData = new FormData();
    formData.append('commentaire', texte);

    fetch(`/taches/${tacheId}/commentaires`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            document.getElementById('tacheCommentairesTexte').value = '';
            showQuickMessage('✓ Commentaire ajouté');
            chargerTacheCommentaires(tacheId);
        } else {
            alert(data.message || 'Erreur lors de l\'ajout');
        }
    })
    .catch(() => alert('Erreur lors de l\'ajout du commentaire'));
}

function supprimerTacheCommentaire(commentaireId) {
    const tacheId = document.getElementById('tacheCommentairesId').value;
    if (!confirm('Supprimer ce commentaire ?')) return;

    fetch(`/taches/${tacheId}/commentaires/${commentaireId}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showQuickMessage('✓ Commentaire supprimé');
            chargerTacheCommentaires(tacheId);
        } else {
            alert(data.message || 'Erreur lors de la suppression');
        }
    })
    .catch(() => alert('Erreur lors de la suppression'));
}
</script>
@endpush
