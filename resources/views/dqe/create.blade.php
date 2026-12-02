@extends('layouts.app')

@section('content')
@include('sublayouts.contrat')

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2>Nouveau DQE</h2>
            <h4>Contrat : {{ $contrat->nom_contrat }}</h4>
        </div>
        <div class="col-md-6 text-end">
            <a href="{{ route('dqe.index', $contrat->id) }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour à la liste
            </a>
        </div>
    </div>

    @if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form action="{{ route('dqe.store', $contrat->id) }}" method="POST">
                @csrf
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="reference">Référence</label>
                            <div class="form-control-plaintext bg-light p-2 border rounded">
                                <strong>DQE_{{ now()->format('YmdHis') }}</strong>
                                <small class="text-muted d-block">Référence générée automatiquement</small>
                            </div>
                        </div>
                    </div>
                </div>




                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="coef_eloignement">Coefficient d'éloignement (%)</label>
                            @if($contrat->coef_eloignement !== null && $contrat->coef_eloignement !== '')
                                <input type="text" class="form-control" value="{{ rtrim(rtrim(number_format((float) $contrat->coef_eloignement, 2, ',', ' '), '0'), ',') }} % — défini sur le contrat" readonly>
                            @else
                                <input type="number" step="0.01" min="0" max="100" class="form-control @error('coef_eloignement') is-invalid @enderror" id="coef_eloignement" name="coef_eloignement" value="{{ old('coef_eloignement') }}" placeholder="Ex. 2 pour 2 %">
                                <small class="text-muted">Le contrat n'a pas de coefficient. Il sera appliqué au montant TTC du récapitulatif.</small>
                                @error('coef_eloignement')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Notes optionnelles sur le DQE">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12 d-flex justify-content-between">
                        <a href="{{ route('dqe.index', $contrat->id) }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Créer le DQE
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
