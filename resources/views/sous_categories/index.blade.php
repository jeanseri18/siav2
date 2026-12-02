@extends('layouts.app')

@section('title', isset($categorie) && $categorie ? 'Sous-catégories — '.$categorie->nom : 'Liste des Sous-Catégories')
@section('page-title', isset($categorie) && $categorie ? 'Sous-catégories — '.$categorie->nom : 'Liste des Sous-Catégories')

@section('breadcrumb')
@if(isset($categorie) && $categorie)
<li class="breadcrumb-item"><a href="{{ route('categories.index') }}">Catégories</a></li>
<li class="breadcrumb-item active">{{ $categorie->nom }}</li>
@else
<li class="breadcrumb-item active">Sous-Catégories</li>
@endif
@endsection

@section('content')

<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-sitemap me-2"></i>
                @if(isset($categorie) && $categorie)
                    Sous-catégories de « {{ $categorie->nom }} »
                @else
                    Liste des Sous-Catégories
                @endif
            </h2>
            <div class="app-card-actions">
                @if(isset($categorie) && $categorie)
                <a href="{{ route('categories.index') }}" class="app-btn app-btn-outline-secondary app-btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Retour aux catégories
                </a>
                @endif
                <x-export-pdf-button :route="route('liste.export.pdf', 'sous_categories')" />
                 @if(auth()->user()->hasPermission('sous_categories.create'))
                <a href="{{ route('sous_categories.create', isset($categorie) && $categorie ? ['categorie_id' => $categorie->id] : []) }}" class="app-btn app-btn-primary app-btn-icon">
                    <i class="fas fa-plus"></i> Ajouter une sous-catégorie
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
            <table id="Table" class="app-table display">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sousCategories as $sousCategorie)
                    <tr>
                        <td>{{ $sousCategorie->id }}</td>
                        <td>
                            <div class="app-d-flex app-align-items-center app-gap-2">
                                <div class="item-icon">
                                    <i class="fas fa-sitemap text-primary"></i>
                                </div>
                                <span>{{ $sousCategorie->nom }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="app-badge app-badge-info app-badge-pill">
                                <i class="fas fa-layer-group me-1"></i> {{ $sousCategorie->categorie->nom }}
                            </span>
                        </td>
                        <td>
                            <div class="dropdown">
                                <button class="app-btn app-btn-secondary app-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    @if(auth()->user()->hasPermission('sous_categories.edit') || auth()->user()->hasPermission('sous_categories.update'))
                                    <li>
                                        <a class="dropdown-item" href="{{ route('sous_categories.edit', $sousCategorie->id) }}">
                                            <i class="fas fa-edit me-2"></i>Modifier
                                        </a>
                                    </li>
                                    @endif
                                    @if(auth()->user()->hasPermission('sous_categories.destroy'))
                                    <li>
                                        <form action="{{ route('sous_categories.destroy', $sousCategorie->id) }}" method="POST" class="delete-form">
                                            @csrf
                                            @method('DELETE')
                                            @if(isset($categorie) && $categorie)
                                            <input type="hidden" name="categorie_id" value="{{ $categorie->id }}">
                                            @endif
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

@push('styles')
<link href="https://cdn.datatables.net/v/bs5/jq-3.7.0/jszip-3.10.1/dt-2.1.8/b-3.2.0/b-colvis-3.2.0/b-html5-3.2.0/b-print-3.2.0/r-3.0.3/datatables.min.css" rel="stylesheet">
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/v/bs5/jq-3.7.0/jszip-3.10.1/dt-2.1.8/b-3.2.0/b-colvis-3.2.0/b-html5-3.2.0/b-print-3.2.0/r-3.0.3/datatables.min.js"></script>
<script>
    $(document).ready(function () {
        // Configuration DataTable
        $('#Table').DataTable({
            responsive: true,
            dom: '<"dt-header"Bf>rt<"dt-footer"ip>',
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
            
            if (confirm('Êtes-vous sûr de vouloir supprimer cette sous-catégorie ?')) {
                $(this).closest('form').submit();
            }
        });
    });
</script>
@endpush
@endsection