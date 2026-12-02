@extends('layouts.app')

@section('title', 'Nouvel article — Guides')
@section('page-title', 'Nouvel article')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('guides.index') }}">Guides</a></li>
<li class="breadcrumb-item active">Créer</li>
@endsection

@section('content')
<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title"><i class="fas fa-pen me-2"></i>Rédiger un guide</h2>
            <div class="app-card-actions">
                <a href="{{ route('guides.index') }}" class="app-btn app-btn-secondary">Retour</a>
            </div>
        </div>
        <div class="app-card-body">
            @include('guides.partials.form', ['guide' => null])
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('partials.tinymce-guide')
@endpush
