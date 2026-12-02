@extends('layouts.app')

@section('title', 'Guides utilisateurs')
@section('page-title', 'Guides utilisateurs')

@section('breadcrumb')
<li class="breadcrumb-item active">Guides</li>
@endsection

@section('content')
<div class="app-fade-in guides-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="guides-page__title mb-1">
                <i class="fas fa-book-open me-2"></i>Guides d’utilisation
            </h2>
            <p class="text-muted mb-0">Documentation et tutoriels du système</p>
        </div>
        @if(auth()->user()->role === 'admin')
        <a href="{{ route('guides.create') }}" class="app-btn app-btn-primary">
            <i class="fas fa-plus me-1"></i> Nouvel article
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($guides->isEmpty())
        <div class="app-card">
            <div class="app-card-body text-center py-5">
                <i class="fas fa-book fa-3x text-muted mb-3"></i>
                <h4 class="text-muted">Aucun guide pour le moment</h4>
                @if(auth()->user()->role === 'admin')
                    <p class="text-muted mb-3">Créez le premier article d’aide pour les utilisateurs.</p>
                    <a href="{{ route('guides.create') }}" class="app-btn app-btn-primary">
                        <i class="fas fa-pen me-1"></i> Rédiger un article
                    </a>
                @endif
            </div>
        </div>
    @else
        {{-- 3 cartes par ligne (md+) : image + titre + résumé --}}
        <div class="row row-cols-1 row-cols-md-3 g-4 guides-grid">
            @foreach($guides as $guide)
                @php
                    $resume = $guide->extrait
                        ?: \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($guide->contenu))), 120);
                    $cover = $guide->image_couverture_url;
                    if (! $cover && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $guide->contenu_affiche, $m)) {
                        $cover = $m[1];
                    }
                @endphp
                <div class="col">
                    <a href="{{ route('guides.show', $guide) }}" class="guide-card-link text-decoration-none">
                        <article class="guide-card h-100">
                            <div class="guide-card__image">
                                @if($cover)
                                    <img src="{{ $cover }}" alt="{{ $guide->titre }}" loading="lazy">
                                @else
                                    <div class="guide-card__placeholder">
                                        <i class="fas fa-image"></i>
                                    </div>
                                @endif
                                @if($isAdmin && ! $guide->publie)
                                    <span class="guide-card__badge">Brouillon</span>
                                @endif
                            </div>
                            <div class="guide-card__body">
                                <h3 class="guide-card__title">{{ $guide->titre }}</h3>
                                <p class="guide-card__resume">{{ $resume }}</p>
                                <span class="guide-card__cta">
                                    Lire le guide <i class="fas fa-arrow-right ms-1"></i>
                                </span>
                            </div>
                        </article>
                    </a>
                    @if($isAdmin)
                        <div class="guide-card__admin d-flex gap-2 mt-2">
                            <a href="{{ route('guides.edit', $guide) }}" class="btn btn-sm btn-outline-secondary flex-fill">
                                <i class="fas fa-edit"></i> Modifier
                            </a>
                            <form action="{{ route('guides.destroy', $guide) }}" method="POST" class="flex-fill"
                                  onsubmit="return confirm('Supprimer cet article ?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $guides->links() }}
        </div>
    @endif
</div>

<style>
.guides-page__title {
    color: #033d71;
    font-weight: 700;
}

.guides-grid .col {
    display: flex;
    flex-direction: column;
}

.guide-card-link {
    color: inherit;
    flex: 1;
    display: flex;
}

.guide-card {
    width: 100%;
    background: #fff;
    border: 1px solid #e6edf5;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 4px 14px rgba(3, 61, 113, 0.06);
    transition: transform .2s ease, box-shadow .2s ease;
    display: flex;
    flex-direction: column;
}

.guide-card-link:hover .guide-card {
    transform: translateY(-4px);
    box-shadow: 0 14px 28px rgba(3, 61, 113, 0.12);
}

.guide-card__image {
    position: relative;
    height: 190px;
    background: #eef3f8;
    overflow: hidden;
}

.guide-card__image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.guide-card__placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #033d71;
    opacity: .28;
    font-size: 2.75rem;
}

.guide-card__badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #6c757d;
    color: #fff;
    font-size: .72rem;
    font-weight: 600;
    padding: .25rem .55rem;
    border-radius: 999px;
}

.guide-card__body {
    padding: 1rem 1.1rem 1.15rem;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.guide-card__title {
    font-size: 1.05rem;
    font-weight: 700;
    color: #033d71;
    margin: 0 0 .5rem;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.guide-card__resume {
    color: #64748b;
    font-size: .9rem;
    line-height: 1.5;
    margin: 0 0 1rem;
    flex: 1;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.guide-card__cta {
    font-size: .85rem;
    font-weight: 600;
    color: #033d71;
}

.guide-card-link:hover .guide-card__cta {
    text-decoration: underline;
}

@media (max-width: 767.98px) {
    .guide-card__image { height: 170px; }
}
</style>
@endsection
