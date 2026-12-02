{{-- Page Index - Liste des Configurations --}}
@extends('layouts.app')

@section('title', 'Gestion des Configurations')
@section('page-title', 'Gestion des Configurations')

@section('breadcrumb')
<li class="breadcrumb-item active">Configurations</li>
@endsection

@section('content')

<div class="container app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-cogs me-2"></i>Liste des Configurations
            </h2>
            <div class="app-card-actions">
                @if(auth()->user()->hasPermission('config-global.export.pdf'))
                <x-export-pdf-button :route="route('liste.export.pdf', 'config_global')" />
                @endif
                @if(auth()->user()->hasPermission('config-global.create'))
                <a href="{{ route('config-global.create') }}" class="app-btn app-btn-primary app-btn-icon">
                    <i class="fas fa-plus"></i> Ajouter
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
                                <th>Nom entreprise</th>
                                <th>Localisation</th>
                                <th>Téléphone</th>
                                <th>Email</th>
                                <th>RCCM</th>
                                <th>Logo</th>
                                <th>Business Unit</th>
                                <th style="width: 150px;">Actions</th>
                            </tr>
                        </thead>
                <tbody>
                    @foreach ($configs as $config)
                        <tr>
                            <td>{{ $config->nom_entreprise ?? 'N/A' }}</td>
                            <td>{{ $config->localisation ?? 'N/A' }}</td>
                            <td>
                                @if($config->tel1 || $config->tel2)
                                    {{ $config->tel1 }}{{ $config->tel1 && $config->tel2 ? ' / ' : '' }}{{ $config->tel2 }}
                                @else
                                    <span class="app-badge app-badge-light">N/A</span>
                                @endif
                            </td>
                            <td>
                                @if($config->email)
                                    <a href="mailto:{{ $config->email }}">{{ $config->email }}</a>
                                @else
                                    <span class="app-badge app-badge-light">N/A</span>
                                @endif
                            </td>
                            <td>{{ $config->rccm ?? 'N/A' }}</td>
                            <td>
                                @if ($config->logo)
                                    <img src="{{ \App\Support\PdfBranding::logoPublicUrl($config->logo) }}" width="50" alt="Logo" class="img-fluid" style="border-radius: var(--border-radius-sm);">
                                @else
                                    <span class="app-badge app-badge-light">Aucun logo</span>
                                @endif
                            </td>
                            <td>
                                <div class="app-d-flex app-align-items-center app-gap-2">
                                    <div class="item-icon">
                                        <i class="fas fa-building text-primary"></i>
                                    </div>
                                    <span>{{ $config->businessUnit->nom ?? 'N/A' }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button class="app-btn app-btn-secondary app-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="{{ route('config-global.edit', $config) }}">
                                                <i class="fas fa-edit me-2"></i>Modifier
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        @if(auth()->user()->hasPermission('config-global.destroy'))
                                    <li>
                                            <form action="{{ route('config-global.destroy', $config) }}" method="POST" class="delete-form">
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
            
            if (confirm('Êtes-vous sûr de vouloir supprimer cette configuration ?')) {
                $(this).closest('form').submit();
            }
        });
    });
</script>
@endpush
@endsection