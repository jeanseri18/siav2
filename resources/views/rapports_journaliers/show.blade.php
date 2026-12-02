@extends('layouts.app')

@section('content')
@include('sublayouts.projetdetail')
<style>
.rj-show-sec { border-radius:.75rem; overflow:hidden; margin-bottom:1rem; border:1px solid #e5e7eb; }
.rj-show-sec h5 { margin:0; padding:.75rem 1rem; color:#fff; font-size:.95rem; text-transform:uppercase; letter-spacing:.02em; }
.rj-show-sec .body { padding:1rem; background:#fff; }
.rj-show-sec .item { border:1px solid #e5e7eb; border-radius:.5rem; padding:.75rem; margin-bottom:.5rem; background:#fafafa; }
.rj-s-reunion h5 { background:#4f46e5; }
.rj-s-reception h5 { background:#0d9488; }
.rj-s-climat h5 { background:#0284c7; }
.rj-s-arret h5 { background:#ea580c; }
.rj-s-incident h5 { background:#dc2626; }
.rj-s-travaux h5 { background:#ca8a04; }
.rj-s-visiteurs h5 { background:#16a34a; }
</style>
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Rapport journalier — {{ $rapport->date_rapport?->format('d/m/Y') }}</h3>
            <div>
                <a href="{{ route('rapports-journaliers.edit', $rapport) }}" class="btn btn-warning"><i class="fas fa-edit"></i> Modifier</a>
                <a href="{{ route('rapports.index', ['tab' => 'journaliers']) }}" class="btn btn-secondary">Retour</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3"><strong>Projet:</strong><br>{{ $projet->nom_projet ?? $projet->nom ?? '—' }}</div>
                <div class="col-md-3"><strong>Conducteur:</strong><br>{{ $rapport->conducteur_travaux ?: '—' }}</div>
                <div class="col-md-3"><strong>Créé par:</strong><br>
                    @if($rapport->createdBy)
                        {{ trim(($rapport->createdBy->prenom ?? '').' '.($rapport->createdBy->nom ?? '')) ?: $rapport->createdBy->email }}
                    @else
                        —
                    @endif
                </div>
                <div class="col-md-3"><strong>Statut:</strong><br>{{ ucfirst($rapport->statut) }}</div>
            </div>
            <div class="mb-4">
                <strong>Chefs chantier:</strong>
                @php $chefsChantier = $chefsChantier ?? collect(); @endphp
                @if($chefsChantier->isNotEmpty())
                    <div class="row g-2 mt-1">
                        @foreach($chefsChantier as $chef)
                            <div class="col-md-4">
                                <div class="border rounded p-2 small" style="background:#fff7ed;">
                                    <div class="fw-semibold">{{ $chef['nom'] ?: '—' }}</div>
                                    @if(!empty($chef['telephone']))<div>{{ $chef['telephone'] }}</div>@endif
                                    @if(!empty($chef['email']))<div>{{ $chef['email'] }}</div>@endif
                                    @if(!empty($chef['contrats']))<div class="text-muted">{{ implode(', ', $chef['contrats']) }}</div>@endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <br>{{ $rapport->chef_chantier ?: '—' }}
                @endif
            </div>

            <div class="rj-show-sec rj-s-climat">
                <h5><i class="fas fa-cloud-sun me-2"></i>Conditions climatiques</h5>
                <div class="body">
                    {{ is_array($rapport->conditions_climatiques) && count($rapport->conditions_climatiques) ? implode(', ', $rapport->conditions_climatiques) : '—' }}
                    @if($rapport->pluie_heure_debut)
                        <div class="mt-1">Pluie : {{ \Illuminate\Support\Str::substr($rapport->pluie_heure_debut, 0, 5) }} – {{ \Illuminate\Support\Str::substr((string) $rapport->pluie_heure_fin, 0, 5) }}</div>
                    @endif
                </div>
            </div>

            <div class="rj-show-sec rj-s-reunion">
                <h5><i class="fas fa-users me-2"></i>Réunion ({{ $rapport->reunions->count() }})</h5>
                <div class="body">
                    @forelse($rapport->reunions as $r)
                        <div class="item">
                            <strong>{{ $r->type_reunion ?: 'Réunion' }}</strong>
                            — {{ $r->lieu }}
                            @if($r->heure_debut) ({{ \Illuminate\Support\Str::substr($r->heure_debut, 0, 5) }}@if($r->heure_fin) – {{ \Illuminate\Support\Str::substr($r->heure_fin, 0, 5) }}@endif)@endif
                            @if($r->participants)<div class="small text-muted">{{ $r->participants }}</div>@endif
                            @if($r->commentaire)<div>{{ $r->commentaire }}</div>@endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">Aucune réunion.</p>
                    @endforelse
                </div>
            </div>

            <div class="rj-show-sec rj-s-reception">
                <h5><i class="fas fa-clipboard-check me-2"></i>Réception ({{ $rapport->receptions->count() }})</h5>
                <div class="body">
                    @forelse($rapport->receptions as $r)
                        <div class="item">
                            <strong>{{ $r->ouvrage ?: 'Réception' }}</strong> — {{ $r->receptionne }}
                            @if($r->details_reserves)<div>{{ $r->details_reserves }}</div>@endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">Aucune réception.</p>
                    @endforelse
                </div>
            </div>

            <div class="rj-show-sec rj-s-arret">
                <h5><i class="fas fa-hand-paper me-2"></i>Arrêt des travaux ({{ $rapport->arrets->count() }})</h5>
                <div class="body">
                    @forelse($rapport->arrets as $r)
                        <div class="item">
                            <strong>{{ $r->demande_par ?: 'Arrêt' }}</strong> — {{ $r->motif }}
                            @if($r->condition_reprise)<div class="small">Reprise: {{ $r->condition_reprise }}</div>@endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">Aucun arrêt.</p>
                    @endforelse
                </div>
            </div>

            <div class="rj-show-sec rj-s-incident">
                <h5><i class="fas fa-exclamation-triangle me-2"></i>Incident / Accident ({{ $rapport->incidents->count() }})</h5>
                <div class="body">
                    @forelse($rapport->incidents as $r)
                        <div class="item">
                            <strong>{{ $r->type ?: 'Incident' }}</strong> — {{ $r->lieu }}
                            <div>{{ $r->description }}</div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Aucun incident.</p>
                    @endforelse
                </div>
            </div>

            <div class="rj-show-sec rj-s-travaux">
                <h5><i class="fas fa-hard-hat me-2"></i>Travaux réalisés ({{ $rapport->travaux->count() }})</h5>
                <div class="body">
                    @forelse($rapport->travaux as $r)
                        <div class="item">
                            <div class="d-flex justify-content-between flex-wrap gap-2">
                                <strong>{{ $r->corps_metier_libelle ?: 'Corps de métier' }}</strong>
                                @if($r->taux_realisation !== null)
                                    <span class="badge bg-warning text-dark">{{ number_format((float)$r->taux_realisation, 1) }} %</span>
                                @endif
                            </div>
                            <div class="small text-muted">
                                Chef : {{ trim(($r->chef_chantier_nom ?? '').' '.($r->chef_chantier_prenom ?? '')) ?: '—' }}
                                @if($r->chef_chantier_contact) — {{ $r->chef_chantier_contact }}@endif
                                | Matériaux : {{ $r->materiaux_disponible ?: '—' }}
                                | Ouvriers : {{ $r->nbre_ouvriers }} / Aides : {{ $r->nbre_aides }}
                            </div>
                            @php $consos = $r->consommations_json ?? []; @endphp
                            @if(!empty($consos))
                                <div class="table-responsive mt-2">
                                    <table class="table table-sm table-bordered mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Catégorie / Sous-catégorie / Rubrique</th>
                                                <th>Articles consommés</th>
                                                <th>Commentaire</th>
                                                <th>Taux</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($consos as $bloc)
                                                <tr>
                                                    <td class="small">
                                                        {{ collect([
                                                            $bloc['categorie_libelle'] ?? null,
                                                            $bloc['sous_categorie_libelle'] ?? null,
                                                            $bloc['rubrique_libelle'] ?? null,
                                                        ])->filter()->implode(' / ') }}
                                                    </td>
                                                    <td class="small">
                                                        @forelse(($bloc['articles'] ?? []) as $art)
                                                            <div>{{ $art['designation'] ?? 'Article' }} × {{ $art['quantite'] ?? 0 }} {{ $art['unite'] ?? '' }}</div>
                                                        @empty
                                                            <span class="text-muted">—</span>
                                                        @endforelse
                                                    </td>
                                                    <td class="small">{{ $bloc['commentaire'] ?? '—' }}</td>
                                                    <td class="small">
                                                        @if(isset($bloc['taux_avancement']) && $bloc['taux_avancement'] !== null && $bloc['taux_avancement'] !== '')
                                                            {{ number_format((float) $bloc['taux_avancement'], 1) }} %
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                @if($r->materiaux_commentaire)<div class="small">Matériaux : {{ $r->materiaux_commentaire }}</div>@endif
                                @if($r->travaux_executes)<div>{{ $r->travaux_executes }}</div>@endif
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">Aucun travail renseigné.</p>
                    @endforelse
                </div>
            </div>

            <div class="rj-show-sec rj-s-visiteurs">
                <h5><i class="fas fa-user-friends me-2"></i>Visiteurs ({{ $rapport->visiteurs->count() }})</h5>
                <div class="body">
                    @forelse($rapport->visiteurs as $r)
                        <div class="item">
                            <strong>{{ trim(($r->prenom ?? '').' '.($r->nom ?? '')) ?: 'Visiteur' }}</strong>
                            — {{ $r->fonction ?: '—' }}
                            <div class="small text-muted">
                                {{ $r->entreprise }}@if($r->entreprise_autre) ({{ $r->entreprise_autre }})@endif
                                @if($r->heure_debut)
                                    · {{ \Illuminate\Support\Str::substr($r->heure_debut, 0, 5) }}
                                    @if($r->heure_fin)– {{ \Illuminate\Support\Str::substr($r->heure_fin, 0, 5) }}@endif
                                @endif
                            </div>
                            @if($r->motif)<div>Motif : {{ $r->motif }}</div>@endif
                            @if($r->observation)<div class="small">Obs. : {{ $r->observation }}</div>@endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">Aucun visiteur.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
