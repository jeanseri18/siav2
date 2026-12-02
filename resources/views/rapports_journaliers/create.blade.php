@extends('layouts.app')

@section('content')
@include('sublayouts.projetdetail')
<div class="container-fluid">
    <div class="card mb-3 border-0 shadow-sm" style="background:linear-gradient(135deg,#f8fafc,#eef2ff);">
        <div class="card-body py-3">
            <h5 class="mb-2"><i class="fas fa-route me-2 text-primary"></i>Process de création d’un rapport journalier</h5>
            <ol class="mb-0 small ps-3" style="columns:2; column-gap:2rem;">
                <li class="mb-1"><strong>Projet actif</strong> — le rapport est rattaché au projet sélectionné ({{ $projet->nom }}).</li>
                <li class="mb-1"><strong>Identité</strong> — date, conducteur, chef chantier, statut (brouillon recommandé).</li>
                <li class="mb-1"><strong>Sections métier</strong> — renseigner uniquement ce qui s’est passé : Réunion, Réception, Climat, Arrêt, Incident, Travaux réalisés, Visiteurs.</li>
                <li class="mb-1"><strong>Lignes multiples</strong> — chaque section permet d’ajouter plusieurs lignes (contrats / corps de métier / visiteurs).</li>
                <li class="mb-1"><strong>Enregistrer</strong> — brouillon puis Soumis / Validé selon le workflow.</li>
                <li class="mb-1"><strong>Synthèse hebdo</strong> — les RJ de la semaine alimentent automatiquement le rapport hebdomadaire.</li>
            </ol>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Nouveau rapport journalier</h3>
            <a href="{{ route('rapports.index', ['tab' => 'journaliers']) }}" class="btn btn-secondary">Retour</a>
        </div>
        <form action="{{ route('rapports-journaliers.store') }}" method="POST">
            @csrf
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif
                @include('rapports_journaliers.partials.form', [
                    'rapport' => null,
                    'contrats' => $contrats,
                    'corpsMetiers' => $corpsMetiers,
                    'conducteurAuto' => $conducteurAuto,
                    'chefsChantier' => $chefsChantier,
                    'creePar' => $creePar,
                ])
            </div>
            <div class="card-footer d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer le rapport</button>
                <a href="{{ route('rapports.index', ['tab' => 'journaliers']) }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection
