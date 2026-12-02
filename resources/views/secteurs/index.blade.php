@extends('layouts.app')

@section('title', 'Liste des Secteurs')
@section('page-title', 'Liste des Secteurs')

@section('breadcrumb')
<li class="breadcrumb-item active">Secteurs</li>
@endsection

@section('content')
@include('partials.datatables-bs5-assets')

<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-map-marker-alt me-2"></i>Liste des Secteurs
            </h2>
            <div class="app-card-actions">
                @if(auth()->user()->hasPermission('secteurs.export.pdf'))
                <x-export-pdf-button :route="route('liste.export.pdf', 'secteurs')" />
                @endif
                @if(auth()->user()->hasPermission('secteurs.create'))
                <a href="{{ route('secteurs.create') }}" class="app-btn app-btn-primary app-btn-icon">
                    <i class="fas fa-plus"></i> Ajouter un secteur
                </a>
                @endif
            </div>
        </div>

        @if(session('success'))
        <div class="app-alert app-alert-success">
            <div class="app-alert-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="app-alert-content">
                <div class="app-alert-text">{{ session('success') }}</div>
            </div>
            <button type="button" class="app-alert-close" onclick="this.parentElement.style.display='none';">
                <i class="fas fa-times"></i>
            </button>
        </div>
        @endif

        <div class="app-card-body app-table-responsive">
            <table id="Table" class="app-table">
                <thead>
                    <tr>
                        <th>Nom du secteur</th>
                        <th>Quartier</th>
                        <th>Commune</th>
                        <th>Ville</th>
                        <th style="width: 150px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($secteurs as $secteur)
                    <tr>
                        <td>
                            <div class="app-d-flex app-align-items-center app-gap-2">
                                <div class="item-icon">
                                    <i class="fas fa-map-marker-alt text-primary"></i>
                                </div>
                                <span>{{ $secteur->nom }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="app-d-flex app-align-items-center app-gap-2">
                                <div class="item-icon">
                                    <i class="fas fa-map-marker-alt text-info"></i>
                                </div>
                                <span>{{ $secteur->quartier->nom }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="app-d-flex app-align-items-center app-gap-2">
                                <div class="item-icon">
                                    <i class="fas fa-building text-warning"></i>
                                </div>
                                <span>{{ $secteur->quartier->commune->nom }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="app-d-flex app-align-items-center app-gap-2">
                                <div class="item-icon">
                                    <i class="fas fa-city text-success"></i>
                                </div>
                                <span>{{ $secteur->quartier->commune->ville->nom }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="dropdown">
                                <button class="app-btn app-btn-secondary app-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('secteurs.edit', $secteur->id) }}">
                                            <i class="fas fa-edit me-2"></i>Modifier
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    @if(auth()->user()->hasPermission('secteurs.destroy'))
                                    <li>
                                        <form action="{{ route('secteurs.destroy', $secteur->id) }}" method="POST" class="delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger delete-btn" style="border: none; background: none; width: 100%; text-align: left;">
                                                <i class="fas fa-trash-alt me-2"></i>Supprimer
                                            </button>
                                        </form>
                                    </li>
                                    @endif
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
    $(document).ready(function () {
        $('#Table').DataTable({
            responsive: true,
            dom: '<"dt-header"Bf>rt<"dt-footer"ip>',
            columnDefs: [{ orderable: false, searchable: false, targets: -1 }],
            buttons: [
                {
                    extend: 'collection',
                    text: '<i class="fas fa-file-export"></i> Exporter',
                    buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
                },
                {
                    extend: 'colvis',
                    text: '<i class="fas fa-columns"></i> Colonnes'
                }
            ],
            language: {
                url: "https://cdn.datatables.net/plug-ins/1.13.6/i18n/fr-FR.json"
            }
        });
        
        // Amélioration visuelle des boutons DataTables
        $('.dt-buttons .dt-button').addClass('app-btn app-btn-outline-primary app-btn-sm me-2');
        
        // Confirmation de suppression
        $('.delete-btn').click(function(e) {
            e.preventDefault();
            
            if (confirm('Confirmer la suppression ?')) {
                $(this).closest('form').submit();
            }
        });
    });
</script>
@endpush
@endsection