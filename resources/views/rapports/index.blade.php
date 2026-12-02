@extends('layouts.app')

@section('content')
@include('sublayouts.projetdetail')
<div class="container-fluid">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title mb-0">Rapports — {{ $projet->nom }}</h3>
        </div>
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <ul class="nav nav-tabs mb-0 border-bottom-0" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'journaliers' ? 'active' : '' }}"
                           href="{{ route('rapports.index', ['tab' => 'journaliers']) }}">
                            Rapports journaliers
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'hebdomadaires' ? 'active' : '' }}"
                           href="{{ route('rapports.index', ['tab' => 'hebdomadaires']) }}">
                            Rapports hebdomadaires
                        </a>
                    </li>
                </ul>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('rapports-journaliers.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Nouveau rapport journalier
                    </a>
                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalGenererHebdo">
                        <i class="fas fa-file-alt"></i> Générer rapport hebdomadaire
                    </button>
                </div>
            </div>

            @if($tab === 'journaliers')
                @include('rapports.partials.journaliers', ['projet' => $projet, 'rapports' => $rapportsJournaliers])
            @else
                @include('rapports.partials.hebdomadaires', ['projet' => $projet, 'rapports' => $rapportsHebdomadaires])
            @endif
        </div>
    </div>
</div>

<div class="modal fade" id="modalGenererHebdo" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('rapports-hebdomadaires.generer') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Générer un rapport hebdomadaire</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">Renseignez la période du rapport, puis validez pour créer la ligne (statut <strong>En cours</strong>).</p>
                    <div class="mb-3">
                        <label class="form-label">Date de début <span class="text-danger">*</span></label>
                        <input type="date" name="date_debut" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date de fin <span class="text-danger">*</span></label>
                        <input type="date" name="date_fin" class="form-control" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Conducteur des travaux</label>
                        <input type="text" name="conducteur_travaux" class="form-control" placeholder="Optionnel (sinon repris des RJ)">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">OK — Générer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
