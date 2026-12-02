@extends('layouts.app')

@section('content')
@include('sublayouts.contrat')

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h3 class="card-title mb-0">Déboursés Chantier du Contrat - {{ $contrat->nom_contrat }}</h3>
                    <div class="card-tools">
                        @if(auth()->user()->hasPermission('debourse-chantier.generate') || auth()->user()->hasPermission('debourse-chantier.create') || auth()->user()->hasPermission('contrats.debourse-chantier.store'))
                        <form action="{{ route('contrats.debourse-chantier.store', $contrat) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-plus"></i> Générer
                            </button>
                        </form>
                        @endif
                        <a href="{{ route('contrats.show', $contrat) }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Retour au contrat
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    @if($debourseChantierParents->isEmpty())
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Aucun déboursé chantier trouvé pour ce contrat.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-striped align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Référence</th>
                                        <th>DQE</th>
                                        <th>Montant Total</th>
                                        <th>Statut</th>
                                        <th>Date de création</th>
                                        <th style="min-width: 280px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($debourseChantierParents as $parent)
                                        @include('contrats.partials.document-parent-row', [
                                            'parent' => $parent,
                                            'contrat' => $contrat,
                                            'showRoute' => 'contrats.debourse-chantier.parent.show',
                                            'soumettreRoute' => 'contrats.debourse-chantier.soumettre',
                                            'approuverRoute' => 'contrats.debourse-chantier.approuver',
                                            'rejeterRoute' => 'contrats.debourse-chantier.rejeter',
                                            'deverrouillerRoute' => 'contrats.debourse-chantier.deverrouiller',
                                            'destroyRoute' => 'contrats.debourse-chantier.destroy',
                                            'badgeClass' => 'bg-primary',
                                        ])
                                    @endforeach
                                    <tr class="table-dark fw-bold">
                                        <td colspan="3" class="text-end">Total Général des Déboursés Chantier :</td>
                                        <td colspan="3">{{ number_format($debourseChantierParents->sum('montant_total'), 2, ',', ' ') }} F CFA</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
