@extends('layouts.app')

@section('content')
@include('sublayouts.projetdetail')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Rapports journaliers — {{ $projet->nom }}</h3>
            <a href="{{ route('rapports-journaliers.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Nouveau rapport
            </a>
        </div>
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Conducteur</th>
                            <th>Chef chantier</th>
                            <th>Climat</th>
                            <th>Statut</th>
                            <th style="width:160px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rapports as $rapport)
                            <tr>
                                <td>{{ $rapport->date_rapport?->format('d/m/Y') }}</td>
                                <td>{{ $rapport->conducteur_travaux ?: '—' }}</td>
                                <td>{{ $rapport->chef_chantier ?: '—' }}</td>
                                <td>{{ is_array($rapport->conditions_climatiques) ? implode(', ', $rapport->conditions_climatiques) : '—' }}</td>
                                <td>
                                    @php
                                        $cls = match($rapport->statut) {
                                            'valide' => 'success',
                                            'soumis' => 'info',
                                            default => 'secondary',
                                        };
                                    @endphp
                                    <span class="badge bg-{{ $cls }}">{{ ucfirst($rapport->statut) }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('rapports-journaliers.show', $rapport) }}" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                                    <a href="{{ route('rapports-journaliers.edit', $rapport) }}" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                                    <form action="{{ route('rapports-journaliers.destroy', $rapport) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer ce rapport ?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">Aucun rapport journalier pour ce projet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $rapports->links() }}
        </div>
    </div>
</div>
@endsection
