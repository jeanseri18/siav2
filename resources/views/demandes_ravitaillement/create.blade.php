@extends('layouts.app')

@section('content')
@include('sublayouts.contrat')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Nouvelle Demande de Ravitaillement</h3>
                    <div class="card-tools">
                        <a href="{{ route('demandes-ravitaillement.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                    </div>
                </div>

                <form action="{{ route('demandes-ravitaillement.store') }}" method="POST" id="demandeForm">
                    @csrf
                    <div class="card-body">
                        @if($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="alert alert-info mb-3">
                            Sélectionnez les articles du Déboursé Chantier
                            @if(isset($dcParent))
                                <strong>{{ $dcParent->ref }}</strong>
                            @endif
                            , cochez les lignes souhaitées et saisissez uniquement la <strong>Qté souhaitée</strong>.
                            Aucun prix ni quantité prévue du DC n’est affiché.
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="reference" class="form-label">Référence <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('reference') is-invalid @enderror"
                                           id="reference" name="reference"
                                           value="{{ old('reference', 'DR-' . date('Ymd') . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT)) }}" required>
                                    @error('reference')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="priorite" class="form-label">Priorité <span class="text-danger">*</span></label>
                                    <select class="form-select @error('priorite') is-invalid @enderror" id="priorite" name="priorite" required>
                                        <option value="basse" {{ old('priorite') == 'basse' ? 'selected' : '' }}>Basse</option>
                                        <option value="normale" {{ old('priorite', 'normale') == 'normale' ? 'selected' : '' }}>Normale</option>
                                        <option value="haute" {{ old('priorite') == 'haute' ? 'selected' : '' }}>Haute</option>
                                        <option value="urgente" {{ old('priorite') == 'urgente' ? 'selected' : '' }}>Urgente</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group mb-3">
                                    <label for="objet" class="form-label">Objet <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('objet') is-invalid @enderror"
                                           id="objet" name="objet" value="{{ old('objet', 'Demande de ravitaillement chantier') }}" required>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" name="contrat_id" value="{{ $contratSessionId }}">

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label>Demandeur</label>
                                    <input type="text" class="form-control" value="{{ Auth::user()->name }}" readonly>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label for="date_demande" class="form-label">Date de demande <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="date_demande" name="date_demande"
                                           value="{{ old('date_demande', date('Y-m-d')) }}" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label for="date_livraison_souhaitee" class="form-label">Date de livraison souhaitée</label>
                                    <input type="date" class="form-control" id="date_livraison_souhaitee"
                                           name="date_livraison_souhaitee" value="{{ old('date_livraison_souhaitee') }}">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group mb-3">
                                    <label for="commentaires" class="form-label">Commentaires</label>
                                    <textarea class="form-control" id="commentaires" name="commentaires" rows="2">{{ old('commentaires') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Articles du Déboursé Chantier</h5>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="selectAll">Tout cocher</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="selectNone">Tout décocher</button>
                            </div>
                        </div>

                        @php
                            $oldLignes = old('lignes', []);
                            $grouped = collect($lignesDc)->groupBy(function ($l) {
                                return optional(optional(optional($l['rubrique'])->sousCategorie)->categorie)->id ?? 0;
                            });
                        @endphp

                        @if($lignesDc->isEmpty())
                            <div class="alert alert-warning">
                                Aucune ligne de déboursé chantier liée à un article et encore disponible pour une demande.
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm align-middle" id="dcLignesTable">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width:40px;" class="text-center">
                                                <input type="checkbox" id="checkAllHeader" title="Tout sélectionner">
                                            </th>
                                            <th style="width:120px;">Réf. Article</th>
                                            <th>Désignation</th>
                                            <th style="width:100px;">Unité</th>
                                            <th style="width:140px;">Qté souhaitée</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($grouped as $categorieId => $lignesCat)
                                            @php
                                                $cat = optional(optional(optional($lignesCat->first()['rubrique'])->sousCategorie)->categorie);
                                            @endphp
                                            @if($cat)
                                                <tr class="table-secondary">
                                                    <td colspan="5"><strong>{{ $cat->nom }}</strong></td>
                                                </tr>
                                            @endif

                                            @php
                                                $bySous = $lignesCat->groupBy(fn ($l) => optional(optional($l['rubrique'])->sousCategorie)->id ?? 0);
                                            @endphp
                                            @foreach($bySous as $sousId => $lignesSous)
                                                @php
                                                    $sous = optional(optional($lignesSous->first()['rubrique'])->sousCategorie);
                                                @endphp
                                                @if($sous)
                                                    <tr class="table-light">
                                                        <td colspan="5"><strong>{{ $sous->nom }}</strong></td>
                                                    </tr>
                                                @endif

                                                @php
                                                    $byRub = $lignesSous->groupBy(fn ($l) => optional($l['rubrique'])->id ?? 0);
                                                @endphp
                                                @foreach($byRub as $rubId => $lignesRub)
                                                    @php $rub = optional($lignesRub->first()['rubrique']); @endphp
                                                    @if($rub)
                                                        <tr>
                                                            <td colspan="5" class="pl-4"><em>{{ $rub->nom }}</em></td>
                                                        </tr>
                                                    @endif

                                                    @foreach($lignesRub as $idx => $ligne)
                                                        @php
                                                            // Index stable basé sur dc_ligne_id
                                                            $i = $ligne['dc_ligne_id'];
                                                            $old = $oldLignes[$i] ?? [];
                                                            $checked = !empty($old['selected']);
                                                            $qteOld = $old['quantite_demandee'] ?? '';
                                                        @endphp
                                                        <tr class="dc-ligne-row">
                                                            <td class="text-center">
                                                                <input type="checkbox"
                                                                       class="ligne-check"
                                                                       name="lignes[{{ $i }}][selected]"
                                                                       value="1"
                                                                       {{ $checked ? 'checked' : '' }}>
                                                                <input type="hidden" name="lignes[{{ $i }}][article_id]" value="{{ $ligne['article_id'] }}">
                                                                <input type="hidden" name="lignes[{{ $i }}][debourse_chantier_id]" value="{{ $ligne['dc_ligne_id'] }}">
                                                                <input type="hidden" name="lignes[{{ $i }}][unite_mesure_id]" value="{{ $ligne['unite_mesure_id'] }}">
                                                            </td>
                                                            <td>{{ $ligne['reference'] ?: '—' }}</td>
                                                            <td>{{ $ligne['designation'] }}</td>
                                                            <td>{{ $ligne['unite'] ?: '—' }}</td>
                                                            <td>
                                                                <input type="number"
                                                                       class="form-control form-control-sm qte-souhaitee"
                                                                       name="lignes[{{ $i }}][quantite_demandee]"
                                                                       value="{{ $qteOld }}"
                                                                       step="0.001"
                                                                       min="0"
                                                                       placeholder=""
                                                                       autocomplete="off">
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                @endforeach
                                            @endforeach
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary" {{ $lignesDc->isEmpty() ? 'disabled' : '' }}>
                            <i class="fas fa-paper-plane"></i> Soumettre la demande
                        </button>
                        <a href="{{ route('demandes-ravitaillement.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    function syncDateLivraisonMin() {
        var debut = $('#date_demande').val();
        var $livraison = $('#date_livraison_souhaitee');
        if (debut) {
            $livraison.attr('min', debut);
            if ($livraison.val() && $livraison.val() < debut) {
                $livraison.val(debut);
            }
        } else {
            $livraison.removeAttr('min');
        }
    }
    $('#date_demande').on('change', syncDateLivraisonMin);
    syncDateLivraisonMin();

    function setAll(checked) {
        $('.ligne-check').prop('checked', checked);
    }

    $('#checkAllHeader, #selectAll').on('click change', function () {
        var checked = $(this).is('#selectAll') ? true : $(this).is(':checked');
        if ($(this).is('#selectAll')) {
            $('#checkAllHeader').prop('checked', true);
        }
        setAll(checked);
    });

    $('#selectNone').on('click', function () {
        $('#checkAllHeader').prop('checked', false);
        setAll(false);
    });

    $('#demandeForm').on('submit', function (e) {
        var ok = false;
        $('.dc-ligne-row').each(function () {
            var checked = $(this).find('.ligne-check').is(':checked');
            var qte = parseFloat($(this).find('.qte-souhaitee').val() || '0');
            if (checked && qte > 0) {
                ok = true;
                return false;
            }
        });
        if (!ok) {
            e.preventDefault();
            alert('Cochez au moins une ligne et saisissez une quantité souhaitée.');
            return false;
        }
    });
});
</script>
@endpush
