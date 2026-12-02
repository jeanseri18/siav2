@php
    $isEdit = isset($guide) && $guide;
    $action = $isEdit ? route('guides.update', $guide) : route('guides.store');
@endphp

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form id="guide-form" action="{{ $action }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="mb-3">
                <label for="titre" class="form-label fw-semibold">Titre <span class="text-danger">*</span></label>
                <input type="text" name="titre" id="titre" class="form-control form-control-lg"
                       value="{{ old('titre', $guide->titre ?? '') }}" required maxlength="255"
                       placeholder="Ex. Comment créer un bon de commande">
            </div>

            <div class="mb-3">
                <label for="guide-contenu" class="form-label fw-semibold">Contenu <span class="text-danger">*</span></label>
                <textarea id="guide-contenu" class="form-control" rows="18">{!! old('contenu', isset($guide) ? $guide->contenu_affiche : '') !!}</textarea>
                {{-- Contenu envoyé en base64 (évite le 403 WAF Hostinger sur le HTML) --}}
                <input type="hidden" name="contenu_b64" id="contenu_b64" value="">
                <small class="text-muted d-block mt-1">
                    Bouton <strong>Image</strong> dans la barre, glisser-déposer un fichier, ou coller une capture (Ctrl+V).
                </small>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="border rounded-3 p-3 bg-light mb-3">
                <h6 class="fw-bold mb-3"><i class="fas fa-image me-1"></i> Image de couverture</h6>
                @if($isEdit && $guide->image_couverture_url)
                    <img src="{{ $guide->image_couverture_url }}" alt="" class="img-fluid rounded mb-2" style="max-height:160px;object-fit:cover;width:100%;">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="supprimer_couverture" value="1" id="supprimer_couverture">
                        <label class="form-check-label" for="supprimer_couverture">Supprimer la couverture</label>
                    </div>
                @endif
                <input type="file" name="image_couverture" id="image_couverture" class="form-control" accept="image/*">
                <small class="text-muted">JPG, PNG, WEBP — max 5 Mo</small>
            </div>

            <div class="border rounded-3 p-3 bg-light mb-3">
                <h6 class="fw-bold mb-3"><i class="fas fa-align-left me-1"></i> Extrait</h6>
                <textarea name="extrait" id="extrait" class="form-control" rows="4" maxlength="500"
                          placeholder="Résumé court affiché dans la liste…">{{ old('extrait', $guide->extrait ?? '') }}</textarea>
            </div>

            <div class="border rounded-3 p-3 bg-light mb-3">
                <h6 class="fw-bold mb-3"><i class="fas fa-eye me-1"></i> Publication</h6>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" name="publie" value="1" id="publie"
                           @checked(old('publie', $guide->publie ?? true))>
                    <label class="form-check-label" for="publie">Publier immédiatement</label>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="app-btn app-btn-primary">
                    <i class="fas fa-save me-1"></i>
                    {{ $isEdit ? 'Enregistrer les modifications' : 'Publier l’article' }}
                </button>
                <a href="{{ route('guides.index') }}" class="app-btn app-btn-secondary">Annuler</a>
            </div>
        </div>
    </div>
</form>
