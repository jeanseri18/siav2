@extends('layouts.app')

@section('content')
@include('sublayouts.contrat')
<div class="container-fluid mt-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Jours fériés — {{ $annee }}</h3>
            <a href="{{ route('planning.index') }}" class="btn btn-secondary btn-sm">Retour au planning</a>
        </div>
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="GET" class="row g-2 mb-4">
                <div class="col-auto">
                    <select name="annee" class="form-select" onchange="this.form.submit()">
                        @foreach($annees as $a)
                            <option value="{{ $a }}" {{ (int)$a === (int)$annee ? 'selected' : '' }}>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <form action="{{ route('jours-feries.store') }}" method="POST" class="row g-2 mb-4">
                @csrf
                <div class="col-md-4">
                    <input type="date" name="date" class="form-control" required>
                </div>
                <div class="col-md-5">
                    <input type="text" name="libelle" class="form-control" placeholder="Libellé" required>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-primary w-100"><i class="fas fa-plus"></i> Ajouter</button>
                </div>
            </form>

            <table class="table table-bordered">
                <thead>
                    <tr><th>Date</th><th>Libellé</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($jours as $jour)
                        <tr>
                            <td>{{ $jour->date->format('d/m/Y') }}</td>
                            <td>{{ $jour->libelle }}</td>
                            <td class="text-center">
                                <form action="{{ route('jours-feries.destroy', $jour) }}" method="POST" onsubmit="return confirm('Supprimer ?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted">Aucun jour férié pour {{ $annee }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
