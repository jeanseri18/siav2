{{-- Page Create - Ajouter un Document --}}
@extends('layouts.app')

@section('title', 'Ajouter un Document')
@section('page-title', 'Ajouter un Document')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('documents.index') }}">Documents</a></li>
<li class="breadcrumb-item active">Ajouter</li>
@endsection

@section('content')
@include('sublayouts.projetdetail')

<div class="container app-fade-in">
    <div class="row justify-content-left">
        <div class="col-md-8">
            <div class="app-card app-hover-shadow" style="background: var(--gray-100);">
                <div class="app-card-header">
                    <h2 class="app-card-title" style="color: var(--primary);">
                        <i class="fas fa-file me-2"></i>Ajouter un Document
                    </h2>
                </div>
                
                <div class="app-card-body">
                    @if ($errors->any())
                    <div class="app-alert app-alert-danger">
                        <div class="app-alert-icon">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <div class="app-alert-content">
                            <div class="app-alert-text">
                                @foreach ($errors->all() as $error)
                                    {{ $error }}<br>
                                @endforeach
                            </div>
                        </div>
                        <button type="button" class="app-alert-close" onclick="this.parentElement.style.display='none';">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    @endif

                    @if (! session('projet_id') && empty($contrat?->id_projet))
                    <div class="app-alert app-alert-warning">
                        <div class="app-alert-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="app-alert-content">
                            <div class="app-alert-text">
                                Aucun projet n'est ouvert. Sélectionnez d'abord un projet, sinon le document ne pourra pas être rattaché.
                            </div>
                        </div>
                    </div>
                    @endif

                    <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data" class="app-form">
                        @csrf
                        @if(! empty($contrat))
                        <input type="hidden" name="id_contrat" value="{{ $contrat->id }}">
                        <input type="hidden" name="id_projet" value="{{ $contrat->id_projet }}">
                        @elseif(session('projet_id'))
                        <input type="hidden" name="id_projet" value="{{ session('projet_id') }}">
                        @endif
                        
                        <div class="app-form-group">
                            <label for="nom" class="app-form-label">
                                <i class="fas fa-tag me-2"></i>Nom
                            </label>
                            <input type="text" name="nom" class="app-form-control" value="{{ old('nom') }}" required>
                            <div class="app-form-text">Nom du document</div>
                        </div>
                        
                        <div class="app-form-group">
                            <label for="fichier" class="app-form-label">
                                <i class="fas fa-file-upload me-2"></i>Fichier
                            </label>
                            <input type="file" name="fichier" class="app-form-control" required
                                   accept=".pdf,.doc,.docx,.xls,.xlsx,.xlx,.csv,.txt,.png,.jpg,.jpeg,.webp,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                            <div class="app-form-text">PDF, Word, Excel (.xls / .xlsx), CSV, TXT ou image — 20 Mo maximum.</div>
                        </div>
                        
                        <div class="app-card-footer">
                            <a href="{{ ! empty($contrat) ? route('document_contrat.index') : route('documents.index') }}" class="app-btn app-btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Annuler
                            </a>
                            <button type="submit" class="app-btn app-btn-primary">
                                <i class="fas fa-save me-2"></i>Ajouter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection