@extends('layouts.app')

@section('title', 'Détail de la prestation')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-1">
                        <i class="fas fa-eye me-2"></i>Voir le détail de la prestation
                    </h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('prestations.index') }}">Prestations</a></li>
                            <li class="breadcrumb-item active">Détail de la prestation</li>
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
                        @php
                            $ongletDetail = $prestation->ongletStatut();
                            $badgeDetail = $ongletDetail === 'termine' ? 'bg-success' : ($ongletDetail === 'refuse' ? 'bg-danger' : 'bg-warning');
                        @endphp
                        <span class="badge {{ $badgeDetail }}">
                            {{ $prestation->labelStatut() }}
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

    @if(!empty($lignesParHierarchie))
        @php $totalGeneralMontant = 0; @endphp
        @foreach($lignesParHierarchie as $categorieData)
            @php $sousTotalLot = 0; @endphp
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

                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover table-sm">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width: 6%;">ID</th>
                                                    <th style="width: 34%;">Désignation</th>
                                                    <th style="width: 10%;">Unité</th>
                                                    <th style="width: 12%;">Quantité</th>
                                                    <th style="width: 14%;">Coût unitaire</th>
                                                    <th style="width: 14%;">Montant</th>
                                                    <th style="width: 10%;">Taux avanc.</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php $totalMontant = 0; @endphp
                                                @foreach($rubriqueData['lignes'] as $ligne)
                                                    @php
                                                        $totalMontant += $ligne->montant;
                                                        $sousTotalLot += $ligne->montant;
                                                        $totalGeneralMontant += $ligne->montant;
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
                                                    </tr>
                                                @endforeach
                                                <tr class="table-secondary fw-bold">
                                                    <td colspan="5" class="text-end">Total {{ $rubriqueData['rubrique']->nom }} :</td>
                                                    <td class="text-end">{{ number_format($totalMontant, 2, ',', ' ') }}</td>
                                                    <td></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                    <div class="d-flex justify-content-end">
                        <table class="table table-sm table-bordered mb-0" style="max-width: 420px;">
                            <tbody>
                                <tr class="table-warning fw-bold">
                                    <td class="text-end">Sous-total {{ $categorieData['categorie']->nom }}</td>
                                    <td class="text-end" style="width: 40%;">{{ number_format($sousTotalLot, 2, ',', ' ') }} FCFA</td>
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
                    <table class="table table-sm table-bordered mb-0" style="max-width: 420px;">
                        <tbody>
                            <tr class="table-success fw-bold">
                                <td class="text-end">Total général</td>
                                <td class="text-end" style="width: 40%;">{{ number_format($totalGeneralMontant, 2, ',', ' ') }} FCFA</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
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

    @php
        $decomptes = \App\Models\Decompte::where('id_prestation', $prestation->id)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();
        $remboursementsAvance = $decomptes->filter(fn ($d) => (float) ($d->remboursement_avance ?? 0) > 0);
        $totalRembourseAvance = (float) $decomptes->sum('remboursement_avance');
        $montantAvance = (float) ($prestation->montant_avance_demarrage ?? 0);
        $resteAvance = max(0, round($montantAvance - $totalRembourseAvance, 2));
    @endphp

    @if($prestation->aAvanceDemarrage())
    <div class="card mt-4">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0">
                <i class="fas fa-hand-holding-usd me-2"></i>Suivi de l’avance de démarrage
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 18%;">Libellé</th>
                            <th style="width: 22%;">Date</th>
                            <th style="width: 30%;">Référence</th>
                            <th style="width: 30%;" class="text-end">Montant (FCFA)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-warning fw-bold">
                            <td>Avance octroyée</td>
                            <td>{{ optional($prestation->date_avance_demarrage)->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>Avance de démarrage</td>
                            <td class="text-end">{{ number_format($montantAvance, 2, ',', ' ') }}</td>
                        </tr>
                        @forelse($remboursementsAvance as $index => $decompte)
                            <tr>
                                <td>Remboursement {{ $index + 1 }}</td>
                                <td>{{ $decompte->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $decompte->titre }}</td>
                                <td class="text-end text-success">
                                    − {{ number_format((float) $decompte->remboursement_avance, 2, ',', ' ') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-muted text-center">
                                    Aucun remboursement enregistré pour le moment.
                                </td>
                            </tr>
                        @endforelse
                        <tr class="table-secondary fw-bold">
                            <td colspan="3" class="text-end">Total remboursé</td>
                            <td class="text-end">{{ number_format($totalRembourseAvance, 2, ',', ' ') }}</td>
                        </tr>
                        <tr class="table-danger fw-bold">
                            <td colspan="3" class="text-end">Reste à rembourser</td>
                            <td class="text-end">{{ number_format($resteAvance, 2, ',', ' ') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <div class="card mt-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">
                <i class="fas fa-file-invoice-dollar me-2"></i>Décomptes de la prestation
            </h5>
        </div>
        <div class="card-body">
            @php
                $decomptesAffiches = $decomptes->sortBy([
                    ['created_at', 'asc'],
                    ['id', 'asc'],
                ])->values();
            @endphp

            @if($decomptesAffiches->count() > 0)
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
                            @foreach($decomptesAffiches as $index => $decompte)
                                @php
                                    $totalDecomptes += $decompte->montant;
                                    $tauxGeneralAffiche = $decomptesAffiches->count() === 1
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

    @if($prestation->hasReversementRetenue())
    <div class="card mt-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">
                <i class="fas fa-undo-alt me-2"></i>Reversement de la retenue de garantie
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 20%;">Date</th>
                            <th style="width: 25%;">Taux</th>
                            <th style="width: 30%;">Montant</th>
                            <th style="width: 25%;" class="text-center">Document pdf</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>{{ ($prestation->retenue_reversee_at ?? now())->format('d/m/Y H:i') }}</td>
                            <td class="text-center">
                                <span class="badge bg-info">
                                    {{ number_format((float) ($prestation->retenue_garantie ?? $prestation->contrat?->taux_garantie ?? 10), 2) }} %
                                </span>
                            </td>
                            <td class="text-end">
                                <strong>
                                    {{ number_format((float) ($prestation->montant_retenue_reversee ?? 0), 2, ',', ' ') }} FCFA
                                </strong>
                            </td>
                            <td class="text-center">
                                <a href="{{ route('prestations.voirReversementRetenue', $prestation->id) }}"
                                   class="btn btn-sm btn-primary"
                                   target="_blank"
                                   title="Versement — Reversement de la retenue de garantie">
                                    <i class="fas fa-file-pdf me-1"></i>Versement
                                </a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>
@include('prestations.partials.versement-modal')

@endsection
