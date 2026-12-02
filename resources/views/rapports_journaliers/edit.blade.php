@extends('layouts.app')

@section('content')
@include('sublayouts.projetdetail')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Modifier le rapport du {{ $rapport->date_rapport?->format('d/m/Y') }}</h3>
            <a href="{{ route('rapports-journaliers.show', $rapport) }}" class="btn btn-secondary">Retour</a>
        </div>
        <form action="{{ route('rapports-journaliers.update', $rapport) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif
                @include('rapports_journaliers.partials.form', [
                    'rapport' => $rapport,
                    'contrats' => $contrats,
                    'corpsMetiers' => $corpsMetiers,
                    'conducteurAuto' => $conducteurAuto,
                    'chefsChantier' => $chefsChantier,
                    'creePar' => $creePar,
                ])
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Mettre à jour</button>
            </div>
        </form>
    </div>
</div>
@endsection
