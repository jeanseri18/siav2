@extends('layouts.app')



@section('content')

@include('sublayouts.contrat')



<div class="container-fluid">

    <div class="row">

        <div class="col-12">

            <div class="card">

                <div class="card-header">

                    <h3 class="card-title">Détails du Déboursé Chantier - {{ $parent->ref }}</h3>

                    <div class="card-tools d-flex flex-wrap gap-2">
                        @if($parent->statut === \App\Models\DebourseChantierParent::STATUT_VALIDE)
                        <form action="{{ route('contrats.debourse-chantier.deverrouiller', [$contrat, $parent]) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Déverrouiller ce déboursé chantier validé pour le modifier et le ressoumettre ?');">
                            @csrf
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-unlock"></i> Déverrouiller
                            </button>
                        </form>
                        @endif
                        @if($parent->statut === \App\Models\DebourseChantierParent::STATUT_BROUILLON)
                        <form action="{{ route('contrats.debourse-chantier.soumettre', [$contrat, $parent]) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Soumettre ce déboursé chantier pour approbation ?');">
                            @csrf
                            <button type="submit" class="btn btn-info text-white">
                                <i class="fas fa-paper-plane"></i> Soumettre
                            </button>
                        </form>
                        @endif
                        <a href="{{ route('contrats.debourse-chantier.index', $contrat) }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Retour à la liste
                        </a>
                    </div>

                </div>

                <div class="card-body">

                    <div class="row mb-4">

                        <div class="col-md-3">

                            <strong>Référence:</strong>

                            <p>{{ $parent->ref }}</p>

                        </div>

                        <div class="col-md-3">

                            <strong>DQE:</strong>

                            <p>

                                @if($parent->dqe)

                                    {{ $parent->dqe->reference }}

                                @else

                                    <span class="text-muted">Non défini</span>

                                @endif

                            </p>

                        </div>

                        <div class="col-md-3">

                            <strong>Statut:</strong>

                            <p>

                                @if($parent->statut === \App\Models\DebourseChantierParent::STATUT_BROUILLON)
                                    <span class="badge badge-warning">Brouillon</span>
                                @elseif($parent->statut === \App\Models\DebourseChantierParent::STATUT_SOUMIS)
                                    <span class="badge badge-info">Soumis</span>
                                @elseif($parent->statut === \App\Models\DebourseChantierParent::STATUT_VALIDE)
                                    <span class="badge badge-success">Validé</span>
                                @elseif($parent->statut === \App\Models\DebourseChantierParent::STATUT_REFUSE)
                                    <span class="badge badge-danger">Refusé</span>
                                @else
                                    <span class="badge badge-secondary">{{ $parent->statut }}</span>
                                @endif

                            </p>

                        </div>

                        <div class="col-md-3">

                            <strong>Date de création:</strong>

                            <p>{{ $parent->created_at ? $parent->created_at->format('d/m/Y H:i') : 'Non définie' }}</p>

                        </div>

                    </div>



                    <div class="row mb-4">

                        <div class="col-md-6">

                            <strong>Montant Total:</strong>

                            <h4>{{ number_format($parent->montant_total, 2, ',', ' ') }} F CFA</h4>

                        </div>

                        <div class="col-md-6">

                            <strong>Dernière mise à jour:</strong>

                            <p>{{ $parent->updated_at ? $parent->updated_at->format('d/m/Y H:i') : 'Non définie' }}</p>

                        </div>

                    </div>



                   

                    @if($parent->dqe && $parent->dqe->lignes && $parent->dqe->lignes->count() > 0)

                    <div class="row mb-4">

                        <div class="col-12">

                            <div class="card">

                                <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <h5 class="card-title mb-0">Structure du DQE - Lignes de déboursé</h5>
                                    @if($parent->statut === \App\Models\DebourseChantierParent::STATUT_BROUILLON)
                                    <button type="button" class="btn btn-primary btn-sm" id="save-all-drafts-btn">
                                        <i class="fas fa-save"></i> Enregistrer tout
                                    </button>
                                    @endif
                                </div>

                                <div class="card-body">

                                    <div class="table-responsive">

                                        <table class="table  table-bordered">

                                            <thead class="thead-light">

                                                <tr>

             

                                                    <th>Désignation</th>

                                                    <th>Unité</th>

                                                    <th>Qté</th>

                                                    <th>PU HT</th>

                                                    <th>Montant HT</th>

                                                    <th>Actions</th>

                                                </tr>

                                            </thead>

                                            <tbody>

                                                @php

                                                    // Récupérer toutes les lignes de déboursé existantes

                                                    $lignesDebourse = $parent->lignes ?? collect();

                                                   

                                                    // Grouper les lignes du DQE par catégorie

                                                    $groupedLignes = $parent->dqe->lignes->groupBy(function($ligne) {

                                                        return $ligne->rubrique->sousCategorie->categorie->id ?? 0;

                                                    });

                                                   
                                                @endphp
                                               
                                                @foreach($groupedLignes as $categorieId => $lignesByCategorie)

                                                    @php

                                                        $firstLigne = $lignesByCategorie->first();

                                                        $categorie = $firstLigne->rubrique->sousCategorie->categorie ?? null;

                                                    @endphp

                                                    @if($categorie)

                                                        {{-- Ligne de catégorie avec colspan 9 --}}

                                                        <tr style="background-color: #037DF8FF;">

                                                            <td colspan="6"><strong>{{ $categorie->nom }}</strong></td>

                                                        </tr>

                                                        

                                                        @php

                                                            $groupedBySousCategorie = $lignesByCategorie->groupBy(function($ligne) {

                                                                return $ligne->rubrique->sousCategorie->id ?? 0;

                                                            });

                                                        @endphp

                                                        @foreach($groupedBySousCategorie as $sousCategorieId => $lignesBySousCategorie)

                                                            @php

                                                                $firstLigneSousCategorie = $lignesBySousCategorie->first();

                                                                $sousCategorie = $firstLigneSousCategorie->rubrique->sousCategorie ?? null;

                                                            @endphp

                                                            @if($sousCategorie)

                                                                {{-- Ligne de sous-catégorie avec colspan 9 --}}

                                                                <tr style="background-color: #05488AFF;">

                                                                    <td colspan="6"><strong>{{ $sousCategorie->nom }}</strong></td>

                                                                </tr>

                                                                

                                                                @php

                                                                    // Grouper les lignes DQE par rubrique pour éviter les doublons

                                                                    $groupedByRubrique = $lignesBySousCategorie->groupBy(function($ligneDqe) {

                                                                        return $ligneDqe->rubrique->id ?? $ligneDqe->id;

                                                                    });

                                                                @endphp

                                                                @foreach($groupedByRubrique as $rubriqueId => $lignesByRubrique)

                                                                    @php

                                                                        $rubrique = $lignesByRubrique->first()->rubrique ?? null;

                                                                    @endphp

                                                                    @if($rubrique)

                                                                        {{-- Ligne de rubrique avec colspan 9 --}}

                                                                        <tr style="background-color: #012D42FF;">

                                                                            <td colspan="6"><strong>{{ $rubrique->nom }}</strong></td>

                                                                        </tr>

                                                                        

                                                                        @php

                                                                            // Trouver les lignes de déboursé pour cette rubrique

                                                                            $lignesDebourseRubrique = $lignesDebourse->where('rubrique_id', $rubriqueId);

                                                                            $lignesCount = $lignesDebourseRubrique->count();

                                                                        @endphp

                                                                        @if($lignesCount > 0)

                                                                            {{-- Afficher les lignes de déboursé existantes --}}

                                                                            @foreach($lignesDebourseRubrique as $ligneDebourse)
                                                                                <tr class="existing-ligne-row" data-ligne-id="{{ $ligneDebourse->id }}">
                                                                                    @if($parent->statut === \App\Models\DebourseChantierParent::STATUT_BROUILLON)
                                                                                    <td><input type="text" class="form-control form-control-sm edit-designation" value="{{ $ligneDebourse->designation }}"></td>
                                                                                    <td><input type="text" class="form-control form-control-sm edit-unite" value="{{ $ligneDebourse->unite }}"></td>
                                                                                    <td><input type="number" step="0.0001" min="0" class="form-control form-control-sm edit-qte" value="{{ $ligneDebourse->quantite }}"></td>
                                                                                    <td><input type="number" step="0.01" min="0" class="form-control form-control-sm edit-pu" value="{{ $ligneDebourse->pu_ht }}"></td>
                                                                                    <td><input type="number" step="0.01" class="form-control form-control-sm edit-montant" value="{{ $ligneDebourse->montant_ht }}" readonly></td>
                                                                                    <td class="text-nowrap">
                                                                                        <button type="button" class="btn btn-sm btn-primary save-ligne-btn" data-ligne-id="{{ $ligneDebourse->id }}" title="Enregistrer">
                                                                                            <i class="fas fa-save"></i>
                                                                                        </button>
                                                                                        <button type="button" class="btn btn-sm btn-danger delete-ligne-btn" data-ligne-id="{{ $ligneDebourse->id }}" title="Supprimer">
                                                                                            <i class="fas fa-trash"></i>
                                                                                        </button>
                                                                                    </td>
                                                                                    @else
                                                                                    <td>{{ $ligneDebourse->designation }}</td>
                                                                                    <td>{{ $ligneDebourse->unite }}</td>
                                                                                    <td>{{ number_format($ligneDebourse->quantite, 2, ',', ' ') }}</td>
                                                                                    <td>{{ number_format($ligneDebourse->pu_ht, 2, ',', ' ') }}</td>
                                                                                    <td>{{ number_format($ligneDebourse->montant_ht, 2, ',', ' ') }}</td>
                                                                                    <td></td>
                                                                                    @endif
                                                                                </tr>
                                                                            @endforeach

                                                                        @else

                                                                            {{-- Aucune ligne de déboursé n'existe --}}

                                                                            <tr>

                                                                                <td colspan="6" class="text-center text-muted">Aucune ligne de déboursé</td>

                                                                            

                                                                            </tr>

                                                                        @endif

                                                                        

                                                                        @if($parent->statut === \App\Models\DebourseChantierParent::STATUT_BROUILLON)
                                                                        <tr class="rubrique-draft-zone" data-rubrique-id="{{ $rubriqueId }}">
                                                                            <td colspan="6" class="p-2" style="background:#f8f9fa;">
                                                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                                                    <strong class="small">Ajouter des lignes matériaux</strong>
                                                                                    <div class="btn-group btn-group-sm">
                                                                                        <button type="button" class="btn btn-outline-primary add-draft-ligne-btn" data-rubrique-id="{{ $rubriqueId }}">
                                                                                            <i class="fas fa-plus"></i> Ligne
                                                                                        </button>
                                                                                        <button type="button" class="btn btn-success save-batch-btn" data-rubrique-id="{{ $rubriqueId }}">
                                                                                            <i class="fas fa-save"></i> Enregistrer le lot
                                                                                        </button>
                                                                                    </div>
                                                                                </div>
                                                                                <div class="table-responsive">
                                                                                    <table class="table table-sm mb-0 draft-lignes-table" id="draft-table-{{ $rubriqueId }}">
                                                                                        <thead>
                                                                                            <tr>
                                                                                                <th>Ref. Article</th>
                                                                                                <th style="min-width:260px;">Désignation Article</th>
                                                                                                <th>Unité</th>
                                                                                                <th>Qté</th>
                                                                                                <th>PU HT</th>
                                                                                                <th>Montant HT</th>
                                                                                                <th></th>
                                                                                            </tr>
                                                                                        </thead>
                                                                                        <tbody></tbody>
                                                                                    </table>
                                                                                </div>
                                                                            </td>
                                                                        </tr>
                                                                        @endif

                                                                    @endif

                                                                @endforeach

                                                            @endif

                                                        @endforeach

                                                    @endif

                                                @endforeach

                                                   
          
                                            </tbody>

                                        </table>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>

                    @endif



                </div>

            </div>

        </div>

    </div>

</div>

@endsection

@push('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const contratId = {{ (int) $contrat->id }};
    const parentId = {{ (int) $parent->id }};
    const searchUrl = {!! json_encode(route('articles.search'), JSON_UNESCAPED_SLASHES) !!};
    const batchUrl = {!! json_encode(route('contrats.debourse-chantier.lignes.batch', [$contrat->id, $parent->id]), JSON_UNESCAPED_SLASHES) !!};
    const destroyTpl = {!! json_encode(route('contrats.debourse-chantier.lignes.destroy', [$contrat->id, $parent->id, 0]), JSON_UNESCAPED_SLASHES) !!};
    const updateTpl = {!! json_encode(route('contrats.debourse-chantier.lignes.update', [$contrat->id, $parent->id, 0]), JSON_UNESCAPED_SLASHES) !!};

    function money(v) {
        return (parseFloat(v) || 0).toFixed(2);
    }

    function recalcRow(tr) {
        const q = parseFloat(tr.querySelector('.draft-qte').value) || 0;
        const p = parseFloat(tr.querySelector('.draft-pu').value) || 0;
        tr.querySelector('.draft-montant').value = money(q * p);
    }

    function createDraftRow(rubriqueId) {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" class="form-control form-control-sm draft-ref" readonly placeholder="Réf."></td>
            <td>
                <select class="form-control form-control-sm draft-article" style="width:100%"></select>
                <input type="hidden" class="draft-designation">
            </td>
            <td><input type="text" class="form-control form-control-sm draft-unite" readonly></td>
            <td><input type="number" step="0.0001" min="0" class="form-control form-control-sm draft-qte" value="1"></td>
            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm draft-pu"></td>
            <td><input type="number" step="0.01" class="form-control form-control-sm draft-montant" readonly></td>
            <td><button type="button" class="btn btn-sm btn-outline-danger remove-draft-btn">&times;</button></td>
        `;

        const $select = $(tr.querySelector('.draft-article'));
        $select.select2({
            width: '100%',
            placeholder: 'Rechercher une désignation…',
            allowClear: true,
            ajax: {
                url: searchUrl,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return { q: params.term || '', limit: 20 };
                },
                processResults: function (data) {
                    return {
                        results: (data.results || []).map(function (item) {
                            return {
                                id: item.id,
                                text: item.designation || item.nom || item.text,
                                article_id: item.id,
                                reference: item.reference || '',
                                designation: item.designation || item.nom || '',
                                unite: item.unite,
                                prix: item.prix
                            };
                        })
                    };
                }
            },
            templateSelection: function (item) {
                if (!item || !item.id) return item.text || 'Rechercher une désignation…';
                return item.designation || item.text || '';
            }
        });

        $select.on('select2:select', function (e) {
            const d = e.params.data;
            tr.dataset.articleId = d.article_id || d.id || '';
            tr.querySelector('.draft-ref').value = d.reference || '';
            tr.querySelector('.draft-designation').value = d.designation || d.text || '';
            tr.querySelector('.draft-unite').value = d.unite || '';
            tr.querySelector('.draft-pu').value = d.prix || 0;
            recalcRow(tr);
        });

        $select.on('select2:clear', function () {
            tr.dataset.articleId = '';
            tr.querySelector('.draft-ref').value = '';
            tr.querySelector('.draft-designation').value = '';
            tr.querySelector('.draft-unite').value = '';
            tr.querySelector('.draft-pu').value = '';
            tr.querySelector('.draft-montant').value = '';
        });

        tr.querySelector('.draft-qte').addEventListener('input', () => recalcRow(tr));
        tr.querySelector('.draft-pu').addEventListener('input', () => recalcRow(tr));
        tr.querySelector('.remove-draft-btn').addEventListener('click', () => {
            $select.select2('destroy');
            tr.remove();
        });

        return tr;
    }

    function collectDraftLignes(rubriqueId) {
        const selector = rubriqueId
            ? '#draft-table-' + rubriqueId + ' tbody tr'
            : '.draft-lignes-table tbody tr';
        const lignes = [];

        document.querySelectorAll(selector).forEach(tr => {
            const table = tr.closest('.draft-lignes-table');
            const rid = rubriqueId || (table && table.id ? table.id.replace('draft-table-', '') : null);
            if (!rid) return;

            const designation = tr.querySelector('.draft-designation').value;
            const unite = tr.querySelector('.draft-unite').value;
            const quantite = tr.querySelector('.draft-qte').value;
            const pu = tr.querySelector('.draft-pu').value;
            if (!designation || !unite || !quantite || !pu) return;

            lignes.push({
                rubrique_id: rid,
                article_id: tr.dataset.articleId || null,
                reference: tr.querySelector('.draft-ref') ? tr.querySelector('.draft-ref').value : null,
                designation: designation,
                unite: unite,
                quantite: quantite,
                pu_ht: pu,
                montant_ht: tr.querySelector('.draft-montant').value
            });
        });

        return lignes;
    }

    function saveDraftLignes(lignes, button) {
        if (!lignes.length) {
            toastr.error('Ajoutez au moins une ligne complète.');
            return;
        }

        const original = button ? button.innerHTML : null;
        if (button) {
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
        }

        document.querySelectorAll('.save-batch-btn, #save-all-drafts-btn').forEach(b => { b.disabled = true; });

        fetch(batchUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({ lignes: lignes })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                toastr.success(data.message);
                setTimeout(() => window.location.reload(), 700);
            } else {
                toastr.error(data.message || 'Erreur');
                document.querySelectorAll('.save-batch-btn, #save-all-drafts-btn').forEach(b => { b.disabled = false; });
                if (button && original) button.innerHTML = original;
            }
        })
        .catch(() => {
            toastr.error('Erreur lors de l\'enregistrement.');
            document.querySelectorAll('.save-batch-btn, #save-all-drafts-btn').forEach(b => { b.disabled = false; });
            if (button && original) button.innerHTML = original;
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.add-draft-ligne-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const rubriqueId = this.dataset.rubriqueId;
                const tbody = document.querySelector('#draft-table-' + rubriqueId + ' tbody');
                tbody.appendChild(createDraftRow(rubriqueId));
            });
        });

        document.querySelectorAll('.save-batch-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                saveDraftLignes(collectDraftLignes(this.dataset.rubriqueId), this);
            });
        });

        const saveAllBtn = document.getElementById('save-all-drafts-btn');
        if (saveAllBtn) {
            saveAllBtn.addEventListener('click', function () {
                saveDraftLignes(collectDraftLignes(null), this);
            });
        }

        document.querySelectorAll('.existing-ligne-row').forEach(tr => {
            const recalc = () => {
                const q = parseFloat(tr.querySelector('.edit-qte')?.value) || 0;
                const p = parseFloat(tr.querySelector('.edit-pu')?.value) || 0;
                const montant = tr.querySelector('.edit-montant');
                if (montant) montant.value = money(q * p);
            };
            tr.querySelector('.edit-qte')?.addEventListener('input', recalc);
            tr.querySelector('.edit-pu')?.addEventListener('input', recalc);
        });

        document.querySelectorAll('.save-ligne-btn').forEach(button => {
            button.addEventListener('click', function () {
                const ligneId = this.dataset.ligneId;
                const tr = this.closest('tr');
                const payload = {
                    designation: tr.querySelector('.edit-designation').value,
                    unite: tr.querySelector('.edit-unite').value,
                    quantite: tr.querySelector('.edit-qte').value,
                    pu_ht: tr.querySelector('.edit-pu').value
                };
                if (!payload.designation || !payload.unite || !payload.quantite || !payload.pu_ht) {
                    toastr.error('Veuillez remplir tous les champs.');
                    return;
                }

                this.disabled = true;
                const url = updateTpl.replace(/\/0$/, '/' + ligneId);
                fetch(url, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: JSON.stringify(payload)
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        toastr.success(data.message);
                        setTimeout(() => window.location.reload(), 700);
                    } else {
                        toastr.error(data.message || 'Erreur');
                        this.disabled = false;
                    }
                })
                .catch(() => {
                    toastr.error('Erreur lors de la mise à jour.');
                    this.disabled = false;
                });
            });
        });

        document.querySelectorAll('.delete-ligne-btn').forEach(button => {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                const ligneId = this.getAttribute('data-ligne-id');
                if (!confirm('Supprimer cette ligne ?')) return;

                this.disabled = true;
                const url = destroyTpl.replace(/\/0$/, '/' + ligneId);

                fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        toastr.success(data.message);
                        setTimeout(() => window.location.reload(), 700);
                    } else {
                        toastr.error(data.message || 'Erreur');
                        this.disabled = false;
                    }
                })
                .catch(() => {
                    toastr.error('Erreur lors de la suppression.');
                    this.disabled = false;
                });
            });
        });
    });
})();
</script>
@endpush