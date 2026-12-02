@extends('layouts.app')

@section('content')
@include('sublayouts.contrat')

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Déboursés secs - {{ $dqe->code }}</h3>
                    <div class="card-tools">
                        @if(auth()->user()->hasPermission('dqe.edit') || auth()->user()->hasPermission('dqe.index') || auth()->user()->hasPermission('contrats.debourse-sec.index'))
                        <a href="{{ route('dqe.edit', $dqe) }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Retour au DQE
                        </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Rubrique</th>
                                    <th>Désignation</th>
                                    <th>Unité</th>
                                    <th>Quantité</th>
                                    <th>Matériaux</th>
                                    <th>Main d'œuvre</th>
                                    <th>Matériel</th>
                                    <th>P.U. HT</th>
                                    <th>Montant HT</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($debourseSecs as $debourseSec)
                                <tr>
                                    <td>{{ $debourseSec->rubrique->code ?? '-' }}</td>
                                    <td>{{ $debourseSec->designation }}</td>
                                    <td>{{ $debourseSec->unite }}</td>
                                    <td>{{ number_format($debourseSec->quantite, 2, ',', ' ') }}</td>
                                    <td>{{ number_format($debourseSec->materiaux, 2, ',', ' ') }}</td>
                                    <td>{{ number_format($debourseSec->main_oeuvre, 2, ',', ' ') }}</td>
                                    <td>{{ number_format($debourseSec->materiel, 2, ',', ' ') }}</td>
                                    <td>{{ number_format($debourseSec->pu_ht, 2, ',', ' ') }}</td>
                                    <td>{{ number_format($debourseSec->montant_ht, 2, ',', ' ') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection