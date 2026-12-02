@extends('layouts.app')

@section('title', 'Détails de la Prestation')
@section('page-title', 'Détails de la Prestation')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('prestations.index') }}">Prestations</a></li>
<li class="breadcrumb-item active">Détails</li>
@endsection

@section('content')
<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="app-card-title mb-0">
                <i class="fas fa-tools me-2"></i>{{ $prestation->prestation_titre }}
            </h2>
            <div class="d-flex gap-2">
                @if(auth()->user()->hasPermission('prestations.edit'))
                <a href="{{ route('prestations.edit', $prestation->id) }}" class="app-btn app-btn-primary app-btn-sm">
                    <i class="fas fa-edit me-1"></i>Modifier
                </a>
                @endif
                <a href="{{ route('prestations.index') }}" class="app-btn app-btn-secondary app-btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>Retour
                </a>
            </div>
        </div>
        <div class="app-card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="mb-3">
                        <strong>Prestataire</strong>
                        <p class="mb-0">
                            @if($prestation->artisan)
                                {{ trim(($prestation->artisan->civilite ? $prestation->artisan->civilite.' ' : '').($prestation->artisan->nom ?? '').' '.($prestation->artisan->prenoms ?? '')) }}
                            @elseif($prestation->fournisseur)
                                {{ $prestation->fournisseur->raison_social ?? $prestation->fournisseur->nom_raison_sociale ?? 'Fournisseur' }}
                            @else
                                Non assigné
                            @endif
                        </p>
                    </div>
                    <div class="mb-3">
                        <strong>Contrat</strong>
                        <p class="mb-0">{{ $prestation->contrat->nom_contrat ?? '—' }}</p>
                    </div>
                    <div class="mb-3">
                        <strong>Corps de métier</strong>
                        <p class="mb-0">{{ $prestation->corpMetier->nom ?? '—' }}</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <strong>Montant</strong>
                        <p class="mb-0">{{ number_format($prestation->montant ?? 0, 2, ',', ' ') }} FCFA</p>
                    </div>
                    <div class="mb-3">
                        <strong>Taux d'avancement général</strong>
                        <p class="mb-0">{{ number_format((float) ($prestation->taux_avancement ?? 0), 2, ',', ' ') }} %</p>
                    </div>
                    <div class="mb-3">
                        <strong>Date de début</strong>
                        <p class="mb-0">{{ $prestation->date_debut?->format('d/m/Y') ?? '—' }}</p>
                    </div>
                    <div class="mb-3">
                        <strong>Date de fin</strong>
                        <p class="mb-0">{{ $prestation->date_fin?->format('d/m/Y') ?? '—' }}</p>
                    </div>
                    <div class="mb-3">
                        <strong>Retenue de garantie</strong>
                        <p class="mb-0">{{ $prestation->retenue_garantie !== null ? rtrim(rtrim(number_format((float) $prestation->retenue_garantie, 2, ',', ' '), '0'), ',').' %' : '—' }}</p>
                    </div>
                    <div class="mb-3">
                        <strong>Statut</strong>
                        <p class="mb-0">
                            <span class="app-badge app-badge-{{ $prestation->statut == 'En cours' ? 'warning' : ($prestation->statut == 'Terminée' ? 'success' : 'danger') }} app-badge-pill">
                                {{ $prestation->statut }}
                            </span>
                        </p>
                    </div>
                </div>
                <div class="col-12">
                    <strong>Description</strong>
                    <p class="mb-0">{{ $prestation->detail ?: '—' }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
