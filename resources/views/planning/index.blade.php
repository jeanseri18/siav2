@extends('layouts.app')

@section('content')
@include('sublayouts.contrat')

<style>
.planning-container {
    overflow-x: auto;
    margin-top: 20px;
}

.planning-table {
    min-width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}

.planning-table th,
.planning-table td {
    border: 1px solid #dee2e6;
    padding: 6px 4px;
    font-size: 0.8rem;
}

.planning-table thead th {
    background-color: #495057;
    color: white;
    font-weight: 600;
    position: sticky;
    top: 0;
    z-index: 10;
    text-align: center;
    font-size: 0.75rem;
}

/* Jours du mois : lisibles (noir / bleu foncé) sur fond clair */
.planning-table thead th.date-col {
    background-color: #ffffff !important;
    color: #033d71 !important;
    font-weight: 700;
    font-size: 0.72rem;
    line-height: 1.15;
}
.planning-table thead th.date-col .day-num {
    color: #0b1f3a !important;
    font-weight: 800;
    font-size: 0.78rem;
}
.planning-table thead th.date-col .day-dow {
    color: #033d71 !important;
    font-weight: 600;
    font-size: 0.58rem;
    text-transform: uppercase;
    opacity: 0.9;
}
.planning-table thead th.date-col.weekend-col {
    background-color: #ffe5e5 !important;
}
.planning-table thead th.date-col.sunday-col {
    background-color: #f5b8b8 !important;
}
.planning-table thead th.date-col.holiday-col {
    background-color: #e8a0a0 !important;
}
.planning-table thead th.date-col .fa-lock {
    color: #7a1f1f !important;
    opacity: 1 !important;
}

.planning-table .task-col {
    background-color: #f8f9fa;
    font-weight: 500;
    min-width: 250px;
    max-width: 250px;
    position: sticky;
    left: 0;
    z-index: 5;
    font-size: 0.8rem;
}

.planning-table .date-col {
    background-color: #fff;
    min-width: 35px;
    max-width: 35px;
    width: 35px;
    text-align: center;
    vertical-align: middle;
    padding: 4px 2px;
    font-size: 0.75rem;
}

.planning-table .date-input-col,
.planning-table .actions-col {
    position: sticky;
    z-index: 6;
    background-color: #fff;
}

.planning-table thead th.task-col,
.planning-table thead th.date-input-col,
.planning-table thead th.actions-col {
    z-index: 12;
}

.planning-table th:nth-child(2),
.planning-table td:nth-child(2) {
    left: 250px;
}

.planning-table th:nth-child(3),
.planning-table td:nth-child(3) {
    left: 388px;
}

.planning-table .actions-col {
    left: 526px;
    min-width: 90px;
    width: 90px;
    max-width: 90px;
}

.add-task-row td.date-input-col,
.add-task-row td.actions-col,
.add-task-row td.task-col {
    vertical-align: top;
}

.planning-table .date-input-col {
    min-width: 138px !important;
    max-width: 138px !important;
    width: 138px !important;
    vertical-align: middle;
}

.planning-table .date-input-col input[type="date"] {
    width: 100%;
    min-width: 128px;
    font-size: 0.8rem;
    padding: 0.25rem 0.35rem;
}

.planning-table .week-header {
    background-color: #033d71;
    color: white;
    text-align: center;
    font-weight: bold;
    font-size: 0.7rem;
}

.planning-table .month-header {
    background-color: #6c757d;
    color: white;
    text-align: center;
    font-weight: bold;
    font-size: 0.75rem;
}

.task-bar {
    height: 22px;
    border-radius: 3px;
    display: block;
    margin: 0 auto;
    color: white;
    font-size: 0.65rem;
    font-weight: 600;
    cursor: pointer;
    transition: box-shadow 0.2s;
}

.task-bar:hover {
    box-shadow: 0 2px 6px rgba(0,0,0,0.25);
}

.task-bar.non_demarre {
    background-color: #6c757d;
}

.task-bar.en_cours {
    background-color: #0dcaf0;
}

.task-bar.retard {
    background-color: #dc3545;
}

.task-bar.termine {
    background-color: #198754;
}

.category-row td {
    background-color: #17a2b8 !important;
    color: #fff !important;
    font-weight: bold;
}

.planning-table tr.category-row td.task-col {
    max-width: 250px;
    z-index: 6;
}

.planning-table tr.category-row .btn-add-planning {
    background: #fff;
    color: #0f6674;
    border: 0;
    font-weight: 600;
    white-space: nowrap;
}

