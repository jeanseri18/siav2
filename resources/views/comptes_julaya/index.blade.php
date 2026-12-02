@extends('layouts.app')

@section('title', 'Comptes Julaya')
@section('page-title', 'Comptes Julaya')

@section('breadcrumb')
<li class="breadcrumb-item active">Comptes Julaya</li>
@endsection

@section('content')
<div class="app-fade-in">
    <div class="app-card mb-3">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-mobile-alt me-2"></i>Comptes Julaya
            </h2>
        </div>
        <div class="app-card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('comptes_julaya.store') }}" method="POST" class="row g-2 align-items-end mb-4">
                @csrf
                <div class="col-md-6">
                    <label class="form-label" for="nom">Nouveau compte</label>
                    <input type="text" name="nom" id="nom" class="form-control" placeholder="Ex: Projet XYZ" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="ordre">Ordre</label>
                    <input type="number" name="ordre" id="ordre" class="form-control" min="0">
                </div>
                <div class="col-md-2">
                    <div class="form-check mt-4">
                        <input type="hidden" name="actif" value="0">
                        <input class="form-check-input" type="checkbox" name="actif" id="actif" value="1" checked>
                        <label class="form-check-label" for="actif">Actif</label>
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="app-btn app-btn-primary w-100">
                        <i class="fas fa-plus"></i> Ajouter
                    </button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="app-table table">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th style="width:110px;">Ordre</th>
                            <th style="width:120px;">Statut</th>
                            <th style="width:220px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($comptes as $compte)
                            <tr class="julaya-row" data-compte-id="{{ $compte->id }}">
                                <td colspan="4" class="p-2">
                                    <form action="{{ route('comptes_julaya.update', $compte) }}" method="POST" class="row g-2 align-items-center julaya-edit-form">
                                        @csrf
                                        @method('PUT')

                                        <div class="col-md-5">
                                            <span class="julaya-view fw-semibold">{{ $compte->nom }}</span>
                                            <input type="text" name="nom" class="form-control form-control-sm julaya-edit d-none" value="{{ $compte->nom }}" required>
                                        </div>
                                        <div class="col-md-2">
                                            <span class="julaya-view">{{ $compte->ordre }}</span>
                                            <input type="number" name="ordre" class="form-control form-control-sm julaya-edit d-none" value="{{ $compte->ordre }}" min="0">
                                        </div>
                                        <div class="col-md-2">
                                            <span class="julaya-view">
                                                @if($compte->actif)
                                                    <span class="app-badge app-badge-success app-badge-pill">Actif</span>
                                                @else
                                                    <span class="app-badge app-badge-secondary app-badge-pill">Inactif</span>
                                                @endif
                                            </span>
                                            <div class="form-check julaya-edit d-none mb-0">
                                                <input type="hidden" name="actif" value="0">
                                                <input class="form-check-input" type="checkbox" name="actif" value="1" {{ $compte->actif ? 'checked' : '' }}>
                                                <label class="form-check-label">Actif</label>
                                            </div>
                                        </div>
                                        <div class="col-md-3 d-flex gap-1 flex-wrap">
                                            <button type="button" class="app-btn app-btn-outline-primary app-btn-sm julaya-btn-modifier" title="Modifier">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button type="button" class="app-btn app-btn-outline-secondary app-btn-sm julaya-btn-annuler d-none" title="Annuler">
                                                <i class="fas fa-times"></i>
                                            </button>
                                            <button type="submit" class="app-btn app-btn-secondary app-btn-sm julaya-btn-enregistrer d-none" title="Enregistrer">
                                                <i class="fas fa-save"></i>
                                            </button>
                                            <button type="submit" form="delete-julaya-{{ $compte->id }}" class="app-btn app-btn-outline-danger app-btn-sm" title="Supprimer" onclick="return confirm('Supprimer ce compte Julaya ?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </form>
                                    <form id="delete-julaya-{{ $compte->id }}" action="{{ route('comptes_julaya.destroy', $compte) }}" method="POST" class="d-none">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">Aucun compte Julaya.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.julaya-row').forEach(function (row) {
    const form = row.querySelector('.julaya-edit-form');
    if (!form) return;

    const views = form.querySelectorAll('.julaya-view');
    const edits = form.querySelectorAll('.julaya-edit');
    const btnModifier = form.querySelector('.julaya-btn-modifier');
    const btnAnnuler = form.querySelector('.julaya-btn-annuler');
    const btnEnregistrer = form.querySelector('.julaya-btn-enregistrer');
    const nomInput = form.querySelector('input[name="nom"]');
    const ordreInput = form.querySelector('input[name="ordre"]');
    const actifInput = form.querySelector('input[name="actif"][type="checkbox"]');

    const initial = {
        nom: nomInput ? nomInput.value : '',
        ordre: ordreInput ? ordreInput.value : '',
        actif: actifInput ? actifInput.checked : false,
    };

    function setEditMode(on) {
        views.forEach(function (el) { el.classList.toggle('d-none', on); });
        edits.forEach(function (el) { el.classList.toggle('d-none', !on); });
        if (btnModifier) btnModifier.classList.toggle('d-none', on);
        if (btnAnnuler) btnAnnuler.classList.toggle('d-none', !on);
        if (btnEnregistrer) btnEnregistrer.classList.toggle('d-none', !on);
        if (on && nomInput) nomInput.focus();
    }

    if (btnModifier) {
        btnModifier.addEventListener('click', function () {
            setEditMode(true);
        });
    }

    if (btnAnnuler) {
        btnAnnuler.addEventListener('click', function () {
            if (nomInput) nomInput.value = initial.nom;
            if (ordreInput) ordreInput.value = initial.ordre;
            if (actifInput) actifInput.checked = initial.actif;
            setEditMode(false);
        });
    }
});
</script>
@endpush
