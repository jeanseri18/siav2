<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h5 class="mb-0">Rapports journaliers</h5>
        <small class="text-muted">Suivi quotidien du chantier (travaux réalisés à venir).</small>
    </div>
    <a href="{{ route('rapports-journaliers.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Nouveau rapport
    </a>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-hover align-middle">
        <thead>
            <tr>
                <th>Date</th>
                <th>Créé par</th>
                <th>Conducteur des travaux</th>
                <th>Climat</th>
                <th>Statut</th>
                <th>Approuvé par</th>
                <th>Validé par</th>
                <th style="width:220px;">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rapports as $rapport)
                @php
                    $cls = match($rapport->statut) {
                        'valide' => 'success',
                        'approuve' => 'primary',
                        'soumis' => 'info',
                        default => 'secondary',
                    };
                    $canEdit = $rapport->statut === 'brouillon'
                        && (auth()->user()->hasPermission('rapports-journaliers.edit') || auth()->user()->role === 'admin');
                @endphp
                <tr>
                    <td>{{ $rapport->date_rapport?->format('d/m/Y') }}</td>
                    <td>{{ \App\Models\RapportJournalier::userDisplayName($rapport->createdBy) }}</td>
                    <td>{{ $rapport->conducteur_travaux ?: '—' }}</td>
                    <td class="small">{{ is_array($rapport->conditions_climatiques) && count($rapport->conditions_climatiques) ? implode(', ', $rapport->conditions_climatiques) : '—' }}</td>
                    <td><span class="badge bg-{{ $cls }}">{{ $rapport->statut_label }}</span></td>
                    <td>{{ \App\Models\RapportJournalier::userDisplayName($rapport->approuvePar) }}</td>
                    <td>{{ \App\Models\RapportJournalier::userDisplayName($rapport->validePar) }}</td>
                    <td>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                Action
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="{{ route('rapports-journaliers.show', $rapport) }}">
                                        <i class="fas fa-eye me-2"></i>Voir
                                    </a>
                                </li>
                                @if($canEdit)
                                <li>
                                    <a class="dropdown-item" href="{{ route('rapports-journaliers.edit', $rapport) }}">
                                        <i class="fas fa-edit me-2"></i>Modifier
                                    </a>
                                </li>
                                @endif
                                @if($rapport->statut === 'brouillon')
                                <li>
                                    <form action="{{ route('rapports-journaliers.soumettre', $rapport) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="dropdown-item"><i class="fas fa-paper-plane me-2"></i>Soumettre</button>
                                    </form>
                                </li>
                                @endif
                                @if($rapport->statut === 'soumis')
                                <li>
                                    <form action="{{ route('rapports-journaliers.approuver', $rapport) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="dropdown-item"><i class="fas fa-thumbs-up me-2"></i>Approuver</button>
                                    </form>
                                </li>
                                @endif
                                @if($rapport->statut === 'approuve')
                                <li>
                                    <form action="{{ route('rapports-journaliers.valider', $rapport) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="dropdown-item"><i class="fas fa-check-double me-2"></i>Valider</button>
                                    </form>
                                </li>
                                @endif
                                @if($rapport->statut === 'brouillon' && (auth()->user()->hasPermission('rapports-journaliers.destroy') || auth()->user()->role === 'admin'))
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="{{ route('rapports-journaliers.destroy', $rapport) }}" method="POST" onsubmit="return confirm('Supprimer ce rapport ?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="dropdown-item text-danger"><i class="fas fa-trash me-2"></i>Supprimer</button>
                                    </form>
                                </li>
                                @endif
                            </ul>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted">Aucun rapport journalier pour ce projet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $rapports->links() }}