.planning-table tr.rubrique-row .btn-add-planning {
    background: #033d71;
    color: #fff;
    border: 0;
    font-weight: 600;
    white-space: nowrap;
}

.planning-table tr.subcategory-row td,
.planning-table tr.rubrique-row td {
    font-weight: 600;
}

.planning-table tr.subcategory-row td {
    background-color: #d6dde3 !important;
    color: #1f2a33 !important;
}

.planning-table tr.rubrique-row td {
    background-color: #f4f6f8 !important;
    color: #3d4a54 !important;
    font-weight: 500;
}

.planning-table tr.subcategory-row td.task-col,
.planning-table tr.rubrique-row td.task-col {
    max-width: 250px;
    z-index: 6;
}

.task-row:hover {
    background-color: #f1f3f5;
}

.add-task-row {
    background-color: #fff3cd;
}

.weekend-col {
    background-color: #ffe5e5 !important;
}

.sunday-col {
    background-color: #f5b8b8 !important;
}

.holiday-col {
    background-color: #e8a0a0 !important;
}

.locked-col {
    background-image: repeating-linear-gradient(
        -45deg,
        rgba(120, 0, 0, 0.08),
        rgba(120, 0, 0, 0.08) 4px,
        transparent 4px,
        transparent 8px
    ) !important;
    position: relative;
}

.locked-day-marker {
    height: 22px;
    margin: 0 auto;
    border-radius: 2px;
    background: transparent;
    border: 1px dashed rgba(120, 0, 0, 0.35);
}

.btn-add-planning {
    font-size: 0.7rem;
    padding: 0.2rem 0.45rem;
    margin-left: 0.6rem;
    vertical-align: middle;
}

.planning-container {
    max-height: 80vh;
    overflow: auto;
}

.planning-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    font-size: 0.8rem;
    color: #495057;
    margin-top: 0.5rem;
}

.planning-legend span {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}

.legend-swatch {
    width: 14px;
    height: 14px;
    border-radius: 2px;
    border: 1px solid rgba(0,0,0,0.15);
    display: inline-block;
}
</style>

