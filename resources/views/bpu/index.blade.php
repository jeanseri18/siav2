@extends('layouts.app')

@section('content')
@include('sublayouts.contrat')

<style>
    table {
        border-collapse: collapse;
        width: 100%;
    }
    td, th {
        border: 1px solid black;
        padding: 10px;
    }
    tr {
        border-bottom: 1px solid black;
    }
</style>

<div class="container-fluid" style="font-size: 12px;">
    <h2 class="mb-4">Bordereaux de prix unitaires</h2>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    
    @if($contratId)
        <div class="alert alert-info mb-3">
            <strong>Mode Contrat:</strong> Vous visualisez les BPU spécifiques au contrat et les BPU utilitaires.
        </div>

        @isset($bpuWorkflow)
        <div class="card mb-3 border-{{ $bpuWorkflow->statut_badge_class }}">
            <div class="card-body py-3">
                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                    <div>
                        <strong>Circuit validation BPU :</strong>
                        <span class="badge bg-{{ $bpuWorkflow->statut_badge_class }}">{{ $bpuWorkflow->statut_label }}</span>
                        <div class="small text-muted mt-1">
                            1) Saisie collaborateur → 2) Enregistrement RT → 3) Approbation RAF → 4) Validation DG
                            @if($bpuWorkflow->disponiblePourDqe())
                                <br><span class="text-success"><i class="fas fa-check"></i> Disponible pour montage DQE</span>
                            @else
                                <br><span class="text-danger"><i class="fas fa-lock"></i> Pas encore disponible pour le DQE (validation DG requise)</span>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @if($bpuWorkflow->statut === \App\Models\BpuContratWorkflow::STATUT_EN_SAISIE && auth()->user()->hasPermission('bpu.workflow.enregistrer'))
                        <form method="POST" action="{{ route('bpu.workflow.enregistrer') }}" onsubmit="return confirm('Enregistrer le BPU au niveau RT ?');">
                            @csrf
                            <input type="hidden" name="contrat_id" value="{{ $contratId }}">
                            <button type="submit" class="btn btn-warning btn-sm">1. Enregistrer (RT)</button>
                        </form>
                        @endif

                        @if($bpuWorkflow->statut === \App\Models\BpuContratWorkflow::STATUT_ENREGISTRE_RT && auth()->user()->hasPermission('bpu.workflow.approuver'))
                        <form method="POST" action="{{ route('bpu.workflow.approuver') }}" onsubmit="return confirm('Approuver le BPU (RAF) ? Le collaborateur ne pourra plus modifier.');">
                            @csrf
                            <input type="hidden" name="contrat_id" value="{{ $contratId }}">
                            <button type="submit" class="btn btn-info btn-sm">2. Approuver (RAF)</button>
                        </form>
                        @endif

                        @if($bpuWorkflow->statut === \App\Models\BpuContratWorkflow::STATUT_APPROUVE_RAF && auth()->user()->hasPermission('bpu.workflow.valider'))
                        <form method="POST" action="{{ route('bpu.workflow.valider') }}" onsubmit="return confirm('Valider le BPU (DG) ? Plus aucune modification possible ensuite.');">
                            @csrf
                            <input type="hidden" name="contrat_id" value="{{ $contratId }}">
                            <button type="submit" class="btn btn-success btn-sm">3. Valider (DG)</button>
                        </form>
                        @endif

                        @if($bpuWorkflow->statut === \App\Models\BpuContratWorkflow::STATUT_VALIDE_DG && auth()->user()->hasPermission('bpu.workflow.deverrouiller'))
                        <form method="POST" action="{{ route('bpu.workflow.deverrouiller') }}" onsubmit="return confirm('Rendre le BPU à nouveau modifiable ? Le circuit devra être rejoué.');">
                            @csrf
                            <input type="hidden" name="contrat_id" value="{{ $contratId }}">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Déverrouiller (DG)</button>
                        </form>
                        @endif
                    </div>
                </div>
                @if(isset($bpuEditable) && ! $bpuEditable)
                <div class="alert alert-warning mb-0 mt-3 py-2">
                    <i class="fas fa-lock"></i> Modifications verrouillées pour votre profil à ce stade.
                </div>
                @endif
            </div>
        </div>
        @endisset
        
        <!-- Navigation entre les sections -->
        <ul class="nav nav-tabs mb-3" id="bpuTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="contrat-tab" data-bs-toggle="tab" data-bs-target="#bpu-pane-contrat" type="button" role="tab" aria-controls="bpu-pane-contrat" aria-selected="true">BPU Contrat</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="utilitaires-tab" data-bs-toggle="tab" data-bs-target="#bpu-pane-utilitaires" type="button" role="tab" aria-controls="bpu-pane-utilitaires" aria-selected="false">BPU Utilitaires</button>
            </li>
        </ul>
    @else
        <h3 class="text-primary mb-3">BPU Utilitaires (Modèles)</h3>
    @endif
    
    @if(auth()->user()->hasPermission('bpus.create'))
    <button class="btn btn-secondary mb-2" onclick="toggleForm('formCategorie')">Ajouter Catégorie</button>
    @endif
    <a href="{{ route('bpu.print') }}" class="btn btn-secondary mb-2" target="blank">Afficher le BPU complet</a>
    <a href="{{ route('import.index') }}" class="btn btn-secondary mb-2">Importer un fichier excel</a>

    @if(auth()->user()->hasPermission('bpus.create'))
    <!-- Formulaire d'ajout de catégorie -->
    <form id="formCategorie" action="{{ route('categoriesbpu.store') }}" method="POST" style="display: none;">
        @csrf
        <div class="row">
            <div class="col-md-10">
                <div class="mb-3">
                    <input type="text" name="nom" class="form-control" placeholder="Nouvelle catégorie" required>
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary">Ajouter Catégorie</button>
            </div>
        </div>
    </form>
    @endif

    @if($contratId)
        <div class="tab-content" id="bpuTabsContent">
            <!-- Section BPU Contrat -->
            <div class="tab-pane fade show active" id="bpu-pane-contrat" role="tabpanel" aria-labelledby="contrat-tab">
                <h4 class="text-success mb-3">BPU Spécifiques au Contrat (Modifiables)</h4>
                <div class="d-flex flex-wrap align-items-end gap-2 mb-3">
                    <div class="flex-grow-1" style="min-width: 220px;">
                        <label for="bpuSearchContrat" class="form-label small mb-1">Filtrer par désignation des lignes BPU</label>
                        <input type="search" id="bpuSearchContrat" class="form-control form-control-sm bpu-search-input" data-bpu-search-root="bpu-pane-contrat" placeholder="Saisir un extrait de désignation…" autocomplete="off">
                    </div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Export BPU contrat">
                        <a href="{{ route('bpu.export.excel', ['scope' => 'contrat']) }}" class="btn btn-outline-success">Exporter Excel</a>
                        <a href="{{ route('bpu.export.pdf', ['scope' => 'contrat']) }}" class="btn btn-outline-danger" target="_blank" rel="noopener noreferrer">Voir PDF</a>
                    </div>
                </div>
                @foreach ($categoriesContrat as $categorie)
                    @include('bpu.partials.categorie-table', ['categorie' => $categorie, 'type' => 'contrat'])
                @endforeach
            </div>
            
            <!-- Section BPU Utilitaires -->
            <div class="tab-pane fade" id="bpu-pane-utilitaires" role="tabpanel" aria-labelledby="utilitaires-tab">
                <h4 class="text-info mb-3">BPU Utilitaires (Lecture seule)</h4>
                <div class="d-flex flex-wrap align-items-end gap-2 mb-3">
                    <div class="flex-grow-1" style="min-width: 220px;">
                        <label for="bpuSearchUtilitaires" class="form-label small mb-1">Filtrer par désignation des lignes BPU</label>
                        <input type="search" id="bpuSearchUtilitaires" class="form-control form-control-sm bpu-search-input" data-bpu-search-root="bpu-pane-utilitaires" placeholder="Saisir un extrait de désignation…" autocomplete="off">
                    </div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Export BPU utilitaires">
                        <a href="{{ route('bpu.export.excel', ['scope' => 'utilitaires']) }}" class="btn btn-outline-success">Exporter Excel</a>
                        <a href="{{ route('bpu.export.pdf', ['scope' => 'utilitaires']) }}" class="btn btn-outline-danger" target="_blank" rel="noopener noreferrer">Voir PDF</a>
                    </div>
                </div>
                @foreach ($categories as $categorie)
                    @include('bpu.partials.categorie-table', ['categorie' => $categorie, 'type' => 'utilitaires'])
                @endforeach
            </div>
        </div>
    @else
        <div class="d-flex flex-wrap align-items-end gap-2 mb-3">
            <div class="flex-grow-1" style="min-width: 220px;">
                <label for="bpuSearchSolo" class="form-label small mb-1">Filtrer par désignation des lignes BPU</label>
                <input type="search" id="bpuSearchSolo" class="form-control form-control-sm bpu-search-input" data-bpu-search-root="bpuSoloRoot" placeholder="Saisir un extrait de désignation…" autocomplete="off">
            </div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Export BPU utilitaires">
                <a href="{{ route('bpu.export.excel', ['scope' => 'utilitaires']) }}" class="btn btn-outline-success">Exporter Excel</a>
                <a href="{{ route('bpu.export.pdf', ['scope' => 'utilitaires']) }}" class="btn btn-outline-danger" target="_blank" rel="noopener noreferrer">Voir PDF</a>
            </div>
        </div>
        <div id="bpuSoloRoot">
        @foreach ($categories as $categorie)
        <div class="bpu-categorie-wrap">
        <table width="100%" class="text-center mt-4 bpu-categorie-table" border="1" bordercolor="black">
            <tr bgcolor="#033d71" height="40px">
                <td colspan="16">
                    <div class="row">
                        <div class="col-md-8">
                            <h4 class="text-start text-uppercase">{{ $categorie->nom }}</h4>
                        </div>
                         @if(auth()->user()->hasPermission('bpus.edit'))
                        <div class="col">
                            <!-- Boutons Modifier et Supprimer -->
                            <button class="btn btn-primary btn-sm form-control" onclick="editCategorie('{{ $categorie->id }}', '{{ $categorie->nom }}')">Modifier</button>
                        </div>
                        @endif
                        @if(auth()->user()->hasPermission('bpus.destroy'))
                        <div class="col">
                            <form action="{{ route('categoriesbpu.destroy', $categorie->id) }}" method="POST" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm form-control">Supprimer</button>
                            </form>
                        </div>
                        @endif
                    </div>
                </td>
            </tr>

            <!-- Formulaire d'ajout de sous-catégorie -->
             @if(auth()->user()->hasPermission('bpus.create'))
            <tr>
                <td colspan="16">
                    <form action="{{ route('souscategoriesbpu.store') }}" method="POST">
                        @csrf
                        <div class="row">
                            <div class="col-md-10">
                                <input type="hidden" name="id_session" value="{{ $categorie->id }}">
                                <input type="text" name="nom" class="form-control" placeholder="Nouvelle sous-catégorie" required>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-success btn-sm mt-2">Ajouter Sous-Catégorie</button>
                            </div>
                        </div>
                    </form>
                </td>
            </tr>
            @endif

            @foreach ($categorie->sousCategories as $sousCategorie)
                <tr bgcolor="#1F384C" class="text-white" height="40px">
                    <td colspan="16">
                        <div class="row">
                            <div class="col-md-8">
                                <h5 class="text-start text-uppercase">{{ $sousCategorie->nom }}</h5>
                            </div>
                            @if(auth()->user()->hasPermission('bpus.edit'))
                            <div class="col-md-2">
                                <button class="btn btn-warning form-control btn-sm" onclick="editSousCategorie('{{ $sousCategorie->id }}', '{{ $sousCategorie->nom }}')">Modifier</button>
                            </div>
                            @endif
                            @if(auth()->user()->hasPermission('bpus.destroy'))
                            <div class="col-md-2">
                                <form action="{{ route('souscategoriesbpu.destroy', $sousCategorie->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn form-control btn-danger btn-sm">Supprimer</button>
                                </form>
                            </div>
                            @endif
                        </div>
                    </td>
                </tr>

                <!-- Formulaire d'ajout de rubrique -->
                 @if(auth()->user()->hasPermission('bpus.create'))
                <tr>
                    <td colspan="16">
                        <form action="{{ route('rubriques.store') }}" method="POST">
                            @csrf
                            <div class="row">
                                <div class="col-md-10">
                                    <input type="hidden" name="id_soussession" value="{{ $sousCategorie->id }}">
                                    <input type="text" name="nom" class="form-control" placeholder="Nouvelle rubrique" required>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-info btn-sm mt-2">Ajouter Rubrique</button>
                                </div>
                            </div>
                        </form>
                    </td>
                </tr>
                @endif

                @foreach ($sousCategorie->rubriques as $rubrique)
                    @php
                        $bpuGroupIdSolo = 'g-' . $categorie->id . '-' . $sousCategorie->id . '-' . $rubrique->id;
                    @endphp
                    <tr bgcolor="#3A6B8C" class="text-white" height="40px" data-bpu-group="{{ $bpuGroupIdSolo }}">
                        <td colspan="16">
                            <div class="row">
                                <div class="col-md-8">
                                    <h6 class="text-start text-uppercase">{{ $rubrique->nom }}</h6>
                                </div>
                                @if(auth()->user()->hasPermission('bpus.edit'))
                                <div class="col-md-2">
                                    <button class="btn btn-warning form-control btn-sm" onclick="editRubrique('{{ $rubrique->id }}', '{{ $rubrique->nom }}')">Modifier</button>
                                </div>
                                @endif
                                @if(auth()->user()->hasPermission('bpus.destroy'))
                                <div class="col-md-2">
                                    <form action="{{ route('rubriques.destroy', $rubrique->id) }}" method="POST" style="display:inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn form-control btn-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                                @endif
                            </div>
                        </td>
                    </tr>

                    <tr data-bpu-group="{{ $bpuGroupIdSolo }}">
                        <td>Désignation</td>
                        <td>Unité</td>
                        <td>Matériaux</td>
                        <td>Taux MO (%)</td>
                        <td>Main d'œuvre</td>
                        <td>Taux MAT (%)</td>
                        <td>Matériel</td>
                        <td>DS</td>
                        <td>Taux FC (%)</td>
                        <td>FC</td>
                        <td>Taux FG (%)</td>
                        <td>Frais généraux</td>
                        <td>Taux Bénéfice (%)</td>
                        <td>Bénéfice</td>
                        <td>Prix unitaire HT</td>
                        <td>Action</td>
                    </tr>
                    
                    @foreach ($rubrique->bpus as $bpu)
                        <tr data-bpu-group="{{ $bpuGroupIdSolo }}" data-bpu-designation-haystack="{{ e(mb_strtolower(trim((string) ($bpu->designation ?? '')), 'UTF-8')) }}">
                            <td>{{ $bpu->designation }}</td>
                            <td>{{ $bpu->unite }}</td>
                            <td>{{ number_format($bpu->materiaux, 2) }}</td>
                            <td>{{ number_format($bpu->taux_mo, 2) }}%</td>
                            <td>{{ number_format($bpu->main_oeuvre, 2) }}</td>
                            <td>{{ number_format($bpu->taux_mat, 2) }}%</td>
                            <td>{{ number_format($bpu->materiel, 2) }}</td>
                            <td>{{ number_format($bpu->debourse_sec, 2) }}</td>
                            <td>{{ number_format($bpu->taux_fc, 2) }}%</td>
                            <td>{{ number_format($bpu->frais_chantier, 2) }}</td>
                            <td>{{ number_format($bpu->taux_fg, 2) }}%</td>
                            <td>{{ number_format($bpu->frais_general, 2) }}</td>
                            <td>{{ number_format($bpu->taux_benefice, 2) }}%</td>
                            <td>{{ number_format($bpu->marge_nette, 2) }}</td>
                            <td>{{ number_format($bpu->pu_ht, 2) }}</td>
                            <td>
                                @if(auth()->user()->hasPermission('bpus.edit'))
                                <a href="{{ route('bpus.edit', $bpu->id) }}" class="btn btn-warning btn-sm">Modifier</a>
                                @endif
                                @if(auth()->user()->hasPermission('bpus.destroy'))
                                <form action="{{ route('bpus.destroy', $bpu->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="redirect_to" value="bpu.index">
                                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    @if(auth()->user()->hasPermission('bpus.store'))
                    <tr data-bpu-group="{{ $bpuGroupIdSolo }}">
                        <td colspan="16">
                            @if(session('success'))
                                <div class="alert alert-success">
                                    {{ session('success') }}
                                </div>
                            @endif

                            @if(session('error'))
                                <div class="alert alert-danger">
                                    {{ session('error') }}
                                </div>
                            @endif
                            
                            <form action="{{ route('bpus.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="id_rubrique" value="{{ $rubrique->id }}">
                                <input type="hidden" name="redirect_to" value="bpu.index">

                                <div class="row mb-3">
                                    <div class="col">
                                        <label for="designation" class="form-label">Désignation</label>
                                        <input type="text" name="designation" class="form-control" required>
                                    </div>
                                    <div class="col">
                                        <label for="qte" class="form-label">Quantité</label>
                                        <input type="number" step="any" name="qte" class="form-control" required>
                                    </div>
                                    <div class="col">
                                        <label for="materiaux" class="form-label">Matériaux</label>
                                        <input type="number" step="any" name="materiaux" class="form-control" required>
                                    </div>
                                    <div class="col">
                                        <label for="main_oeuvre" class="form-label">Main d'œuvre</label>
                                        <input type="number" step="any" name="main_oeuvre" class="form-control" required>
                                    </div>
                                    <div class="col">
                                        <label for="materiel" class="form-label">Matériel</label>
                                        <input type="number" step="any" name="materiel" class="form-control" required>
                                    </div>
                                    <div class="col">
                                        <label for="unite" class="form-label">Unité</label>
                                        <select name="unite" class="form-control" required>
                                            <option value="">Choisir</option>
                                            @foreach ($uniteMesures as $uniteMesure)
                                                <option value="{{ $uniteMesure->ref }}">{{ $uniteMesure->nom }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                @if(auth()->user()->hasPermission('bpus.create'))
                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary">Ajouter une ligne</button>
                                </div>
                                @endif
                            </form>
                        </td>
                        @endif
                    </tr>
                @endforeach
            @endforeach
        </table>
        <br>
        </div>
    @endforeach
        </div>
    @endif
</div>

<script>
    function toggleForm(id) {
        var form = document.getElementById(id);
        if (form.style.display === "none") {
            form.style.display = "block";
        } else {
            form.style.display = "none";
        }
    }

    function editCategorie(id, nom) {
        let newName = prompt("Modifier la catégorie :", nom);
        if (newName) {
            fetch(`{{ url('/categoriesbpu') }}/${id}`, {
                method: "PUT",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": "{{ csrf_token() }}" },
                body: JSON.stringify({ nom: newName })
            }).then(() => location.reload());
        }
    }

    function editSousCategorie(id, nom) {
        let newName = prompt("Modifier la sous-catégorie :", nom);
        if (newName) {
            fetch(`{{ url('/souscategoriesbpu') }}/${id}`, {
                method: "PUT",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": "{{ csrf_token() }}" },
                body: JSON.stringify({ nom: newName })
            }).then(() => location.reload());
        }
    }

    function editRubrique(id, nom) {
        let newName = prompt("Modifier la rubrique :", nom);
        if (newName) {
            fetch(`{{ url('/rubriques') }}/${id}`, {
                method: "PUT",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": "{{ csrf_token() }}" },
                body: JSON.stringify({ nom: newName })
            }).then(() => location.reload());
        }
    }

    // Fonctions pour la sélection et duplication des BPU
    function toggleAllBpu(rubriqueId) {
        const selectAllCheckbox = document.getElementById(`selectAll_${rubriqueId}`);
        const bpuCheckboxes = document.querySelectorAll(`input[data-rubrique="${rubriqueId}"].bpu-checkbox`);
        
        bpuCheckboxes.forEach(checkbox => {
            checkbox.checked = selectAllCheckbox.checked;
        });
        
        updateSelectedCount();
    }

    function updateSelectedCount() {
        const selectedCheckboxes = document.querySelectorAll('.bpu-checkbox:checked');
        const countElement = document.getElementById('selectedCount');
        if (countElement) {
            countElement.textContent = `${selectedCheckboxes.length} BPU sélectionné(s)`;
        }
    }

    function copySelectedBpuToContract() {
        const selectedCheckboxes = document.querySelectorAll('.bpu-checkbox:checked');
        const selectedIds = Array.from(selectedCheckboxes).map(cb => cb.value);
        
        if (selectedIds.length === 0) {
            alert('Veuillez sélectionner au moins un BPU à copier.');
            return;
        }
        
        // Récupérer l'ID du contrat depuis la session Laravel
        const contratId = '{{ session("contrat_id") }}';
        
        if (!contratId || contratId === '') {
            alert('Erreur: ID du contrat non trouvé. Veuillez sélectionner un contrat.');
            return;
        }
        
        if (confirm(`Êtes-vous sûr de vouloir copier ${selectedIds.length} BPU vers le contrat ?`)) {
            fetch('{{ route("bpus.copyToContract") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    bpu_ids: selectedIds,
                    contrat_id: contratId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(`${data.copied_count} BPU ont été copiés avec succès vers le contrat.`);
                    location.reload();
                } else {
                    alert('Erreur lors de la copie: ' + (data.message || 'Erreur inconnue'));
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors de la copie des BPU.');
            });
        }
    }

    // Écouter les changements sur les cases à cocher individuelles
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('bpu-checkbox')) {
            updateSelectedCount();
        }
    });

    (function () {
        function bpuNormalize(s) {
            try {
                return (s || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
            } catch (err) {
                return (s || '').toString().toLowerCase().trim();
            }
        }

        function setTrVisible(tr, visible) {
            if (visible) {
                tr.style.removeProperty('display');
            } else {
                tr.style.display = 'none';
            }
        }

        window.bpuApplySearch = function (rootEl, rawQuery) {
            if (!rootEl) return;
            var q = bpuNormalize(rawQuery);
            rootEl.querySelectorAll('.bpu-categorie-wrap').forEach(function (wrap) {
                var table = wrap.querySelector('table.bpu-categorie-table') || wrap.querySelector('table');
                if (!table) return;

                if (!q) {
                    wrap.style.removeProperty('display');
                    table.querySelectorAll('tr').forEach(function (tr) { setTrVisible(tr, true); });
                    return;
                }

                var seenGids = {};
                var gids = [];
                table.querySelectorAll('tr[data-bpu-group]').forEach(function (tr) {
                    var gid = tr.getAttribute('data-bpu-group');
                    if (gid && !seenGids[gid]) {
                        seenGids[gid] = true;
                        gids.push(gid);
                    }
                });

                var tableHasMatch = false;
                gids.forEach(function (gid) {
                    var rows = table.querySelectorAll('tr[data-bpu-group="' + gid + '"]');
                    var lineRows = Array.prototype.filter.call(rows, function (tr) {
                        return tr.hasAttribute('data-bpu-designation-haystack');
                    });
                    var anyMatch = lineRows.some(function (tr) {
                        var dh = bpuNormalize(tr.getAttribute('data-bpu-designation-haystack') || '');
                        return dh.indexOf(q) !== -1;
                    });
                    if (anyMatch) tableHasMatch = true;

                    Array.prototype.forEach.call(rows, function (tr) {
                        if (tr.hasAttribute('data-bpu-designation-haystack')) {
                            var dh = bpuNormalize(tr.getAttribute('data-bpu-designation-haystack') || '');
                            setTrVisible(tr, dh.indexOf(q) !== -1);
                        } else {
                            setTrVisible(tr, anyMatch);
                        }
                    });
                });

                table.querySelectorAll('tr:not([data-bpu-group])').forEach(function (tr) {
                    setTrVisible(tr, tableHasMatch);
                });

                if (!tableHasMatch) {
                    wrap.style.display = 'none';
                } else {
                    wrap.style.removeProperty('display');
                }
            });
        };

        function bindBpuSearchInputs() {
            document.querySelectorAll('.bpu-search-input').forEach(function (inp) {
                if (inp.getAttribute('data-bpu-search-bound') === '1') return;
                inp.setAttribute('data-bpu-search-bound', '1');

                function runSearch() {
                    var rootId = inp.getAttribute('data-bpu-search-root');
                    var root = rootId ? document.getElementById(rootId) : null;
                    if (!root) {
                        var sel = inp.getAttribute('data-bpu-search-scope');
                        root = sel ? document.querySelector(sel) : null;
                    }
                    if (root) window.bpuApplySearch(root, inp.value);
                }

                inp.addEventListener('input', runSearch);
                inp.addEventListener('search', runSearch);
                inp.addEventListener('keyup', runSearch);
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindBpuSearchInputs);
        } else {
            bindBpuSearchInputs();
        }
    })();
</script>

<script src="{{ asset('js/bpu-calculator.js') }}?v={{ @filemtime(public_path('js/bpu-calculator.js')) }}"></script>
@if(isset($bpuEditable) && ! $bpuEditable)
<script>
document.addEventListener('DOMContentLoaded', function () {
    var pane = document.getElementById('bpu-pane-contrat') || document.querySelector('.container-fluid');
    if (!pane) return;
    pane.querySelectorAll('form').forEach(function (form) {
        if (form.action && form.action.indexOf('/bpu/workflow/') !== -1) return;
        form.querySelectorAll('input, select, textarea, button').forEach(function (el) { el.disabled = true; });
    });
});
</script>
@endif
@endsection