@extends('layouts.app')

@section('content')
@include('sublayouts.contrat')

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h3 class="card-title mb-0">Frais de Chantier du Contrat - {{ $contrat->nom_contrat }}</h3>
                    <div class="card-tools">
                        @if(auth()->user()->hasPermission('frais-chantier.create') || auth()->user()->hasPermission('contrats.frais-chantier.store'))
                        <form action="{{ route('contrats.frais-chantier.store', $contrat) }}" method="POST" class="d-inline">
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

                    @if($fraisChantierParents->isEmpty())
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Aucun frais de chantier trouvé pour ce contrat.
                        </div>
                    @else
                        @php
                            $totalFcPrev = $previsionnels->sum('montant_total');
                            $totalFcReal = $realises->sum('montant_total');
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
                                            'showRoute' => 'contrats.frais-chantier.parent.show',
                                            'soumettreRoute' => 'contrats.frais-chantier.soumettre',
                                            'approuverRoute' => 'contrats.frais-chantier.approuver',
                                            'rejeterRoute' => 'contrats.frais-chantier.rejeter',
                                            'destroyRoute' => 'contrats.frais-chantier.destroy',
                                            'badgeClass' => 'bg-info',
                                        ])
                                    @endforeach

                                    <tr class="table-info fw-bold">
                                        <td colspan="3" class="text-end">Total prévisionnel :</td>
                                        <td colspan="3">{{ number_format($totalFcPrev, 2, ',', ' ') }} F CFA</td>
                                    </tr>

                                    @forelse($realises as $parent)
                                        @include('contrats.partials.document-parent-row', [
                                            'parent' => $parent,
                                            'contrat' => $contrat,
                                            'showRoute' => 'contrats.frais-chantier.parent.show',
                                            'soumettreRoute' => 'contrats.frais-chantier.soumettre',
                                            'approuverRoute' => 'contrats.frais-chantier.approuver',
                                            'rejeterRoute' => 'contrats.frais-chantier.rejeter',
                                            'destroyRoute' => 'contrats.frais-chantier.destroy',
                                            'badgeClass' => 'bg-success',
                                        ])
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-muted text-center">Aucun document réalisé.</td>
                                        </tr>
                                    @endforelse

                                    <tr class="table-success fw-bold">
                                        <td colspan="3" class="text-end">Total réalisé :</td>
                                        <td colspan="3">{{ number_format($totalFcReal, 2, ',', ' ') }} F CFA</td>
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