<div class="container-fluid mt-4">
    <div class="row mb-3">
        <div class="col-12">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h2 class="mb-1">
                        <i class="fas fa-calendar-alt"></i>
                        Planning du contrat - {{ $contrat->nom_contrat }}
                    </h2>
                    <div>
                        <span class="badge bg-secondary">Version {{ $version->version }}</span>
                        <span class="badge {{ $version->statut === 'valide' ? 'bg-success' : ($version->statut === 'soumis' ? 'bg-info' : ($version->statut === 'refuse' ? 'bg-danger' : 'bg-warning text-dark')) }}">
                            {{ $version->statut_label }}
                        </span>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if($canEdit && auth()->user()->hasPermission('planning.create'))
                    <form action="{{ route('planning.soumettre') }}" method="POST" class="d-inline" onsubmit="return confirm('Soumettre ce planning au Responsable technique ?')">
                        @csrf
                        <button type="submit" class="btn btn-info text-white">
                            <i class="fas fa-paper-plane"></i> Soumettre
                        </button>
                    </form>
                    @endif

                    @if($version->statut === 'soumis' && $isRt)
                    <form action="{{ route('planning.valider') }}" method="POST" class="d-inline" onsubmit="return confirm('Valider ce planning ?')">
                        @csrf
                        <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Valider</button>
                    </form>
                    <form action="{{ route('planning.refuser') }}" method="POST" class="d-inline" onsubmit="return confirm('Refuser ce planning ?')">
                        @csrf
                        <button type="submit" class="btn btn-warning"><i class="fas fa-times"></i> Refuser</button>
                    </form>
                    @endif

                    @if($version->statut === 'valide')
                    <form action="{{ route('planning.mise-a-jour') }}" method="POST" class="d-inline" onsubmit="return confirm('Créer une nouvelle version modifiable du planning ?')">
                        @csrf
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-sync"></i> Mise à jour planning
                        </button>
                    </form>
                    @endif

                    <button type="button" class="btn btn-outline-danger" onclick="openJoursFeriesModal()">
                        <i class="fas fa-calendar-times"></i> Jours fériés
                    </button>

                    <button class="btn btn-outline-secondary" onclick="exportPlanning()">
                        <i class="fas fa-file-export"></i> Exporter
                    </button>
                </div>
            </div>
            <div class="planning-legend">
                <span><i class="legend-swatch" style="background:#f5b8b8;"></i> Dimanche (verrouillé)</span>
                <span><i class="legend-swatch" style="background:#e8a0a0;"></i> Jour férié (verrouillé)</span>
                <span><i class="legend-swatch" style="background:#6c757d;"></i> Jour travaillé</span>
                <span class="text-muted">Les barres de tâches ne remplissent ni les dimanches ni les jours fériés.</span>
            </div>
        </div>
    </div>

    <div class="planning-container">
        <table class="planning-table table table-bordered table-sm">
            <thead>
                <!-- Ligne des mois -->
                <tr>
                    <th class="task-col">TÂCHE</th>
                    <th class="month-header date-input-col">DÉBUT</th>
                    <th class="month-header date-input-col">FIN</th>
                    @if($canEdit)
                    <th class="month-header actions-col">ACTIONS</th>
                    @endif
                    @php
                        $moisActuel = '';
                        $compteurMois = 0;
                        $colonnesMois = [];
                    @endphp
                    @foreach($jours as $jour)
                        @if($jour['moisChange'])
                            @if($compteurMois > 0)
                                @php
                                    $colonnesMois[] = ['mois' => strtoupper($moisActuel), 'count' => $compteurMois];
                                @endphp
                            @endif
                            @php
                                $moisActuel = $jour['mois'];
                                $compteurMois = 1;
                            @endphp
                        @else
                            @php $compteurMois++; @endphp
                        @endif
                    @endforeach
                    @if($compteurMois > 0)
                        @php
                            $colonnesMois[] = ['mois' => strtoupper($moisActuel), 'count' => $compteurMois];
                        @endphp
                    @endif
                    @foreach($colonnesMois as $moisCol)
                        <th colspan="{{ $moisCol['count'] }}" class="month-header">{{ $moisCol['mois'] }}</th>
                    @endforeach
                </tr>
                <!-- Ligne des semaines et jours -->
                <tr>
                    <th class="task-col"></th>
                    <th class="date-input-col"></th>
                    <th class="date-input-col"></th>
                    @if($canEdit)<th class="actions-col"></th>@endif
                    @foreach($jours as $jour)
                        <th class="date-col
                            {{ !empty($jour['isWeekend']) ? 'weekend-col' : '' }}
                            {{ !empty($jour['isSunday']) ? 'sunday-col' : '' }}
                            {{ !empty($jour['isHoliday']) ? 'holiday-col' : '' }}
                            {{ !empty($jour['isLocked']) ? 'locked-col' : '' }}"
                            @if($jour['date']->isSameDay(now()->copy()->startOfMonth())) id="planning-mois-courant" @endif
                            title="{{ $jour['date']->locale('fr')->translatedFormat('l d F Y') }}{{ !empty($jour['lockReason']) ? ' — '.$jour['lockReason'].' (verrouillé)' : '' }}">
                            @if($jour['numSemaine'])
                                <div style="font-weight: bold; font-size: 0.6rem; color:#033d71;">{{ $jour['numSemaine'] }}</div>
                            @endif
                            <div class="day-dow">{{ $jour['date']->locale('fr')->isoFormat('dd') }}</div>
                            <div class="day-num">
                                {{ $jour['jour'] }}
                                @if(!empty($jour['isLocked']))
                                    <i class="fas fa-lock" style="font-size:0.55rem;"></i>
                                @endif
                            </div>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <!-- Ligne d'ajout de tâche (masquée par défaut) -->
                <tr id="add-task-row" class="add-task-row" style="display: none;">
                    <td class="task-col">
                        <input type="text" class="form-control form-control-sm" id="new-task-name" placeholder="Nom de la ligne" style="font-size: 0.75rem;">
                        <input type="hidden" id="new-task-category">
                        <input type="hidden" id="new-task-souscategorie">
                        <input type="hidden" id="new-task-rubrique">
                        <select class="form-select form-select-sm mt-1" id="new-task-statut">
                            <option value="non_demarre">Non démarré</option>
                            <option value="en_cours">En cours</option>
                            <option value="retard">En retard</option>
                            <option value="termine">Terminé</option>
                        </select>
                    </td>
                    <td class="date-input-col">
                        <input type="date" class="form-control form-control-sm" id="new-task-debut">
                    </td>
                    <td class="date-input-col">
                        <input type="date" class="form-control form-control-sm" id="new-task-fin">
                    </td>
                    @if($canEdit)
                    <td class="actions-col text-nowrap">
                        <button type="button" class="btn btn-sm btn-success" onclick="saveNewTask()" title="Enregistrer">
                            <i class="fas fa-check"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="toggleAddTaskRow()" title="Annuler">
                            <i class="fas fa-times"></i>
                        </button>
                    </td>
                    @endif
                    <td colspan="{{ count($jours) }}"></td>
                </tr>

                @php
                    $totalJours = count($jours);
                    $colspanBase = 3 + ($canEdit ? 1 : 0) + $totalJours;
                @endphp

                @forelse($categories as $categorie)
                    <tr class="category-row" id="categorie-{{ $categorie->id }}">
                        <td class="task-col">
                            <strong class="d-block text-truncate">{{ $categorie->nom }}</strong>
                        </td>
                        <td colspan="{{ max($colspanBase - 1, 1) }}"></td>
                    </tr>
                    @foreach($sousParCategorie[$categorie->id] ?? [] as $sousCategorie)
                        <tr class="subcategory-row">
                            <td class="task-col">
                                <span class="d-block text-truncate ps-2">{{ $sousCategorie->nom }}</span>
                            </td>
                            <td colspan="{{ max($colspanBase - 1, 1) }}"></td>
                        </tr>
                        @foreach($sousCategorie->rubriques as $rubrique)
                            <tr class="rubrique-row" id="rubrique-{{ $rubrique->id }}">
                                <td class="task-col">
                                    <span class="d-block text-truncate ps-3">{{ $rubrique->nom }}</span>
                                    @if($canEdit)
                                    <button type="button" class="btn btn-sm btn-add-planning mt-1 ms-3"
                                            onclick="ouvrirAjoutLigne({{ $rubrique->id }}, {{ $categorie->id }}, {{ $sousCategorie->id }})"
                                            title="Ajouter une ligne sous {{ $rubrique->nom }}">
                                        <i class="fas fa-plus"></i> Ajouter une ligne
                                    </button>
                                    @endif
                                </td>
                                <td colspan="{{ max($colspanBase - 1, 1) }}"></td>
                            </tr>
                            <tr id="ancre-rubrique-{{ $rubrique->id }}" hidden></tr>
                            @foreach($lignesParRubrique[$rubrique->id] ?? [] as $planning)
                                @include('planning.partials.task-row', [
                                    'planning' => $planning,
                                    'jours' => $jours,
                                    'canEdit' => $canEdit,
                                    'categorieId' => $categorie->id,
                                    'rubriqueId' => $rubrique->id,
                                ])
                            @endforeach
                        @endforeach
                    @endforeach
                    @foreach($lignesParCategorie[$categorie->id] ?? [] as $planning)
                        @include('planning.partials.task-row', [
                            'planning' => $planning,
                            'jours' => $jours,
                            'canEdit' => $canEdit,
                            'categorieId' => $categorie->id,
                        ])
                    @endforeach
                @empty
                    <tr>
                        <td colspan="{{ $colspanBase }}" class="text-center text-muted py-4">
                            Aucune catégorie. Validez d'abord un DQE pour ce contrat.
                        </td>
                    </tr>
                @endforelse

                @foreach($lignesSansCategorie as $planning)
                    @include('planning.partials.task-row', ['planning' => $planning, 'jours' => $jours, 'canEdit' => $canEdit, 'sansCategorie' => true])
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Modal gestion des jours fériés --}}
<div class="modal fade" id="modalJoursFeries" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-calendar-times me-2"></i>Jours fériés</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">
                    Les dimanches sont verrouillés automatiquement. Un jour férié saisi pour une année
                    est repris par tous les plannings de cette année : aucune barre de tâche ne s’affiche ce jour-là.
                </p>
                <div class="row g-2 align-items-end mb-3">
                    <div class="col-md-3">
                        <label class="form-label">Année</label>
                        <input type="number" class="form-control" id="ferie-annee" value="{{ $anneeFeries ?? now()->year }}" min="2020" max="2100">
                    </div>
                    <div class="col-md-3">
                        <button type="button" class="btn btn-outline-primary w-100" onclick="chargerJoursFeries()">
                            <i class="fas fa-sync"></i> Charger
                        </button>
                    </div>
                </div>
                <div class="row g-2 align-items-end mb-3 border rounded p-3 bg-light">
                    <div class="col-md-4">
                        <label class="form-label">Date</label>
                        <input type="date" class="form-control" id="ferie-date">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Libellé</label>
                        <input type="text" class="form-control" id="ferie-libelle" placeholder="Ex: Fête nationale">
                    </div>
                    <div class="col-md-3">
                        <button type="button" class="btn btn-danger w-100" onclick="ajouterJourFerie()">
                            <i class="fas fa-plus"></i> Ajouter
                        </button>
                    </div>
                </div>
                <div id="feries-liste" class="table-responsive">
                    <div class="text-muted text-center py-3">Chargement…</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="location.reload()">Fermer</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.querySelector('.planning-container');
    const moisCourant = document.getElementById('planning-mois-courant');
    if (!container || !moisCourant) return;
    const actions = container.querySelector('thead .actions-col');
    const bordGauche = actions
        ? actions.getBoundingClientRect().right
        : container.getBoundingClientRect().left;
    container.scrollLeft += moisCourant.getBoundingClientRect().left - bordGauche;
});

