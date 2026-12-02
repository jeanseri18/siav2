@extends('layouts.app')

@section('title', 'Budget Prévisionnel - BU')
@section('page-title', 'Budget Prévisionnel - BU')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('sublayouts_tresorerie') }}">Trésorerie</a></li>
<li class="breadcrumb-item active">Budget BU</li>
@endsection

@section('content')
<div class="app-fade-in">
    @if(session('success'))
    <div class="app-alert app-alert-success">
        <div class="app-alert-icon"><i class="fas fa-check-circle"></i></div>
        <div class="app-alert-content"><div class="app-alert-text">{{ session('success') }}</div></div>
        <button type="button" class="app-alert-close" onclick="this.parentElement.style.display='none';"><i class="fas fa-times"></i></button>
    </div>
    @endif

    @if($errors->any())
    <div class="app-alert app-alert-danger">
        <div class="app-alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="app-alert-content">
            <div class="app-alert-text">
                <ul class="m-0">
                    @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <button type="button" class="app-alert-close" onclick="this.parentElement.style.display='none';"><i class="fas fa-times"></i></button>
    </div>
    @endif

    <div class="app-card mb-3">
        <div class="app-card-header">
            <h2 class="app-card-title"><i class="fas fa-plus me-2"></i>Créer / ouvrir un budget</h2>
            <div class="app-card-actions">
                <span class="app-badge app-badge-info app-badge-pill">BU: {{ session('selected_bu') }}</span>
            </div>
        </div>
        <div class="app-card-body">
            <div class="row g-3">
                {{-- Zone verte : création / ouverture annuelle --}}
                <div class="col-lg-6">
                    <div class="p-3 h-100" style="border: 2px solid #22c55e; border-radius: 8px; background: #f0fdf4;">
                        <h6 class="mb-2"><i class="fas fa-calendar-plus me-1"></i>Budget de l'année</h6>
                        <p class="text-muted small mb-3">
                            À partir du 1<sup>er</sup> janvier {{ $anneeCourante }}, ouvrez l'année {{ $anneeCourante }}
                            (statut <strong>En cours</strong>). Une année future apparaît en
                            <strong>Non débuté</strong> jusqu'à son démarrage. Les années précédentes validées restent consultables.
                            <br>Pour <strong>valider</strong> l'année en cours : ouvrir le budget puis bouton vert
                            <em>Valider le budget</em> (DG), ou menu <em>Actions → Valider</em> dans le tableau ci-dessous.
                        </p>
                        <form method="POST" action="{{ route('bu-budget.store') }}" class="d-flex gap-2 align-items-end flex-wrap">
                            @csrf
                            <div>
                                <label for="annee" class="form-label">Année</label>
                                <input type="number" min="2000" max="2100" name="annee" id="annee" value="{{ old('annee', $anneeSuggestion) }}" class="form-control" required>
                            </div>
                            @if(auth()->user()->hasPermission('bu-budget.store'))
                            <button type="submit" class="app-btn app-btn-primary">Ouvrir</button>
                            @endif
                            <a href="{{ route('sublayouts_tresorerie') }}" class="app-btn app-btn-secondary">Retour</a>
                        </form>
                    </div>
                </div>

                {{-- Zone rouge : révision acceptée par le DG --}}
                <div class="col-lg-6">
                    <div class="p-3 h-100" style="border: 2px solid #ef4444; border-radius: 8px; background: #fef2f2;">
                        <h6 class="mb-2"><i class="fas fa-sync-alt me-1"></i>Révision budgétaire</h6>
                        @if($revisionAcceptee)
                            <p class="small mb-2">
                                Demande acceptée par le DG pour l'année
                                <strong>{{ $revisionAcceptee->annee }}</strong>.
                                Les données du budget sont déverrouillées pour modification.
                            </p>
                            <div class="d-flex gap-2 align-items-end flex-wrap">
                                <div>
                                    <label class="form-label">Année</label>
                                    <input type="number" class="form-control" value="{{ $revisionAcceptee->annee }}" readonly>
                                </div>
                                <a href="{{ route('bu-budget.show', $revisionAcceptee->budget) }}" class="app-btn app-btn-primary">
                                    Modifier la révision
                                </a>
                                @if(auth()->user()->hasPermission('bu-budget.revision.cloturer'))
                                <form method="POST" action="{{ route('bu-budget.revision.cloturer', $revisionAcceptee) }}" onsubmit="return confirm('Clôturer la révision et reverrouiller le budget validé ?');">
                                    @csrf
                                    <button type="submit" class="app-btn app-btn-secondary">Clôturer la révision</button>
                                </form>
                                @endif
                            </div>
                        @else
                            <p class="text-muted small mb-0">
                                Aucune révision acceptée. Le RAF demande une révision sur un budget
                                <strong>Validé</strong> ; après acceptation du DG, le formulaire d'année apparaît ici pour modification.
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title"><i class="fas fa-list me-2"></i>Budgets disponibles</h2>
        </div>
        <div class="app-card-body app-table-responsive">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>Année</th>
                        <th>Statut</th>
                        <th>Révision</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($budgets as $budget)
                    @php $rev = $budget->revisionActive; @endphp
                    <tr>
                        <td><strong>{{ $budget->annee }}</strong></td>
                        <td>
                            <span class="app-badge {{ $budget->statut_badge_class }} app-badge-pill">{{ $budget->statut_label }}</span>
                        </td>
                        <td>
                            @if($rev)
                                <span class="small">{{ $rev->statut_label }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="dropdown">
                                <button class="app-btn app-btn-secondary app-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('bu-budget.show', $budget) }}">
                                            <i class="fas fa-folder-open me-2"></i>Ouvrir
                                        </a>
                                    </li>

                                    @if($budget->isEnCours() && auth()->user()->hasPermission('bu-budget.valider'))
                                    <li>
                                        <form method="POST" action="{{ route('bu-budget.valider', $budget) }}" onsubmit="return confirm('Valider le budget {{ $budget->annee }} ? Il ne sera plus modifiable sans révision.');">
                                            @csrf
                                            <button type="submit" class="dropdown-item">
                                                <i class="fas fa-check me-2 text-success"></i>Valider
                                            </button>
                                        </form>
                                    </li>
                                    @endif

                                    @if($budget->isValide() && ! $rev && auth()->user()->hasPermission('bu-budget.revision.demander'))
                                    <li>
                                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalRevision{{ $budget->id }}">
                                            <i class="fas fa-file-signature me-2"></i>Demander une révision
                                        </button>
                                    </li>
                                    @endif

                                    @if($rev && $rev->isDemande() && auth()->user()->hasPermission('bu-budget.revision.decider'))
                                    <li>
                                        <form method="POST" action="{{ route('bu-budget.revision.accepter', $rev) }}">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-success">
                                                <i class="fas fa-thumbs-up me-2"></i>Accepter la révision
                                            </button>
                                        </form>
                                    </li>
                                    <li>
                                        <form method="POST" action="{{ route('bu-budget.revision.refuser', $rev) }}" onsubmit="return confirm('Refuser cette demande de révision ?');">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="fas fa-thumbs-down me-2"></i>Refuser la révision
                                            </button>
                                        </form>
                                    </li>
                                    @endif
                                </ul>
                            </div>

                            @if($budget->isValide() && ! $rev && auth()->user()->hasPermission('bu-budget.revision.demander'))
                            <div class="modal fade" id="modalRevision{{ $budget->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form method="POST" action="{{ route('bu-budget.revision.demander', $budget) }}" class="modal-content">
                                        @csrf
                                        <div class="modal-header">
                                            <h5 class="modal-title">Demande de révision — {{ $budget->annee }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="annee" value="{{ $budget->annee }}">
                                            <div class="mb-3">
                                                <label class="form-label">Motif (envoyé au DG)</label>
                                                <textarea name="motif" class="form-control" rows="3" placeholder="Ex. : ajustement charges fixes T2…"></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="app-btn app-btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                            <button type="submit" class="app-btn app-btn-primary">Envoyer au DG</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted">Aucun budget</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
