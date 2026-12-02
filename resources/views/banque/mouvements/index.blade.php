@extends('layouts.app')

@section('title', 'Mouvements bancaires')
@section('page-title', 'Mouvements bancaires')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('sublayouts_banque') }}">Banque</a></li>
<li class="breadcrumb-item active">Mouvements</li>
@endsection

@section('content')
<div class="app-fade-in">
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

    <div class="app-card mb-3">
        <div class="app-card-header">
            <h2 class="app-card-title"><i class="fas fa-filter me-2"></i>Actions & filtres</h2>
            <div class="app-card-actions">
                @if(auth()->user()->hasPermission('banque.mouvements.create'))
                <a href="{{ route('banque.mouvements.create') }}" class="app-btn app-btn-outline-primary app-btn-sm">
                    <i class="fas fa-plus me-2"></i>Renseigner une opération
                </a>
                @endif
                @if(auth()->user()->hasPermission('banque.rapprochement.index'))
                <a href="{{ route('banque.rapprochement.index') }}" class="app-btn app-btn-outline-warning app-btn-sm">
                    <i class="fas fa-check-double me-2"></i>Rapprochement
                </a>
                @endif
                @if(auth()->user()->hasPermission('banque.soldes.index'))
                <a href="{{ route('banque.soldes.index') }}" class="app-btn app-btn-outline-success app-btn-sm">
                    <i class="fas fa-balance-scale me-2"></i>Comparer les soldes
                </a>
                @endif
            </div>
        </div>
        <div class="app-card-body">
            @php $periodeChoisie = $periode ?? ''; @endphp
            <form method="GET" action="{{ route('banque.mouvements.index') }}" id="form-filtres-mouvements">
                <div class="d-flex gap-2 align-items-end flex-wrap mb-3">
                    <div style="min-width: 180px; flex: 1;">
                        <label for="banque_id" class="form-label">Banque</label>
                        <select name="banque_id" id="banque_id" class="form-select">
                            <option value="">Toutes</option>
                            @foreach($banques as $banque)
                            <option value="{{ $banque->id }}" {{ (string) ($banqueId ?? '') === (string) $banque->id ? 'selected' : '' }}>
                                {{ $banque->nom }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div style="min-width: 140px;">
                        <label for="type" class="form-label">Type</label>
                        <select name="type" id="type" class="form-select">
                            <option value="">Tous</option>
                            <option value="entree" {{ ($type ?? '') === 'entree' ? 'selected' : '' }}>Entrée</option>
                            <option value="sortie" {{ ($type ?? '') === 'sortie' ? 'selected' : '' }}>Sortie</option>
                        </select>
                    </div>
                    <div style="min-width: 140px;">
                        <label for="mode" class="form-label">Mode</label>
                        <select name="mode" id="mode" class="form-select">
                            <option value="">Tous</option>
                            <option value="virement" {{ ($mode ?? '') === 'virement' ? 'selected' : '' }}>Virement</option>
                            <option value="cheque" {{ ($mode ?? '') === 'cheque' ? 'selected' : '' }}>Chèque</option>
                            <option value="espece" {{ ($mode ?? '') === 'espece' ? 'selected' : '' }}>Espèce</option>
                        </select>
                    </div>
                    <div style="min-width: 150px;">
                        <label for="statut" class="form-label">Statut</label>
                        <select name="statut" id="statut" class="form-select">
                            <option value="">Tous</option>
                            <option value="reel" {{ ($statut ?? '') === 'reel' ? 'selected' : '' }}>Réel</option>
                            <option value="previsionnel" {{ ($statut ?? '') === 'previsionnel' ? 'selected' : '' }}>Prévisionnel</option>
                        </select>
                    </div>
                </div>

                <div class="border rounded p-3 mb-3 bg-light">
                    <div class="form-label fw-semibold mb-2">
                        <i class="fas fa-calendar-alt me-1"></i>Période
                    </div>
                    <div class="d-flex gap-3 align-items-center flex-wrap">
                        <div class="form-check">
                            <input class="form-check-input periode-option" type="radio" name="periode" id="periode_aucune" value=""
                                {{ $periodeChoisie === '' ? 'checked' : '' }}>
                            <label class="form-check-label" for="periode_aucune">Toutes les dates</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input periode-option" type="radio" name="periode" id="periode_semaine" value="semaine_derniere"
                                {{ $periodeChoisie === 'semaine_derniere' ? 'checked' : '' }}>
                            <label class="form-check-label" for="periode_semaine">La semaine dernière</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input periode-option" type="radio" name="periode" id="periode_mois" value="mois_dernier"
                                {{ $periodeChoisie === 'mois_dernier' ? 'checked' : '' }}>
                            <label class="form-check-label" for="periode_mois">Le mois dernier</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input periode-option" type="radio" name="periode" id="periode_entre" value="entre"
                                {{ $periodeChoisie === 'entre' ? 'checked' : '' }}>
                            <label class="form-check-label" for="periode_entre">Entre :</label>
                        </div>
                        <div class="d-flex gap-2 align-items-center flex-wrap" id="periode-dates">
                            <input type="date" name="date_debut" id="date_debut" class="form-control" style="width: auto; min-width: 150px;"
                                value="{{ $dateDebut ?? '' }}" {{ $periodeChoisie === 'entre' ? '' : 'disabled' }}>
                            <span class="text-muted">et</span>
                            <input type="date" name="date_fin" id="date_fin" class="form-control" style="width: auto; min-width: 150px;"
                                value="{{ $dateFin ?? '' }}" {{ $periodeChoisie === 'entre' ? '' : 'disabled' }}>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <button type="submit" class="app-btn app-btn-primary">Appliquer</button>
                    <a href="{{ route('banque.mouvements.index') }}" class="app-btn app-btn-outline-secondary">Réinitialiser</a>
                    <a href="{{ route('sublayouts_banque') }}" class="app-btn app-btn-secondary">Retour</a>
                </div>
            </form>
        </div>
    </div>

    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title"><i class="fas fa-list me-2"></i>Liste des mouvements</h2>
            <div class="app-card-actions">
                @if(auth()->user()->hasPermission('banque.mouvements.export.pdf'))
                <x-export-pdf-button :route="route('banque.mouvements.export.pdf', array_filter([
                    'banque_id' => $banqueId ?? null,
                    'type' => $type ?? null,
                    'mode' => $mode ?? null,
                    'statut' => $statut ?? null,
                    'periode' => $periode ?? null,
                    'date_debut' => ($periode ?? '') === 'entre' ? ($dateDebut ?? null) : null,
                    'date_fin' => ($periode ?? '') === 'entre' ? ($dateFin ?? null) : null,
                ]))" />
                @endif
                <span class="app-badge app-badge-info app-badge-pill">BU: {{ session('selected_bu') }}</span>
            </div>
        </div>

        <div class="app-card-body app-table-responsive">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Banque</th>
                        <th>Type</th>
                        <th>Mode</th>
                        <th>Statut</th>
                        <th>Montant</th>
                        <th>N° Chèque</th>
                        <th>Bénéficiaire</th>
                        <th>Actions</th>
                        <th>Passé (réel)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($mouvements as $mvt)
                    <tr>
                        <td>{{ $mvt->date_operation?->format('d/m/Y') }}</td>
                        <td>{{ $mvt->banque?->nom }}</td>
                        <td>
                            <span class="app-badge {{ $mvt->type === 'entree' ? 'app-badge-success' : 'app-badge-danger' }} app-badge-pill">
                                {{ $mvt->type === 'entree' ? 'Entrée' : 'Sortie' }}
                            </span>
                        </td>
                        <td>{{ ucfirst($mvt->mode) }}</td>
                        <td>
                            <span class="app-badge {{ $mvt->est_passe ? 'app-badge-success' : 'app-badge-warning' }} app-badge-pill">
                                {{ $mvt->est_passe ? 'Réel' : 'Prévisionnel' }}
                            </span>
                        </td>
                        <td>{{ number_format((float) $mvt->montant, 0, ',', ' ') }}</td>
                        <td>{{ $mvt->numero_piece ?: '-' }}</td>
                        <td>{{ $mvt->beneficiaire ?: '-' }}</td>
                        <td>
                            <div class="dropdown">
                                <button class="app-btn app-btn-secondary app-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('banque.mouvements.show', $mvt) }}">
                                            <i class="fas fa-eye me-2"></i>Voir
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('banque.mouvements.pdf', $mvt) }}" target="_blank">
                                            <i class="fas fa-print me-2"></i>Imprimer / PDF
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('banque.mouvements.edit', $mvt) }}">
                                            <i class="fas fa-pen me-2"></i>Modifier
                                        </a>
                                    </li>
                                    @if(auth()->user()->hasPermission('banque.mouvements.destroy'))
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form method="POST" action="{{ route('banque.mouvements.destroy', $mvt) }}" class="delete-form-mvt">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger delete-btn-mvt" style="border: none; background: none; width: 100%; text-align: left;">
                                                <i class="fas fa-trash me-2"></i>Supprimer
                                            </button>
                                        </form>
                                    </li>
                                    @endif
                                </ul>
                            </div>
                        </td>
                        <td>
                            @if(auth()->user()->hasPermission('banque.rapprochement.toggle'))
                            <form method="POST" action="{{ route('banque.rapprochement.toggle', $mvt) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="est_passe" value="{{ $mvt->est_passe ? 0 : 1 }}">
                                <button type="submit" class="app-btn {{ $mvt->est_passe ? 'app-btn-outline-warning' : 'app-btn-outline-success' }} app-btn-sm">
                                    {{ $mvt->est_passe ? 'Annuler' : 'Marquer passé' }}
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted">Aucun mouvement trouvé</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($mouvements->hasPages())
        <div class="app-card-footer d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 px-3 py-3 border-top">
            <span class="text-muted small">
                Affichage de {{ $mouvements->firstItem() }} à {{ $mouvements->lastItem() }} sur {{ $mouvements->total() }} mouvement(s)
            </span>
            <div class="app-pagination mb-0">
                {{ $mouvements->links() }}
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.delete-btn-mvt').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        if (confirm('Supprimer ce mouvement bancaire ?')) {
            this.closest('form').submit();
        }
    });
});

(function () {
    const dateDebut = document.getElementById('date_debut');
    const dateFin = document.getElementById('date_fin');
    const options = document.querySelectorAll('.periode-option');

    function syncPeriodeDates() {
        const selected = document.querySelector('.periode-option:checked');
        const entre = selected && selected.value === 'entre';
        if (dateDebut) dateDebut.disabled = !entre;
        if (dateFin) dateFin.disabled = !entre;
        if (entre) {
            if (dateDebut && !dateDebut.value) dateDebut.focus();
        }
    }

    options.forEach(function (opt) {
        opt.addEventListener('change', syncPeriodeDates);
    });
    syncPeriodeDates();
})();
</script>
@endpush