function toggleAddTaskRow() {
    const row = document.getElementById('add-task-row');
    row.style.display = 'none';
    document.getElementById('new-task-name').value = '';
}

function ouvrirAjoutLigne(rubriqueId, categorieId, sousCategorieId) {
    const row = document.getElementById('add-task-row');
    const lignes = document.querySelectorAll('tr.task-row[data-rubrique="' + rubriqueId + '"]');
    const ancre = lignes.length
        ? lignes[lignes.length - 1]
        : document.getElementById('ancre-rubrique-' + rubriqueId);
    if (!ancre) return;
    ancre.after(row);
    row.style.display = 'table-row';
    document.getElementById('new-task-category').value = categorieId || '';
    document.getElementById('new-task-souscategorie').value = sousCategorieId || '';
    document.getElementById('new-task-rubrique').value = rubriqueId || '';
    document.getElementById('new-task-name').value = '';
    document.getElementById('new-task-debut').value = '';
    document.getElementById('new-task-fin').value = '';
    document.getElementById('new-task-name').focus();
    row.scrollIntoView({ block: 'nearest' });
}

function saveLigneDqe(btn) {
    const tr = btn.closest('tr');
    const nom = tr.dataset.nom || '';
    const categorie = tr.dataset.souscategorie || '';
    const debut = tr.querySelector('.planning-debut').value;
    const fin = tr.querySelector('.planning-fin').value;
    if (!nom || !debut || !fin) {
        alert('Indiquez la date de début et la date de fin de cette ligne du DQE.');
        return;
    }
    const formData = new FormData();
    formData.append('nom_tache_planning', nom);
    if (categorie) formData.append('id_souscategorie', categorie);
    formData.append('date_debut', debut);
    formData.append('date_fin', fin);
    formData.append('statut', 'non_demarre');
    btn.disabled = true;
    fetch('{{ route("planning.store") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage('Ligne du DQE ajoutée au planning.');
            setTimeout(() => location.reload(), 800);
        } else {
            alert('Erreur: ' + (data.message || 'Erreur inconnue'));
            btn.disabled = false;
        }
    })
    .catch(() => {
        alert('Erreur lors de l\'enregistrement');
        btn.disabled = false;
    });
}

