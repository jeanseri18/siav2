@extends('layouts.app')

@section('title', 'Modifier — '.$guide->titre)
@section('page-title', 'Modifier l’article')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('guides.index') }}">Guides</a></li>
<li class="breadcrumb-item"><a href="{{ route('guides.show', $guide) }}">{{ \Illuminate\Support\Str::limit($guide->titre, 40) }}</a></li>
<li class="breadcrumb-item active">Modifier</li>
@endsection

@section('content')
<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title"><i class="fas fa-edit me-2"></i>Modifier l’article</h2>
            <div class="app-card-actions">
                <a href="{{ route('guides.show', $guide) }}" class="app-btn app-btn-secondary">Voir</a>
            </div>
        </div>
        <div class="app-card-body">
            @include('guides.partials.form', ['guide' => $guide])
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('partials.tinymce-guide')
@endpush
