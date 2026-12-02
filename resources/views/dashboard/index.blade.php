@extends('layouts.app')

@section('content')
@if(auth()->user()->hasPermission('statistiques.index'))
{{-- Redirection / contenu legacy : le tableau de bord actif est statistiques.index --}}
<div class="container py-4">
    <p class="text-muted mb-3">BU sélectionnée : {{ session('selected_bu') }}</p>
    <a href="{{ route('statistiques.index') }}" class="app-btn app-btn-primary">
        <i class="fas fa-tachometer-alt me-1"></i> Ouvrir le tableau de bord
    </a>
</div>
@endif
@endsection