function saveNewTask() {
    const nom = document.getElementById('new-task-name').value;
    const categorie = document.getElementById('new-task-category').value;
    const sousCategorie = document.getElementById('new-task-souscategorie').value;
    const rubrique = document.getElementById('new-task-rubrique').value;
    const debut = document.getElementById('new-task-debut').value;
    const fin = document.getElementById('new-task-fin').value;
    const statut = document.getElementById('new-task-statut').value;
    
    if (!nom || !debut || !fin) {
        alert('Indiquez le nom de la ligne, puis les dates.');
        return;
    }
    
    const formData = new FormData();
    formData.append('nom_tache_planning', nom);
    if (categorie) formData.append('id_categorie', categorie);
    if (sousCategorie) formData.append('id_souscategorie', sousCategorie);
    if (rubrique) formData.append('id_rubrique', rubrique);
    formData.append('date_debut', debut);
    formData.append('date_fin', fin);
    formData.append('statut', statut);
    
    fetch('{{ route("planning.store") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            showSuccessMessage('Tâche ajoutée au planning !');
            setTimeout(() => location.reload(), 800);
        } else {
            alert('Erreur: ' + (data.message || 'Erreur inconnue'));
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Erreur lors de l\'ajout');
    });
}

function exportPlanning() {
    alert('Fonctionnalité d\'export en cours de développement...');
}

