@extends('layouts.app')

@section('title', 'Livraisons')
@section('page-title', 'Livraisons')

@section('content')
@if(auth()->user()->hasPermission('receptions.index') || auth()->user()->hasPermission('receptions.show'))
<div class="container-fluid py-4">
    <div class="alert alert-info mb-3">
        Les livraisons fournisseurs sont gérées via les réceptions.
    </div>
    <a href="{{ route('receptions.index') }}" class="app-btn app-btn-primary">
        <i class="fas fa-truck me-1"></i> Voir les réceptions
    </a>
</div>
@endif
@endsection
