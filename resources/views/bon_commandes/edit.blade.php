{{-- Page Edit - Modifier le Bon de Commande --}}
@extends('layouts.app')

@section('title', 'Modifier le Bon de Commande')
@section('page-title', 'Modifier le Bon de Commande')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('bon-commandes.index') }}">Bons de Commande</a></li>
<li class="breadcrumb-item"><a href="{{ route('bon-commandes.show', $bonCommande) }}">{{ $bonCommande->reference }}</a></li>
<li class="breadcrumb-item active">Modifier</li>
@endsection

@section('content')

<div class="container app-fade-in">
    <x-stock-flux-nav module="bon_commande" context="edit" />
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="app-card app-hover-shadow">
                <div class="app-card-header">
                    <h2 class="app-card-title">
                        <i class="fas fa-edit me-2"></i>Modifier le Bon de Commande {{ $bonCommande->reference }}
                    </h2>
                    <div class="app-card-actions">
                        <a href="{{ route('bon-commandes.show', $bonCommande) }}" class="app-btn app-btn-secondary app-btn-sm">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                    </div>
                </div>

                <div class="app-card-body">
                    <form action="{{ route('bon-commandes.update', $bonCommande) }}" method="POST" class="app-form">
                        @csrf
                        @method('PUT')

                        <!-- Informations générales -->
                        <div class="app-card mb-4">
                            <div class="app-card-header">
                                <h3 class="app-card-title">
                                    <i class="fas fa-info-circle me-2"></i>Informations Générales
                                </h3>
                            </div>
                            <div class="app-card-body">
                                <div class="app-form row">
                                    <div class="app-form col-6">
                                        <div class="app-form-group">
                                            <label for="date_commande" class="app-form-label">
                                                <i class="fas fa-calendar-alt me-2"></i>Date de commande
                                                <span class="text-danger">*</span>
                                            </label>
                                            <input type="date" class="app-form-control @error('date_commande') is-invalid @enderror" 
                                                id="date_commande" name="date_commande" 
                                                value="{{ old('date_commande', $bonCommande->date_commande->format('Y-m-d')) }}" required>
                                            @error('date_commande')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <div class="app-form-text">Date à laquelle la commande est passée</div>
                                        </div>
                                    </div>
                                    <div class="app-form col-6">
                                        <div class="app-form-group">
                                            <label for="date_livraison_prevue" class="app-form-label">
                                                <i class="fas fa-truck me-2"></i>Date de livraison prévue
                                            </label>
                                            <input type="date" class="app-form-control @error('date_livraison_prevue') is-invalid @enderror" 
                                                id="date_livraison_prevue" name="date_livraison_prevue" 
                                                value="{{ old('date_livraison_prevue', $bonCommande->date_livraison_prevue ? $bonCommande->date_livraison_prevue->format('Y-m-d') : '') }}">
                                            @error('date_livraison_prevue')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <div class="app-form-text">Date prévue pour la livraison</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="app-form row">
                                    <div class="app-form col-6">
                                        <div class="app-form-group">
                                            <label for="objet_demande" class="app-form-label">
                                                <i class="fas fa-tag me-2"></i>Objet de la demande
                                                <span class="text-danger">*</span>
                                            </label>
                                            <input type="text" class="app-form-control @error('objet_demande') is-invalid @enderror"
                                                id="objet_demande" name="objet_demande" maxlength="500" required
                                                value="{{ old('objet_demande', $bonCommande->objet_demande ?: \App\Support\ObjetDemande::depuisBc($bonCommande)) }}"
                                                placeholder="Ex. : Achat matériels électriques">
                                            @error('objet_demande')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="app-form col-6">
                                        <div class="app-form-group">
                                            <label for="demande_cotation_id" class="app-form-label">
                                                <i class="fas fa-file-invoice me-2"></i>Demande de cotation
                                            </label>
                                            <select class="app-form-select @error('demande_cotation_id') is-invalid @enderror" 
                                                id="demande_cotation_id" name="demande_cotation_id">
                                                <option value="">-- Sélectionner une demande de cotation --</option>
                                                @foreach($demandesCotation ?? [] as $demande)
                                                    <option value="{{ $demande->id }}" 
                                                        {{ old('demande_cotation_id', $bonCommande->demande_cotation_id) == $demande->id ? 'selected' : '' }}>
                                                        {{ $demande->reference }} ({{ $demande->date_demande->format('d/m/Y') }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('demande_cotation_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <div class="app-form-text">Demande de cotation liée</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="app-form row">
                                    <div class="app-form col-6">
                                        <div class="app-form-group">
                                            <label for="fournisseur_id" class="app-form-label">
                                                <i class="fas fa-building me-2"></i>Fournisseur
                                                <span class="text-danger">*</span>
                                            </label>
                                            <select class="app-form-select @error('fournisseur_id') is-invalid @enderror" 
                                                id="fournisseur_id" name="fournisseur_id" required>
                                                <option value="">-- Sélectionner un fournisseur --</option>
                                                @foreach($fournisseurs as $fournisseur)
                                                    <option value="{{ $fournisseur->id }}"
                                                        data-taux-tva="{{ $tauxTvaParFournisseur[(string) $fournisseur->id] ?? 0 }}"
                                                        data-regime="{{ $fournisseur->regime_imposition }}"
                                                        {{ old('fournisseur_id', $bonCommande->fournisseur_id) == $fournisseur->id ? 'selected' : '' }}>
                                                        {{ $fournisseur->nom }}   {{ $fournisseur->prenoms }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('fournisseur_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <div class="app-form-text">Fournisseur auprès duquel commander</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="app-form row">
                                    <div class="app-form col-6">
                                        <div class="app-form-group">
                                            <label for="mode_reglement" class="app-form-label">
                                                <i class="fas fa-credit-card me-2"></i>Mode de règlement
                                                <span class="text-danger">*</span>
                                            </label>
                                            <select class="app-form-select @error('mode_reglement') is-invalid @enderror" 
                                                id="mode_reglement" name="mode_reglement" required>
                                                <option value="">-- Sélectionner un mode de règlement --</option>
                                                @php $modeChoisi = (string) old('mode_reglement', $bonCommande->mode_reglement ?: ($prefill['mode_reglement'] ?? '')); @endphp
                                                @foreach($modesPaiement ?? [] as $mode)
                                                    <option value="{{ $mode->nom }}" @selected(mb_strtolower($modeChoisi) === mb_strtolower((string) $mode->nom))>
                                                        {{ $mode->nom }}
                                                    </option>
                                                @endforeach
                                                @if($modeChoisi !== '' && ! ($modesPaiement ?? collect())->contains(fn ($mode) => mb_strtolower((string) $mode->nom) === mb_strtolower($modeChoisi)))
                                                    <option value="{{ $modeChoisi }}" selected>{{ $modeChoisi }}</option>
                                                @endif
                                            </select>
                                            @error('mode_reglement')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <div class="app-form-text">Mode de règlement convenu</div>
                                        </div>
                                    </div>
                                    <div class="app-form col-6">
                                        <div class="app-form-group">
                                            <label for="delai_reglement" class="app-form-label">
                                                <i class="fas fa-clock me-2"></i>Délai de règlement
                                            </label>
                                            <select class="app-form-select @error('delai_reglement') is-invalid @enderror" 
                                                id="delai_reglement" name="delai_reglement">
                                                <option value="">-- Sélectionner un délai --</option>
                                                @php $delaiChoisi = (string) old('delai_reglement', ($bonCommande->delai_reglement !== null && $bonCommande->delai_reglement !== '') ? $bonCommande->delai_reglement : ($prefill['delai_reglement'] ?? '')); @endphp
                                                <option value="0" @selected($delaiChoisi === '0')>Comptant</option>
                                                <option value="15" @selected($delaiChoisi === '15')>15 jours</option>
                                                <option value="30" @selected($delaiChoisi === '30')>30 jours</option>
                                                <option value="45" @selected($delaiChoisi === '45')>45 jours</option>
                                                <option value="60" @selected($delaiChoisi === '60')>60 jours</option>
                                                <option value="90" @selected($delaiChoisi === '90')>90 jours</option>
                                            </select>
                                            @error('delai_reglement')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <div class="app-form-text">Délai accordé pour le règlement</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="app-form row">
                                    <div class="app-form col-6">
                                        <div class="app-form-group">
                                            <label for="projet_id" class="app-form-label">
                                                <i class="fas fa-project-diagram me-2"></i>Projet
                                            </label>
                                            @php
                                                $projetBcChoisi = (string) old('projet_id', $bonCommande->projet_id ?: ($bonCommande->projet_autre ? 'autre' : ''));
                                            @endphp
                                            <select class="app-form-select @error('projet_id') is-invalid @enderror" 
                                                id="projet_id" name="projet_id" onchange="toggleProjetAutreBc()">
                                                <option value="">-- Sélectionner un projet --</option>
                                                <option value="autre" @selected($projetBcChoisi === 'autre')>Hors projet / Autre</option>
                                                @foreach($projets ?? [] as $projet)
                                                    <option value="{{ $projet->id }}" @selected($projetBcChoisi === (string) $projet->id)>
                                                        {{ $projet->nom_projet }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('projet_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <div id="projet_autre_wrap" class="mt-2" style="{{ $projetBcChoisi === 'autre' ? '' : 'display:none;' }}">
                                                <label for="projet_autre" class="app-form-label">Désignation hors projet <span class="text-danger">*</span></label>
                                                <input type="text" class="app-form-control @error('projet_autre') is-invalid @enderror"
                                                    id="projet_autre" name="projet_autre" maxlength="255"
                                                    value="{{ old('projet_autre', $bonCommande->projet_autre) }}"
                                                    placeholder="Ex. : Transport matériaux, Siège SIA">
                                                @error('projet_autre')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="app-form-text">Projet ou désignation hors projet</div>
                                        </div>
                                    </div>
                                    <div class="app-form col-6">
                                        <div class="app-form-group">
                                            <label for="lieu_livraison" class="app-form-label">
                                                <i class="fas fa-map-marker-alt me-2"></i>Lieu de livraison
                                            </label>
                                            <input type="text" class="app-form-control @error('lieu_livraison') is-invalid @enderror" 
                                                id="lieu_livraison" name="lieu_livraison" 
                                                value="{{ old('lieu_livraison', $bonCommande->lieu_livraison) }}" 
                                                placeholder="Adresse de livraison">
                                            @error('lieu_livraison')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <div class="app-form-text">Adresse où livrer la commande</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="app-form row">
                                    <div class="app-form col-6">
                                        <div class="app-form-group">
                                            <label for="demande_approvisionnement_id" class="app-form-label">
                                                <i class="fas fa-clipboard-list me-2"></i>Demande d'approvisionnement
                                            </label>
                                            <select class="app-form-select @error('demande_approvisionnement_id') is-invalid @enderror" 
                                                id="demande_approvisionnement_id" name="demande_approvisionnement_id">
                                                <option value="">-- Sélectionner une demande --</option>
                                                @foreach($demandesAppro as $demande)
                                                    <option value="{{ $demande->id }}" 
                                                        @selected((string) old('demande_approvisionnement_id', $bonCommande->demande_approvisionnement_id ?: ($prefill['demande_approvisionnement_id'] ?? '')) === (string) $demande->id)>
                                                        {{ $demande->reference }} ({{ $demande->date_demande->format('d/m/Y') }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('demande_approvisionnement_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <div class="app-form-text">Demande d'approvisionnement liée</div>
                                        </div>
                                    </div>
                                    <div class="app-form col-6">
                                        <div class="app-form-group">
                                            <label for="demande_achat_id" class="app-form-label">
                                                <i class="fas fa-shopping-cart me-2"></i>Demande d'achat
                                            </label>
                                            <select class="app-form-select @error('demande_achat_id') is-invalid @enderror" 
                                                id="demande_achat_id" name="demande_achat_id">
                                                <option value="">-- Sélectionner une demande --</option>
                                                @foreach($demandesAchat as $demande)
                                                    <option value="{{ $demande->id }}" 
                                                        @selected((string) old('demande_achat_id', $bonCommande->demande_achat_id ?: ($prefill['demande_achat_id'] ?? '')) === (string) $demande->id)>
                                                        {{ $demande->reference }} ({{ $demande->date_demande->format('d/m/Y') }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('demande_achat_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <div class="app-form-text">Demande d'achat liée</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="app-form-group">
                                    <label for="notes" class="app-form-label">
                                        <i class="fas fa-sticky-note me-2"></i>Notes
                                    </label>
                                    <textarea class="app-form-control @error('notes') is-invalid @enderror" 
                                        id="notes" name="notes" rows="3" placeholder="Notes et commentaires...">{{ old('notes', $bonCommande->notes) }}</textarea>
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="app-form-text">Informations complémentaires</div>
                                </div>
                            </div>
                        </div>

                        <!-- Section Articles -->
                        <div class="app-card mb-4">
                            <div class="app-card-header">
                                <h3 class="app-card-title">
                                    <i class="fas fa-boxes me-2"></i>Articles à Commander
                                </h3>
                                <div class="app-card-actions">
                                    <button type="button" class="app-btn app-btn-success app-btn-sm" onclick="addArticle()">
                                        <i class="fas fa-plus"></i> Ajouter une ligne
                                    </button>
                                </div>
                            </div>
                            <div class="app-card-body app-table-responsive">
                                <table class="app-table" id="articles_table">
                                    <thead>
                                        <tr>
                                            <th style="width: 6%;">N° Ligne</th>
                                            <th style="width: 10%;">Ref article</th>
                                            <th style="width: 16%;">Article / Prestation</th>
                                            <th style="width: 12%;">Désignation</th>
                                            <th style="width: 8%;">Quantité <span class="text-danger">*</span></th>
                                            <th style="width: 6%;">Unité</th>
                                            <th style="width: 10%;">Prix unitaire <span class="text-danger">*</span></th>
                                            <th style="width: 7%;">% Remise</th>
                                            <th style="width: 9%;">Montant HT</th>
                                            <th style="width: 10%;">Commentaire</th>
                                            <th style="width: 4%;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($bonCommande->lignes as $index => $ligne)
                                        <tr>
                                            <td>
                                                <span class="ligne-numero">{{ $index + 1 }}</span>
                                            </td>
                                            <td>
                                                <span class="article-reference">{{ $ligne->article?->reference ?? ($ligne->isPrestation() ? 'Prest.' : '-') }}</span>
                                            </td>
                                            <td>
                                                <select class="app-form-select article-select" name="article_id[]" onchange="updateArticleInfo(this)">
                                                    <option value="">— Prestation / hors stock —</option>
                                                    @foreach($articles as $article)
                                                        <option value="{{ $article->id }}" 
                                                            data-reference="{{ $article->reference }}" 
                                                            data-unite="{{ $article->uniteMesure->ref ?? 'Unité' }}"
                                                            data-designation="{{ $article->nom }}"
                                                            {{ $ligne->article_id == $article->id ? 'selected' : '' }}>
                                                            {{ $article->reference }} - {{ $article->nom }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" class="app-form-control designation" name="designation[]"
                                                    value="{{ $ligne->isPrestation() ? ($ligne->designation ?? '') : ($ligne->article?->nom ?? '') }}"
                                                    @if(!$ligne->isPrestation()) readonly @endif
                                                    placeholder="Ex. Transport voyages…">
                                            </td>
                                            <td>
                                                <input type="number" class="app-form-control quantite" name="quantite[]" 
                                                    min="1" value="{{ $ligne->quantite }}" required oninput="calculerLigneTotal(this.closest('tr'))">
                                            </td>
                                            <td>
                                                <span class="article-unite">{{ $ligne->article?->uniteMesure?->ref ?? ($ligne->isPrestation() ? 'Forfait' : '-') }}</span>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" class="app-form-control prix_unitaire" 
                                                    name="prix_unitaire[]" min="0" value="{{ $ligne->prix_unitaire }}" required oninput="calculerLigneTotal(this.closest('tr'))">
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" class="app-form-control remise" name="remise[]" 
                                                    min="0" max="100" value="{{ $ligne->remise ?? 0 }}" oninput="calculerLigneTotal(this.closest('tr'))">
                                            </td>
                                            <td>
                                                <input type="text" class="app-form-control ligne_total bg-light" 
                                                    value="{{ number_format($ligne->montant_avec_remise, 2) }}" readonly>
                                            </td>
                                            <td>
                                                <input type="text" class="app-form-control" name="commentaire[]" 
                                                    value="{{ $ligne->commentaire }}" placeholder="Commentaire...">
                                            </td>
                                            <td>
                                                <button type="button" class="app-btn app-btn-danger app-btn-sm" onclick="removeLine(this)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="8" class="text-end app-fw-bold">Montant total HT :</td>
                                            <td class="app-fw-bold"><span id="montant_total_ht">{{ number_format($bonCommande->montant_total, 2) }}</span> FCFA</td>
                                            <td colspan="2"></td>
                                        </tr>
                                        <tr>
                                            <td colspan="8" class="text-end app-fw-bold">Remise totale :</td>
                                            <td class="app-fw-bold"><span id="remise_totale">0.00</span> FCFA</td>
                                            <td colspan="2"></td>
                                        </tr>
                                        <tr>
                                            <td colspan="8" class="text-end app-fw-bold">Montant net HT :</td>
                                            <td class="app-fw-bold"><span id="montant_net_ht">{{ number_format($bonCommande->montant_total, 2) }}</span> FCFA</td>
                                            <td colspan="2"></td>
                                        </tr>
                                        @php
                                            $tauxTvaInitial = (float) ($tauxTvaParFournisseur[(string) old('fournisseur_id', $bonCommande->fournisseur_id)] ?? 0);
                                        @endphp
                                        <tr>
                                            <td colspan="8" class="text-end app-fw-bold"><span id="tva_libelle">TVA @if($tauxTvaInitial > 0)({{ rtrim(rtrim(number_format($tauxTvaInitial, 2, '.', ''), '0'), '.') }}%)@endif :</span></td>
                                            <td class="app-fw-bold"><span id="tva_montant">{{ number_format($bonCommande->montant_total * ($tauxTvaInitial / 100), 2) }}</span> FCFA</td>
                                            <td colspan="2"></td>
                                        </tr>
                                        <tr class="table-active">
                                            <td colspan="8" class="text-end app-fw-bold">
                                                <i class="fas fa-calculator me-2"></i>Total TTC :
                                            </td>
                                            <td class="app-fw-bold text-success h5"><span id="total_ttc">{{ number_format($bonCommande->montant_total * (1 + $tauxTvaInitial / 100), 2) }}</span> FCFA</td>
                                            <td colspan="2"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <div class="app-card-footer">
                            <a href="{{ route('bon-commandes.show', $bonCommande) }}" class="app-btn app-btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Annuler
                            </a>
                            <button type="submit" class="app-btn app-btn-primary">
                                <i class="fas fa-save me-2"></i>Mettre à jour
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Template pour nouvelles lignes -->
<template id="article-row-template">
    <tr>
        <td>
            <span class="ligne-numero"></span>
        </td>
        <td>
            <span class="article-reference">-</span>
        </td>
        <td>
            <select class="app-form-select article-select" name="article_id[]" onchange="updateArticleInfo(this)">
                <option value="">— Prestation / hors stock —</option>
                @foreach($articles as $article)
                    <option value="{{ $article->id }}" 
                        data-reference="{{ $article->reference }}" 
                        data-unite="{{ $article->uniteMesure->ref ?? 'Unité' }}"
                        data-designation="{{ $article->nom }}">
                        {{ $article->reference }} - {{ $article->nom }}
                    </option>
                @endforeach
            </select>
        </td>
        <td>
            <input type="text" class="app-form-control designation" name="designation[]" placeholder="Ex. Transport voyages…">
        </td>
        <td>
            <input type="number" class="app-form-control quantite" name="quantite[]" 
                min="1" value="1" required oninput="calculerLigneTotal(this.closest('tr'))">
        </td>
        <td>
            <span class="article-unite">-</span>
        </td>
        <td>
            <input type="number" step="0.01" class="app-form-control prix_unitaire" 
                name="prix_unitaire[]" min="0" value="0" required oninput="calculerLigneTotal(this.closest('tr'))">
        </td>
        <td>
            <input type="number" step="0.01" class="app-form-control remise" name="remise[]" 
                min="0" max="100" value="0" oninput="calculerLigneTotal(this.closest('tr'))">
        </td>
        <td>
            <input type="text" class="app-form-control ligne_total bg-light" readonly>
        </td>
        <td>
            <input type="text" class="app-form-control" name="commentaire[]" placeholder="Commentaire...">
        </td>
        <td>
            <button type="button" class="app-btn app-btn-danger app-btn-sm" onclick="removeLine(this)">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    </tr>
</template>

@push('scripts')
<script>
const tauxTvaParFournisseur = @json($tauxTvaParFournisseur ?? []);

function toggleProjetAutreBc() {
    const sel = document.getElementById('projet_id');
    const wrap = document.getElementById('projet_autre_wrap');
    const input = document.getElementById('projet_autre');
    const autre = sel && sel.value === 'autre';
    if (wrap) wrap.style.display = autre ? '' : 'none';
    if (input) {
        input.required = !!autre;
        if (!autre) input.value = '';
    }
}

function tauxTvaCourant() {
    const sel = document.getElementById('fournisseur_id');
    const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
    if (opt && opt.value && opt.dataset.tauxTva !== undefined) {
        const depuisOption = parseFloat(opt.dataset.tauxTva);
        return isNaN(depuisOption) ? 0 : depuisOption;
    }
    const id = sel ? String(sel.value || '') : '';
    const taux = parseFloat(tauxTvaParFournisseur[id]);
    return isNaN(taux) ? 0 : taux;
}

function libelleTva(taux) {
    if (!taux) return 'TVA :';
    const affiche = String(Math.round(taux * 100) / 100).replace(/\.0$/, '');
    return 'TVA (' + affiche + '%) :';
}

// Fonction pour calculer le total d'une ligne
function calculerLigneTotal(row) {
    const quantite = parseFloat(row.querySelector('.quantite').value) || 0;
    const prix = parseFloat(row.querySelector('.prix_unitaire').value) || 0;
    const remise = parseFloat(row.querySelector('.remise').value) || 0;
    
    const montantBrut = quantite * prix;
    const montantRemise = montantBrut * (remise / 100);
    const total = montantBrut - montantRemise;
    
    row.querySelector('.ligne_total').value = total.toFixed(2);
    
    // Recalculer le montant total
    calculerMontantTotal();
}

// Fonction pour calculer le montant total
function calculerMontantTotal() {
    let montantTotalHT = 0;
    let remiseTotale = 0;
    
    document.querySelectorAll('#articles_table tbody tr').forEach(function(row) {
        const quantite = parseFloat(row.querySelector('.quantite').value) || 0;
        const prix = parseFloat(row.querySelector('.prix_unitaire').value) || 0;
        const remise = parseFloat(row.querySelector('.remise').value) || 0;
        
        const montantBrut = quantite * prix;
        const montantRemise = montantBrut * (remise / 100);
        
        montantTotalHT += montantBrut;
        remiseTotale += montantRemise;
    });
    
    const montantNetHT = montantTotalHT - remiseTotale;
    const taux = tauxTvaCourant();
    const tvaMontant = montantNetHT * taux / 100;
    const totalTTC = montantNetHT + tvaMontant;
    
    // Mise à jour des affichages
    document.getElementById('montant_total_ht').textContent = montantTotalHT.toFixed(2);
    document.getElementById('remise_totale').textContent = remiseTotale.toFixed(2);
    document.getElementById('montant_net_ht').textContent = montantNetHT.toFixed(2);
    const libelle = document.getElementById('tva_libelle');
    if (libelle) libelle.textContent = libelleTva(taux);
    document.getElementById('tva_montant').textContent = tvaMontant.toFixed(2);
    document.getElementById('total_ttc').textContent = totalTTC.toFixed(2);
}

// Fonction pour mettre à jour les informations de l'article
function updateArticleInfo(select) {
    const row = select.closest('tr');
    const selectedOption = select.options[select.selectedIndex];
    const designationEl = row.querySelector('.designation');
    
    if (selectedOption.value) {
        row.querySelector('.article-reference').textContent = selectedOption.getAttribute('data-reference') || '-';
        row.querySelector('.article-unite').textContent = selectedOption.getAttribute('data-unite') || '-';
        if (designationEl) {
            designationEl.value = selectedOption.getAttribute('data-designation') || '';
            designationEl.readOnly = true;
        }
    } else {
        row.querySelector('.article-reference').textContent = 'Prest.';
        row.querySelector('.article-unite').textContent = 'Forfait';
        if (designationEl) {
            designationEl.value = '';
            designationEl.readOnly = false;
            designationEl.placeholder = 'Ex. Transport voyages de gravier';
        }
    }
}

// Fonction pour mettre à jour les numéros de ligne
function updateLineNumbers() {
    document.querySelectorAll('#articles_table tbody tr').forEach((row, index) => {
        const numeroSpan = row.querySelector('.ligne-numero');
        if (numeroSpan) {
            numeroSpan.textContent = index + 1;
        }
    });
}

// Ajouter une ligne
function addArticle() {
    const template = document.getElementById('article-row-template');
    const clone = template.content.cloneNode(true);
    
    document.querySelector('#articles_table tbody').appendChild(clone);
    
    // Mettre à jour les numéros de ligne
    updateLineNumbers();
    
    // Calculer le total de la nouvelle ligne
    const newRow = document.querySelector('#articles_table tbody tr:last-child');
    calculerLigneTotal(newRow);
}

// Supprimer une ligne
function removeLine(button) {
    const tbody = document.querySelector('#articles_table tbody');
    const rowCount = tbody.querySelectorAll('tr').length;
    
    if (rowCount > 1) {
        button.closest('tr').remove();
        updateLineNumbers();
        calculerMontantTotal();
    } else {
        alert('Vous devez avoir au moins une ligne d\'article');
    }
}

// Initialisation au chargement
document.addEventListener('DOMContentLoaded', function() {
    toggleProjetAutreBc();
    const fournisseur = document.getElementById('fournisseur_id');
    if (fournisseur) {
        fournisseur.addEventListener('change', calculerMontantTotal);
    }
    document.querySelectorAll('#articles_table tbody tr').forEach(row => {
        calculerLigneTotal(row);
    });
});
</script>
@endpush
@endsection