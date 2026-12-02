@extends('layouts.app')

@section('title', 'Détails du compte bancaire')
@section('page-title', 'Détails du compte bancaire')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('banques.index') }}">Banques</a></li>
<li class="breadcrumb-item active">{{ $banque->nom }}</li>
@endsection

@section('content')

<div class="container app-fade-in">
    <div class="app-card no-print" style="background: var(--primary); color: var(--white); margin-bottom: var(--spacing-lg);">
        <div class="app-card-body">
            <h2 class="app-fw-bold app-mb-3">Détails du compte bancaire</h2>
            <div class="app-d-flex app-gap-3 flex-wrap">
                <a href="{{ route('banques.index') }}" class="app-btn"
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-arrow-left me-2"></i>Retour à la liste
                </a>
                <a href="javascript:window.print()" class="app-btn"
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-print me-2"></i>Imprimer
                </a>
                <a href="{{ route('banques.pdf', $banque) }}" class="app-btn" target="_blank"
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-file-pdf me-2"></i>Télécharger PDF
                </a>
                @if(auth()->user()->hasPermission('banques.edit'))
                <a href="{{ route('banques.edit', $banque) }}" class="app-btn"
                   style="background: var(--primary-light); color: var(--white); width: 200px;">
                    <i class="fas fa-edit me-2"></i>Modifier
                </a>
                @endif
            </div>
        </div>
    </div>

    <div class="app-card app-hover-shadow" id="printable-content">
        <div class="app-card-body">
            <div class="row">
                <div class="col-md-12 app-text-center app-mb-4">
                    <h3 class="app-fw-bold">COMPTE BANCAIRE</h3>
                    <h4 class="app-fw-medium">{{ $banque->nom }}</h4>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="app-card app-mb-4">
                        <div class="app-card-header">
                            <h3 class="app-card-title">
                                <i class="fas fa-info-circle me-2"></i>Identification
                            </h3>
                        </div>
                        <div class="app-card-body app-table-responsive">
                            <table class="app-table">
                                <tr>
                                    <th style="width: 40%;">Nom</th>
                                    <td>{{ $banque->nom }}</td>
                                </tr>
                                <tr>
                                    <th>Solde initial</th>
                                    <td>{{ number_format((float) $banque->solde_initial, 0, ',', ' ') }} FCFA</td>
                                </tr>
                                <tr>
                                    <th>Domiciliation</th>
                                    <td>{{ $banque->domiciliation ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Téléphone</th>
                                    <td>{{ $banque->telephone ?: '—' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="app-card app-mb-4">
                        <div class="app-card-header">
                            <h3 class="app-card-title">
                                <i class="fas fa-university me-2"></i>Coordonnées bancaires
                            </h3>
                        </div>
                        <div class="app-card-body app-table-responsive">
                            <table class="app-table">
                                <tr>
                                    <th style="width: 40%;">Code banque</th>
                                    <td>{{ $banque->code_banque ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Code guichet</th>
                                    <td>{{ $banque->code_guichet ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Numéro de compte</th>
                                    <td>{{ $banque->numero_compte ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Clé RIB</th>
                                    <td>{{ $banque->cle_rib ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>IBAN</th>
                                    <td>{{ $banque->iban ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Code SWIFT</th>
                                    <td>{{ $banque->code_swift ?: '—' }}</td>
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