function updatePlanningRow(id, btn) {
    const tr = btn.closest('tr');
    const payload = {
        nom_tache_planning: tr.querySelector('.planning-nom').value,
        date_debut: tr.querySelector('.planning-debut').value,
        date_fin: tr.querySelector('.planning-fin').value
    };
    if (!payload.nom_tache_planning || !payload.date_debut || !payload.date_fin) {
        alert('Nom et dates obligatoires');
        return;
    }
    btn.disabled = true;
    fetch(`{{ url('/planning') }}/${id}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage(data.message);
            setTimeout(() => location.reload(), 600);
        } else {
            alert(data.message || 'Erreur');
            btn.disabled = false;
        }
    })
    .catch(() => {
        alert('Erreur lors de la mise à jour');
        btn.disabled = false;
    });
}

function deletePlanningRow(id) {
    if (!confirm('Supprimer cette ligne ? Son nom, ses dates et sa barre disparaîtront.')) return;
    fetch(`{{ url('/planning') }}/${id}`, {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage(data.message);
            setTimeout(() => location.reload(), 600);
        } else {
            alert(data.message || 'Erreur');
        }
    })
    .catch(() => alert('Erreur lors de la suppression'));
}

function showSuccessMessage(message) {
    const toast = document.createElement('div');
    toast.className = 'position-fixed top-0 end-0 p-3';
    toast.style.zIndex = '9999';
    toast.innerHTML = `
        <div class="toast show" role="alert">
            <div class="toast-header bg-success text-white">
                <i class="fas fa-check-circle me-2"></i>
                <strong class="me-auto">Succès</strong>
            </div>
            <div class="toast-body">${message}</div>
        </div>
    `;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

function openJoursFeriesModal() {
    new bootstrap.Modal(document.getElementById('modalJoursFeries')).show();
    chargerJoursFeries();
}

function chargerJoursFeries() {
    const annee = document.getElementById('ferie-annee').value || new Date().getFullYear();
    const wrap = document.getElementById('feries-liste');
    wrap.innerHTML = '<div class="text-muted text-center py-3">Chargement…</div>';

    fetch(`{{ url('/jours-feries') }}?annee=${encodeURIComponent(annee)}`, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            wrap.innerHTML = '<div class="alert alert-danger mb-0">Impossible de charger la liste.</div>';
            return;
        }
        const list = data.jours || [];
        if (!list.length) {
            wrap.innerHTML = `<div class="text-muted text-center py-3">Aucun jour férié saisi pour ${data.annee}.</div>`;
            return;
        }
        wrap.innerHTML = `
            <table class="table table-sm table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Date</th><th>Libellé</th><th style="width:70px;"></th></tr>
                </thead>
                <tbody>
                    ${list.map(j => `
                        <tr>
                            <td>${j.date_fr}</td>
                            <td>${j.libelle}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="supprimerJourFerie(${j.id})" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>`;
    })
    .catch(() => {
        wrap.innerHTML = '<div class="alert alert-danger mb-0">Erreur lors du chargement.</div>';
    });
}

function ajouterJourFerie() {
    const date = document.getElementById('ferie-date').value;
    const libelle = (document.getElementById('ferie-libelle').value || '').trim();
    if (!date || !libelle) {
        alert('Date et libellé obligatoires');
        return;
    }
    const formData = new FormData();
    formData.append('date', date);
    formData.append('libelle', libelle);

    fetch(`{{ route('jours-feries.store') }}`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(async r => {
        const data = await r.json().catch(() => ({}));
        if (!r.ok || !data.success) {
            const msg = data.message || (data.errors ? Object.values(data.errors).flat().join('\n') : 'Erreur');
            throw new Error(msg);
        }
        return data;
    })
    .then(() => {
        document.getElementById('ferie-libelle').value = '';
        const y = date.substring(0, 4);
        document.getElementById('ferie-annee').value = y;
        showSuccessMessage('Jour férié ajouté');
        chargerJoursFeries();
    })
    .catch(err => alert(err.message || 'Erreur lors de l\'ajout'));
}

function supprimerJourFerie(id) {
    if (!confirm('Supprimer ce jour férié ?')) return;
    fetch(`{{ url('/jours-feries') }}/${id}`, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage('Jour férié supprimé');
            chargerJoursFeries();
        } else {
            alert(data.message || 'Erreur');
        }
    })
    .catch(() => alert('Erreur lors de la suppression'));
}
</script>
@endpush
