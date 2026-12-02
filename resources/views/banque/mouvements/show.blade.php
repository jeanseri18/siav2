@extends('layouts.app')

@section('title', 'Détails du mouvement bancaire')
@section('page-title', 'Détails du mouvement bancaire')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('sublayouts_banque') }}">Banque</a></li>
<li class="breadcrumb-item"><a href="{{ route('banque.mouvements.index') }}">Mouvements</a></li>
<li class="breadcrumb-item active">Détails</li>
@endsection

@section('content')
@php
    $mvt = $mouvementBancaire;
    $typeLabel = $mvt->type === 'entree' ? 'Entrée' : 'Sortie';
    $modeLabel = match ($mvt->mode) {
        'virement' => 'Virement',
        'cheque' => 'Chèque',
        'espece' => 'Espèce',
        default => ucfirst((string) $mvt->mode),
    };
@endphp

<div class="container app-fade-in">
    <div class="app-card no-print" style="background: var(--primary); color: var(--white); margin-bottom: var(--spacing-lg);">
        <div class="app-card-body">
            <h2 class="app-fw-bold app-mb-3">Détails du mouvement bancaire</h2>
            <div class="app-d-flex app-gap-3 flex-wrap">
                <a href="{{ route('banque.mouvements.index') }}" class="app-btn"
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-arrow-left me-2"></i>Retour à la liste
                </a>
                <a href="javascript:window.print()" class="app-btn"
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-print me-2"></i>Imprimer
                </a>
                <a href="{{ route('banque.mouvements.pdf', $mvt) }}" class="app-btn" target="_blank"
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-file-pdf me-2"></i>Télécharger PDF
                </a>
                <a href="{{ route('banque.mouvements.edit', $mvt) }}" class="app-btn"
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-edit me-2"></i>Modifier
                </a>
            </div>
        </div>
    </div>

    <div class="app-card app-hover-shadow" id="printable-content">
        <div class="app-card-body">
            <div class="row">
                <div class="col-md-12 app-text-center app-mb-4">
                    <h3 class="app-fw-bold">MOUVEMENT BANCAIRE</h3>
                    <h4 class="app-fw-medium">
                        {{ $mvt->date_operation?->format('d/m/Y') }}
                        — {{ $mvt->banque?->nom ?: 'Banque' }}
                    </h4>
                    <span class="app-badge {{ $mvt->type === 'entree' ? 'app-badge-success' : 'app-badge-danger' }} app-badge-pill app-badge-lg">
                        {{ $typeLabel }}
                    </span>
                    <span class="app-badge {{ $mvt->est_passe ? 'app-badge-success' : 'app-badge-warning' }} app-badge-pill app-badge-lg">
                        {{ $mvt->est_passe ? 'Réel' : 'Prévisionnel' }}
                    </span>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="app-card app-mb-4">
                        <div class="app-card-header">
                            <h3 class="app-card-title">
                                <i class="fas fa-info-circle me-2"></i>Informations générales
                            </h3>
                        </div>
                        <div class="app-card-body app-table-responsive">
                            <table class="app-table">
                                <tr>
                                    <th style="width: 40%;">Date d'opération</th>
                                    <td>{{ $mvt->date_operation?->format('d/m/Y') ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Banque</th>
                                    <td>{{ $mvt->banque?->nom ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Type</th>
                                    <td>{{ $typeLabel }}</td>
                                </tr>
                                <tr>
                                    <th>Mode</th>
                                    <td>{{ $modeLabel }}</td>
                                </tr>
                                <tr>
                                    <th>Montant</th>
                                    <td class="app-fw-bold">{{ number_format((float) $mvt->montant, 0, ',', ' ') }} FCFA</td>
                                </tr>
                                <tr>
                                    <th>Statut</th>
                                    <td>{{ $mvt->est_passe ? 'Réel' : 'Prévisionnel' }}</td>
                                </tr>
                                <tr>
                                    <th>Date de passage</th>
                                    <td>{{ $mvt->date_passage?->format('d/m/Y') ?: '—' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="app-card app-mb-4">
                        <div class="app-card-header">
                            <h3 class="app-card-title">
                                <i class="fas fa-file-invoice me-2"></i>Détails de l'opération
                            </h3>
                        </div>
                        <div class="app-card-body app-table-responsive">
                            <table class="app-table">
                                <tr>
                                    <th style="width: 40%;">Bénéficiaire</th>
                                    <td>{{ $mvt->beneficiaire ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Libellé</th>
                                    <td>{{ $mvt->libelle ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>N° pièce / chèque</th>
                                    <td>{{ $mvt->numero_piece ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Chèque barré</th>
                                    <td>
                                        @if($mvt->mode === 'cheque')
                                            {{ $mvt->cheque_barre ? 'Oui' : 'Non' }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Créé le</th>
                                    <td>{{ $mvt->created_at?->format('d/m/Y H:i') ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Modifié le</th>
                                    <td>{{ $mvt->updated_at?->format('d/m/Y H:i') ?: '—' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    @media print {
        .no-print,
        .sidebar,
        .navbar,
        .breadcrumb,
        .app-sidebar,
        nav,
        footer {
            display: none !important;
        }

        body {
            padding: 0;
            margin: 0;
            background: #fff !important;
        }

        .container {
            width: 100%;
            max-width: 100%;
            padding: 0;
            margin: 0;
        }

        #printable-content {
            box-shadow: none !important;
            border: none !important;
        }
    }
</style>
@endpush
@endsection
