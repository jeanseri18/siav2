@extends('layouts.app')

@section('title', $guide->titre)
@section('page-title', $guide->titre)

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('guides.index') }}">Guides</a></li>
<li class="breadcrumb-item active">{{ \Illuminate\Support\Str::limit($guide->titre, 50) }}</li>
@endsection

@section('content')
<article class="app-fade-in guide-article">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <a href="{{ route('guides.index') }}" class="app-btn app-btn-secondary app-btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Tous les guides
        </a>
        @if(auth()->user()->role === 'admin')
            <div class="d-flex gap-2">
                <a href="{{ route('guides.edit', $guide) }}" class="app-btn app-btn-primary app-btn-sm">
                    <i class="fas fa-edit me-1"></i> Modifier
                </a>
                <form action="{{ route('guides.destroy', $guide) }}" method="POST"
                      onsubmit="return confirm('Supprimer cet article ?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="app-btn app-btn-secondary app-btn-sm text-danger">
                        <i class="fas fa-trash me-1"></i> Supprimer
                    </button>
                </form>
            </div>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <header class="guide-article__header mb-4">
        @unless($guide->publie)
            <span class="badge bg-secondary mb-2">Brouillon</span>
        @endunless
        <h1 class="guide-article__title">{{ $guide->titre }}</h1>
        <p class="text-muted mb-0">
            {{ optional($guide->publie_at ?? $guide->created_at)->format('d/m/Y à H:i') }}
            @if($guide->auteur)
                · Par {{ $guide->auteur->prenom }} {{ $guide->auteur->nom }}
            @endif
        </p>
    </header>

    @if($guide->image_couverture_url)
        <figure class="guide-article__cover mb-4">
            <img src="{{ $guide->image_couverture_url }}" alt="{{ $guide->titre }}">
        </figure>
    @endif

    <div class="app-card">
        <div class="app-card-body guide-article__content">
            {!! $guide->contenu_affiche !!}
        </div>
    </div>
</article>

<style>
.guide-article__title {
    color: #033d71;
    font-weight: 700;
    font-size: clamp(1.6rem, 2.5vw, 2.2rem);
    margin-bottom: .5rem;
}
.guide-article__cover img {
    width: 100%;
    max-height: 420px;
    object-fit: cover;
    border-radius: 14px;
}
.guide-article__content {
    font-size: 1.05rem;
    line-height: 1.75;
    color: #1f2937;
}
.guide-article__content img {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    margin: 1rem 0;
}
.guide-article__content h1,
.guide-article__content h2,
.guide-article__content h3 {
    color: #033d71;
    margin-top: 1.5rem;
}
.guide-article__content ul,
.guide-article__content ol {
    padding-left: 1.25rem;
}
.guide-article__content table {
    width: 100%;
    border-collapse: collapse;
    margin: 1rem 0;
}
.guide-article__content table td,
.guide-article__content table th {
    border: 1px solid #dee2e6;
    padding: .5rem .75rem;
}
</style>
@endsection
