@extends('layouts.app')

@section('title', 'Créer un décompte')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-1">
                        <i class="fas fa-file-invoice-dollar me-2"></i>Créer un décompte
                    </h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('prestations.index') }}">Prestations</a></li>
                            <li class="breadcrumb-item active">Créer un décompte</li>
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

    <!-- Informations de la prestation -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">
                <i class="fas fa-info-circle me-2"></i>Informations de la prestation
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Titre :</strong> {{ $prestation->prestation_titre }}</p>
                    <p><strong>Contrat :</strong> {{ $prestation->contrat->nom_contrat ?? 'N/A' }}</p>
                    <p><strong>Corps de métier :</strong> {{ $prestation->corpMetier->nom ?? 'N/A' }}</p>
                </div>
                <div class="col-md-6">
                    <p><strong>Statut :</strong> 
                        <span class="badge 
                            @if($prestation->statut == 'En cours') bg-warning
                            @elseif($prestation->statut == 'Terminée') bg-success
                            @else bg-danger
                            @endif">
                            {{ $prestation->statut }}
                        </span>
                    </p>
                    <p><strong>Montant :</strong> {{ number_format($prestation->montant ?? 0, 0, ',', ' ') }} FCFA</p>
                    <p><strong>Prestataire :</strong> 
                        @if($prestation->artisan)
                            {{ $prestation->artisan->nom }} {{ $prestation->artisan->prenoms }}
                        @elseif($prestation->fournisseur)
                            {{ $prestation->fournisseur->nom_raison_sociale }}
                        @else
                            Non affecté
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Lignes de prestation -->
    @if(!empty($lignesParHierarchie))
        @php
            $totalGeneralMontant = 0;
            $totalGeneralPaye = 0;
            $totalGeneralReste = 0;
        @endphp
        <form action="{{ route('prestations.validerPaiements', $prestation->id) }}" method="POST">
            @csrf
            @foreach($lignesParHierarchie as $categorieData)
                @php
                    $sousTotalLot = 0;
                    $sousTotalPaye = 0;
                    $sousTotalReste = 0;
                @endphp
                <div class="card mb-3">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-folder me-2"></i>{{ $categorieData['categorie']->nom }}
                        </h5>
                    </div>
                    <div class="card-body">
                        @foreach($categorieData['sous_categories'] as $sousCategorieData)
                            <div class="mb-4">
                                <h6 class="bg-info text-white p-2 rounded">
                                    <i class="fas fa-folder-open me-2"></i>{{ $sousCategorieData['sous_categorie']->nom }}
                                </h6>
                                
                                @foreach($sousCategorieData['rubriques'] as $rubriqueData)
                                    <div class="ms-3 mb-3">
                                        <div class="bg-light p-2 mb-2 rounded">
                                            <strong>
                                                <i class="fas fa-file-alt me-2 text-secondary"></i>
                                                {{ $rubriqueData['rubrique']->nom }}
                                            </strong>
                                        </div>
                                        
                                        <!-- Tableau des lignes -->
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-hover table-sm">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th style="width: 4%;">ID</th>
                                                        <th style="width: 20%;">Désignation</th>
                                                        <th style="width: 6%;">Unité</th>
                                                        <th style="width: 7%;">Quantité</th>
                                                        <th style="width: 9%;">Coût unitaire</th>
                                                        <th style="width: 9%;">Montant</th>
                                                        <th style="width: 7%;">Taux avanc.</th>
                                                        <th style="width: 8%;">Taux paiement</th>
                                                        <th style="width: 10%;">Montant payé</th>
                                                        <th style="width: 10%;">Montant reste</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @php
                                                        $totalMontant = 0;
                                                        $totalPaye = 0;
                                                        $totalReste = 0;
                                                    @endphp
                                                    
                                                    @foreach($rubriqueData['lignes'] as $ligne)
                                                        @php
                                                            $totalMontant += $ligne->montant;
                                                            $totalPaye += $ligne->montant_paye;
                                                            $totalReste += $ligne->montant_reste;
                                                            $sousTotalLot += $ligne->montant;
                                                            $sousTotalPaye += $ligne->montant_paye;
                                                            $sousTotalReste += $ligne->montant_reste;
                                                            $totalGeneralMontant += $ligne->montant;
                                                            $totalGeneralPaye += $ligne->montant_paye;
                                                            $totalGeneralReste += $ligne->montant_reste;
                                                        @endphp
                                                        <tr>
                                                            <td>{{ $ligne->id }}</td>
                                                            <td>{{ $ligne->designation }}</td>
                                                            <td>{{ $ligne->unite }}</td>
                                                            <td class="text-end">{{ number_format($ligne->quantite, 2, ',', ' ') }}</td>
                                                            <td class="text-end">{{ number_format($ligne->cout_unitaire, 2, ',', ' ') }}</td>
                                                            <td class="text-end">
                                                                <strong>{{ number_format($ligne->montant, 2, ',', ' ') }}</strong>
                                                            </td>
                                                            <td class="text-center">
                                                                <span class="badge bg-info">{{ number_format($ligne->taux_avancement, 2) }}%</span>
                                                            </td>
                                                            <td>
                                                                <input type="number" 
                                                                       class="form-control form-control-sm" 
                                                                       name="paiements[{{ $ligne->id }}]" 
                                                                       step="0.01" 
                                                                       min="0" 
                                                                       max="100"
                                                                       placeholder="%" 
                                                                       style="max-width: 80px;">
                                                            </td>
                                                            <td class="text-end text-success">
                                                                {{ number_format($ligne->montant_paye, 2, ',', ' ') }}
                                                            </td>
                                                            <td class="text-end text-danger">
                                                                {{ number_format($ligne->montant_reste, 2, ',', ' ') }}
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    
                                                    <!-- Total de la rubrique -->
                                                    <tr class="table-secondary fw-bold">
                                                        <td colspan="5" class="text-end">Total {{ $rubriqueData['rubrique']->nom }} :</td>
                                                        <td class="text-end">{{ number_format($totalMontant, 2, ',', ' ') }}</td>
                                                        <td></td>
                                                        <td></td>
                                                        <td class="text-end text-success">{{ number_format($totalPaye, 2, ',', ' ') }}</td>
                                                        <td class="text-end text-danger">{{ number_format($totalReste, 2, ',', ' ') }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                        <div class="d-flex justify-content-end">
                            <table class="table table-sm table-bordered mb-0" style="max-width: 720px;">
                                <thead class="table-light">
                                    <tr>
                                        <th></th>
                                        <th class="text-end" style="width: 22%;">Montant</th>
                                        <th class="text-end" style="width: 22%;">Payé</th>
                                        <th class="text-end" style="width: 22%;">Reste</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="table-warning fw-bold">
                                        <td class="text-end">Sous-total {{ $categorieData['categorie']->nom }}</td>
                                        <td class="text-end">{{ number_format($sousTotalLot, 2, ',', ' ') }} FCFA</td>
                                        <td class="text-end text-success">{{ number_format($sousTotalPaye, 2, ',', ' ') }}</td>
                                        <td class="text-end text-danger">{{ number_format($sousTotalReste, 2, ',', ' ') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="card mb-3 border-success">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-end">
                        <table class="table table-sm table-bordered mb-0" style="max-width: 720px;">
                            <thead class="table-light">
                                <tr>
                                    <th></th>
                                    <th class="text-end" style="width: 22%;">Montant</th>
                                    <th class="text-end" style="width: 22%;">Payé</th>
                                    <th class="text-end" style="width: 22%;">Reste</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="table-success fw-bold">
                                    <td class="text-end">Total général</td>
                                    <td class="text-end">{{ number_format($totalGeneralMontant, 2, ',', ' ') }} FCFA</td>
                                    <td class="text-end text-success">{{ number_format($totalGeneralPaye, 2, ',', ' ') }}</td>
                                    <td class="text-end text-danger">{{ number_format($totalGeneralReste, 2, ',', ' ') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            @php
                $soumisTva = (bool) ($beneficiaireSoumisTva ?? false);
                $tauxAffiche = (float) ($tauxTvaBeneficiaire ?? 0);
                $tvaPrecocee = $soumisTva;
                $aAvance = $prestation->aAvanceDemarrage();
                $resteAvance = $prestation->resteAvanceDemarrage();
            @endphp

            @if($aAvance)
            <div class="card mb-3 border-warning">
                <div class="card-header bg-warning text-dark">
                    <strong><i class="fas fa-hand-holding-usd me-2"></i>Remboursement de l’avance de démarrage</strong>
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <div class="small text-muted">Avance octroyée</div>
                            <div class="fw-bold">{{ number_format((float) $prestation->montant_avance_demarrage, 2, ',', ' ') }} FCFA</div>
                        </div>
                        <div class="col-md-4">
                            <div class="small text-muted">Déjà remboursé</div>
                            <div class="fw-bold text-success">{{ number_format($prestation->totalRembourseAvance(), 2, ',', ' ') }} FCFA</div>
                        </div>
                        <div class="col-md-4">
                            <div class="small text-muted">Reste à rembourser</div>
                            <div class="fw-bold text-danger">{{ number_format($resteAvance, 2, ',', ' ') }} FCFA</div>
                        </div>
                        <div class="col-md-6">
                            <label for="remboursement_avance" class="form-label">
                                Quote-part remboursée sur ce décompte (FCFA) <span class="text-danger">*</span>
                            </label>
                            <input type="number"
                                   class="form-control @error('remboursement_avance') is-invalid @enderror"
                                   name="remboursement_avance"
                                   id="remboursement_avance"
                                   min="0"
                                   max="{{ $resteAvance }}"
                                   step="1"
                                   value="{{ old('remboursement_avance', $resteAvance > 0 ? '' : 0) }}"
                                   required>
                            @error('remboursement_avance')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                Obligatoire. Saisissez 0 si aucun remboursement sur ce décompte.
                                Maximum : {{ number_format($resteAvance, 2, ',', ' ') }} FCFA.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <div class="card mb-3 {{ $soumisTva ? 'border-warning' : 'border-secondary' }}">
                <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="form-check mb-0">
                        <input type="hidden" name="appliquer_tva" value="0">
                        @if($soumisTva)
                            <input class="form-check-input" type="checkbox" name="appliquer_tva" value="1"
                                   id="appliquer_tva" @checked((string) old('appliquer_tva', $tvaPrecocee ? '1' : '0') === '1')>
                            <label class="form-check-label" for="appliquer_tva">
                                <strong>Appliquer la TVA {{ rtrim(rtrim(number_format($tauxAffiche, 2, '.', ''), '0'), '.') }} %</strong> sur ce décompte
                                <span class="text-muted d-block small">
                                    Le bénéficiaire est soumis à la TVA. Décochez pour un décompte HT uniquement.
                                </span>
                            </label>
                        @else
                            <input class="form-check-input" type="checkbox" id="appliquer_tva" disabled>
                            <label class="form-check-label text-muted" for="appliquer_tva">
                                <strong>TVA 18 % non applicable</strong>
                                <span class="d-block small">
                                    L’artisan ou le prestataire n’est pas soumis à la TVA — le décompte reste en HT
                                    (attachement + fiche de versement).
                                </span>
                            </label>
                        @endif
                    </div>
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-check-circle me-2"></i>Créer le décompte
                    </button>
                </div>
            </div>
        </form>
    @else
        <div class="card">
            <div class="card-body">
                <div class="alert alert-info mb-0">
                    <i class="fas fa-info-circle me-2"></i>
                    Aucune ligne de prestation trouvée pour cette prestation.
                    <a href="{{ route('prestations.lignes', $prestation->id) }}" class="alert-link">Créer des lignes</a>
                </div>
            </div>
        </div>
    @endif

    <!-- Liste des décomptes -->
    <div class="card mt-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">
                <i class="fas fa-file-invoice-dollar me-2"></i>Décomptes de la prestation
            </h5>
        </div>
        <div class="card-body">
            @php
                $decomptes = \App\Models\Decompte::where('id_prestation', $prestation->id)
                    ->orderBy('created_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();
            @endphp
            
            @if($decomptes->count() > 0)
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 8%;">N°</th>
                                <th style="width: 22%;">Titre</th>
                                <th style="width: 12%;">Date</th>
                                <th style="width: 14%;">Taux d'avancement général</th>
                                <th style="width: 10%;">TVA</th>
                                <th style="width: 16%;">Montant HT</th>
                                <th style="width: 20%;" class="text-center">Documents PDF</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $totalDecomptes = 0; @endphp
                            @foreach($decomptes as $index => $decompte)
                                @php
                                    $totalDecomptes += $decompte->montant;
                                    // Affichage : moyenne de tous les Taux avanc. (déjà synchronisée en contrôleur)
                                    $tauxGeneralAffiche = $decomptes->count() === 1
                                        ? (float) $prestation->taux_avancement
                                        : (float) $decompte->pourcentage;
                                @endphp
                                <tr>
                                    <td class="text-center">Décompte {{ $index + 1 }}</td>
                                    <td>{{ $decompte->titre }}</td>
                                    <td>{{ $decompte->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-info">{{ number_format($tauxGeneralAffiche, 2, ',', ' ') }}%</span>
                                    </td>
                                    <td class="text-center">
                                        @if($decompte->appliquer_tva === true)
                                            <span class="badge bg-warning text-dark">18 %</span>
                                        @elseif($decompte->appliquer_tva === false)
                                            <span class="badge bg-secondary">Sans TVA</span>
                                        @else
                                            <span class="badge bg-light text-muted">Auto</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <strong>{{ number_format($decompte->montant, 2, ',', ' ') }} FCFA</strong>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('prestations.voirAttachement', [$prestation->id, $decompte->id]) }}"
                                           class="btn btn-sm btn-success me-1"
                                           target="_blank"
                                           title="Attachement des travaux (exécution contrat)">
                                            <i class="fas fa-table me-1"></i>Attachement
                                        </a>
                                        <button type="button" class="btn btn-sm btn-primary"
                                                onclick="ouvrirVersement(@js(route('prestations.enregistrerVersement', [$prestation->id, $decompte->id])), @js($decompte->mode_paiement), @js($decompte->banque_id), @js($decompte->compte_julaya_id), {{ $decompte->demande_depense_id ? 'true' : 'false' }})">
                                            <i class="fas fa-file-pdf me-1"></i>Versement
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                            
                            <!-- Total -->
                            <tr class="table-success fw-bold">
                                <td colspan="5" class="text-end">Total des décomptes HT :</td>
                                <td class="text-end">{{ number_format($totalDecomptes, 2, ',', ' ') }} FCFA</td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @else
                <div class="alert alert-info mb-0">
                    <i class="fas fa-info-circle me-2"></i>
                    Aucun décompte créé pour cette prestation.
                </div>
            @endif
        </div>
    </div>
</div>

@include('prestations.partials.versement-modal')

@endsection
