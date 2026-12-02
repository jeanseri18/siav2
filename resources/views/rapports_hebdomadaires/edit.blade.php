@extends('layouts.app')

@section('content')
@include('sublayouts.projetdetail')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Modifier rapport hebdomadaire #{{ $rapport->id }}</h3>
            <a href="{{ route('rapports-hebdomadaires.show', $rapport) }}" class="btn btn-secondary">Retour</a>
        </div>
        <form action="{{ route('rapports-hebdomadaires.update', $rapport) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Date début</label>
                        <input type="date" name="date_debut" class="form-control" value="{{ old('date_debut', $rapport->date_debut?->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Date fin</label>
                        <input type="date" name="date_fin" class="form-control" value="{{ old('date_fin', $rapport->date_fin?->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Conducteur des travaux</label>
                        <input type="text" name="conducteur_travaux" class="form-control" value="{{ old('conducteur_travaux', $rapport->conducteur_travaux) }}">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Commentaire</label>
                        <textarea name="commentaire" class="form-control" rows="3">{{ old('commentaire', $rapport->commentaire) }}</textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="regenerer_synthese" value="1" id="regenerer_synthese" checked>
                            <label class="form-check-label" for="regenerer_synthese">
                                Régénérer la synthèse à partir des rapports journaliers de la période
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
@endsection
