@php
    $statut = $parent->statut;
    $isBrouillon = $statut === 'brouillon';
    $isSoumis = $statut === 'soumis';
    $isValide = in_array($statut, ['valide', 'validé'], true);
    $isRefuse = in_array($statut, ['refuse', 'refusé'], true);
@endphp
<tr>
    <td>
        <span class="badge {{ $badgeClass ?? 'bg-secondary' }}">{{ $parent->ref }}</span>
    </td>
    <td>{{ $parent->dqe->reference ?? 'N/A' }}</td>
    <td>{{ number_format($parent->montant_total, 2, ',', ' ') }} F CFA</td>
    <td>
        @if($isBrouillon)
            <span class="badge bg-warning text-dark">Brouillon</span>
        @elseif($isSoumis)
            <span class="badge bg-info">Soumis</span>
        @elseif($isValide)
            <span class="badge bg-success">Validé</span>
        @elseif($isRefuse)
            <span class="badge bg-danger">Refusé</span>
        @else
            <span class="badge bg-secondary">{{ ucfirst($statut) }}</span>
        @endif
    </td>
    <td>{{ $parent->created_at?->format('d/m/Y H:i') }}</td>
    <td>
        <div class="dropdown">
            <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                Actions
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="{{ route($showRoute, [$contrat, $parent]) }}">
                        <i class="fas fa-eye me-2"></i>Voir les détails
                    </a>
                </li>

                @if($isBrouillon)
                    <li>
                        <a class="dropdown-item" href="{{ route($showRoute, [$contrat, $parent]) }}">
                            <i class="fas fa-edit me-2"></i>Modifier
                        </a>
                    </li>
                    <li>
                        <form action="{{ route($soumettreRoute, [$contrat, $parent]) }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item" onclick="return confirm('Soumettre ce document pour approbation ?')">
                                <i class="fas fa-paper-plane me-2 text-info"></i>Soumettre
                            </button>
                        </form>
                    </li>
                @endif

                @if($isSoumis)
                    <li>
                        <form action="{{ route($approuverRoute, [$contrat, $parent]) }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item" onclick="return confirm('Approuver ce document ?')">
                                <i class="fas fa-check me-2 text-success"></i>Approuver
                            </button>
                        </form>
                    </li>
                    <li>
                        <form action="{{ route($rejeterRoute, [$contrat, $parent]) }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item" onclick="return confirm('Rejeter ce document ?')">
                                <i class="fas fa-times me-2 text-warning"></i>Rejeter
                            </button>
                        </form>
                    </li>
                @endif

                @if($isValide && !empty($deverrouillerRoute))
                    <li>
                        <form action="{{ route($deverrouillerRoute, [$contrat, $parent]) }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item" onclick="return confirm('Déverrouiller ce document validé pour le modifier et le ressoumettre ?')">
                                <i class="fas fa-unlock me-2 text-warning"></i>Déverrouiller
                            </button>
                        </form>
                    </li>
                @endif

                @if($isBrouillon || $isRefuse)
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route($destroyRoute, [$contrat, $parent]) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dropdown-item text-danger" onclick="return confirm('Supprimer ce document ?')">
                                <i class="fas fa-trash me-2"></i>Supprimer
                            </button>
                        </form>
                    </li>
                @endif
            </ul>
        </div>
    </td>
</tr>
