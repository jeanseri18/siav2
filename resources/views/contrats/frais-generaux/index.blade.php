@extends('layouts.app')

@section('content')
@include('sublayouts.contrat')

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h3 class="card-title mb-0">Frais Généraux du Contrat - {{ $contrat->nom_contrat }}</h3>
                    <div class="card-tools">
                        @if(auth()->user()->hasPermission('frais-chantier.create') || auth()->user()->hasPermission('contrats.frais-generaux.store'))
                        <form action="{{ route('contrats.frais-generaux.store', $contrat) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-plus"></i> Créer document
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

                    @if($fraisGenerauxParents->isEmpty())
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Aucun frais général trouvé pour ce contrat.
                        </div>
                    @else
                        @php
                            $totalFgPrev = $previsionnels->sum('montant_total');
                            $totalFgReal = $realises->sum('montant_total');
                        @endphp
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
                                    @foreach($previsionnels as $parent)
                                        @include('contrats.partials.document-parent-row', [
                                            'parent' => $parent,
                                            'contrat' => $contrat,
                                            'showRoute' => 'contrats.frais-generaux.parent.show',
                                            'soumettreRoute' => 'contrats.frais-generaux.soumettre',
                                            'approuverRoute' => 'contrats.frais-generaux.approuver',
                                            'rejeterRoute' => 'contrats.frais-generaux.rejeter',
                                            'destroyRoute' => 'contrats.frais-generaux.destroy',
                                            'badgeClass' => 'bg-info',
                                        ])
                                    @endforeach

                                    <tr class="table-info fw-bold">
                                        <td colspan="3" class="text-end">Total prévisionnel :</td>
                                        <td colspan="3">{{ number_format($totalFgPrev, 2, ',', ' ') }} F CFA</td>
                                    </tr>

                                    @forelse($realises as $parent)
                                        @include('contrats.partials.document-parent-row', [
                                            'parent' => $parent,
                                            'contrat' => $contrat,
                                            'showRoute' => 'contrats.frais-generaux.parent.show',
                                            'soumettreRoute' => 'contrats.frais-generaux.soumettre',
                                            'approuverRoute' => 'contrats.frais-generaux.approuver',
                                            'rejeterRoute' => 'contrats.frais-generaux.rejeter',
                                            'destroyRoute' => 'contrats.frais-generaux.destroy',
                                            'badgeClass' => 'bg-success',
                                        ])
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-muted text-center">Aucun document réalisé.</td>
                                        </tr>
                                    @endforelse

                                    <tr class="table-success fw-bold">
                                        <td colspan="3" class="text-end">Total réalisé :</td>
                                        <td colspan="3">{{ number_format($totalFgReal, 2, ',', ' ') }} F CFA</td>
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
