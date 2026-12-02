@php
    $user = auth()->user();
    $roleKey = \App\Models\User::normalizeRoleKey($user->role);
    // Visibilité actions ligne (soumettre / approuver / diffuser…)
    $canGenerer = true;
    $canApprouver = $user->hasPermission('rapports-hebdomadaires.approuver')
        || in_array($roleKey, ['admin', 'dg', 'rt'], true);
@endphp

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h5 class="mb-0">Rapports hebdomadaires</h5>
        <small class="text-muted">Génération, soumission RT, approbation puis diffusion.</small>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalGenererHebdo">
        <i class="fas fa-file-alt"></i> Générer rapport hebdomadaire
    </button>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-hover table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th>Date</th>
                <th>Généré par</th>
                <th>Date début</th>
                <th>Date de fin</th>
                <th>Conducteur des travaux</th>
                <th>Date de soumission</th>
                <th>Approuvé le</th>
                <th>Approuvé par</th>
                <th>Diffusé le</th>
                <th>Statut</th>
                <th>Commentaire</th>
                <th style="width:120px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rapports as $rapport)
                <tr>
                    <td>{{ $rapport->date_generation?->format('d/m/Y') }}</td>
                    <td>{{ \App\Models\RapportHebdomadaire::userDisplayName($rapport->generateur) }}</td>
                    <td>{{ $rapport->date_debut?->format('d/m/Y') }}</td>
                    <td>{{ $rapport->date_fin?->format('d/m/Y') }}</td>
                    <td>{{ $rapport->conducteur_travaux ?: '—' }}</td>
                    <td>{{ $rapport->date_soumission?->format('d/m/Y') ?: '—' }}</td>
                    <td>{{ $rapport->date_approbation?->format('d/m/Y') ?: '—' }}</td>
                    <td>{{ \App\Models\RapportHebdomadaire::userDisplayName($rapport->approbateur) }}</td>
                    <td>{{ $rapport->date_diffusion?->format('d/m/Y') ?: '—' }}</td>
                    <td><span class="badge bg-{{ $rapport->statut_badge }}">{{ $rapport->statut_label }}</span></td>
                    <td style="max-width:180px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="{{ $rapport->commentaire }}">
                        {{ $rapport->commentaire ? \Illuminate\Support\Str::limit($rapport->commentaire, 40) : '—' }}
                    </td>
                    <td class="text-center">
                        <div class="dropdown dropstart">
                            <button class="btn btn-sm btn-secondary dropdown-toggle" type="button"
                                    data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'>
                                Actions
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="{{ route('rapports-hebdomadaires.show', $rapport) }}">
                                        <i class="fas fa-eye me-2"></i>Détails
                                    </a>
                                </li>
                                @if($rapport->statut === 'en_cours' && ($canGenerer || $rapport->genere_par === $user->id))
                                <li>
                                    <a class="dropdown-item" href="{{ route('rapports-hebdomadaires.edit', $rapport) }}">
                                        <i class="fas fa-edit me-2"></i>Modifier
                                    </a>
                                </li>
                                @endif
                                <li>
                                    <button type="button" class="dropdown-item" data-bs-toggle="modal"
                                            data-bs-target="#modalCommenterHebdo{{ $rapport->id }}">
                                        <i class="fas fa-comment me-2"></i>Commentaire
                                    </button>
                                </li>
                                @if($rapport->statut === 'en_cours' && ($canGenerer || $rapport->genere_par === $user->id || $user->hasPermission('rapports-hebdomadaires.soumettre')))
                                <li>
                                    <form action="{{ route('rapports-hebdomadaires.soumettre', $rapport) }}" method="POST"
                                          onsubmit="return confirm('Soumettre ce rapport au Responsable technique ?')">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-info">
                                            <i class="fas fa-paper-plane me-2"></i>Soumettre
                                        </button>
                                    </form>
                                </li>
                                @endif
                                @if($rapport->statut === 'soumis' && $canApprouver)
                                <li>
                                    <form action="{{ route('rapports-hebdomadaires.approuver', $rapport) }}" method="POST"
                                          onsubmit="return confirm('Approuver ce rapport hebdomadaire ?')">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-success">
                                            <i class="fas fa-check me-2"></i>Approuver
                                        </button>
                                    </form>
                                </li>
                                @endif
                                @if($rapport->statut === 'approuve' && ($canGenerer || $user->hasPermission('rapports-hebdomadaires.diffuser')))
                                <li>
                                    <form action="{{ route('rapports-hebdomadaires.diffuser', $rapport) }}" method="POST"
                                          onsubmit="return confirm('Confirmer la diffusion hors système aux parties prenantes ?')">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-primary">
                                            <i class="fas fa-share-alt me-2"></i>Diffusé
                                        </button>
                                    </form>
                                </li>
                                @endif
                                @if($rapport->statut === 'en_cours' && ($canGenerer || $user->hasPermission('rapports-hebdomadaires.destroy')))
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="{{ route('rapports-hebdomadaires.destroy', $rapport) }}" method="POST"
                                          onsubmit="return confirm('Supprimer ce rapport hebdomadaire ?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="fas fa-trash me-2"></i>Supprimer
                                        </button>
                                    </form>
                                </li>
                                @endif
                            </ul>
                        </div>

                        {{-- Modal commentaire --}}
                        <div class="modal fade" id="modalCommenterHebdo{{ $rapport->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content text-start">
                                    <form action="{{ route('rapports-hebdomadaires.commenter', $rapport) }}" method="POST">
                                        @csrf
                                        <div class="modal-header">
                                            <h5 class="modal-title">Commentaire — rapport #{{ $rapport->id }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <textarea name="commentaire" class="form-control" rows="4" required>{{ $rapport->commentaire }}</textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" class="text-center text-muted py-4">Aucun rapport hebdomadaire pour ce projet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $rapports->links() }}

