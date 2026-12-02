@extends('layouts.app')

@section('content')
@include('sublayouts.projetdetail')

@php
    $ind = $contenu['indicateurs'] ?? [];
    $climats = $contenu['climats'] ?? [];
    $chronologie = $contenu['chronologie'] ?? [];
    $alertes = $contenu['alertes'] ?? [];
    $faits = $contenu['faits_marquants'] ?? [];
    $isV2 = ($contenu['version'] ?? 1) >= 2;
@endphp

<style>
.rh-wrap { --rh-ink:#0f2744; --rh-accent:#033d71; --rh-soft:#eef4f9; --rh-line:#d7e2ec; }
.rh-hero {
    background: linear-gradient(135deg, #033d71 0%, #0a5a8a 55%, #1a7a6d 100%);
    color: #fff; border-radius: 12px; padding: 1.5rem 1.75rem; margin-bottom: 1.25rem;
    box-shadow: 0 10px 28px rgba(3,61,113,.22);
}
.rh-hero h2 { font-size: 1.45rem; margin: 0 0 .35rem; font-weight: 700; letter-spacing: .02em; }
.rh-hero .meta { opacity: .92; font-size: .92rem; }
.rh-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: .75rem; margin-bottom: 1.25rem; }
.rh-kpi {
    background: #fff; border: 1px solid var(--rh-line); border-radius: 10px; padding: .9rem 1rem;
    box-shadow: 0 1px 2px rgba(15,39,68,.04);
}
.rh-kpi .val { font-size: 1.55rem; font-weight: 750; color: var(--rh-accent); line-height: 1.1; }
.rh-kpi .lbl { font-size: .75rem; color: #6c757d; text-transform: uppercase; letter-spacing: .04em; margin-top: .2rem; }
.rh-panel {
    background: #fff; border: 1px solid var(--rh-line); border-radius: 12px; padding: 1.1rem 1.25rem; margin-bottom: 1rem;
}
.rh-panel h5 { color: var(--rh-accent); font-weight: 700; font-size: 1rem; margin-bottom: .75rem; }
.rh-narratif {
    background: var(--rh-soft); border-left: 4px solid var(--rh-accent); border-radius: 0 10px 10px 0;
    padding: 1rem 1.15rem; font-size: .98rem; line-height: 1.55; color: var(--rh-ink);
}
.rh-timeline { display: flex; flex-wrap: wrap; gap: .4rem; }
.rh-day {
    width: 72px; border-radius: 8px; border: 1px solid var(--rh-line); padding: .4rem .25rem; text-align: center;
    font-size: .7rem; background: #fff;
}
.rh-day.ok { background: #e8f6ee; border-color: #b7e0c5; }
.rh-day.miss { background: #fff6e5; border-color: #f0d59a; }
.rh-day.lock { background: #f5e8e8; border-color: #e2b8b8; color: #8a4b4b; }
.rh-day .d { font-weight: 700; font-size: .8rem; }
.rh-climate-bar { height: 10px; border-radius: 999px; background: #e9eef3; overflow: hidden; display: flex; }
.rh-climate-seg { height: 100%; }
.rh-alert { border-radius: 8px; padding: .65rem .85rem; margin-bottom: .45rem; font-size: .9rem; }
.rh-alert.info { background: #e8f1fb; color: #1e4d7b; }
.rh-alert.warning { background: #fff4df; color: #7a5400; }
.rh-alert.danger { background: #fde8e8; color: #8a1f1f; }
.rh-alert.success { background: #e7f6ec; color: #1f6b3a; }
.rh-fact { padding: .35rem 0; border-bottom: 1px dashed #e5ebf0; font-size: .92rem; }
.rh-fact:last-child { border-bottom: 0; }
@media print {
    .chrome-nav-section, .card-header .btn, .no-print { display: none !important; }
    .rh-hero { box-shadow: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>

<div class="container-fluid rh-wrap">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 no-print">
            <h3 class="card-title mb-0">Rapport hebdomadaire #{{ $rapport->id }}</h3>
            <div class="d-flex flex-wrap gap-2">
                @if($rapport->statut === 'en_cours')
                    <a href="{{ route('rapports-hebdomadaires.edit', $rapport) }}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Modifier</a>
                @endif
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="fas fa-print"></i> Imprimer</button>
                <a href="{{ route('rapports.index', ['tab' => 'hebdomadaires']) }}" class="btn btn-secondary btn-sm">Retour</a>
            </div>
        </div>
        <div class="card-body">
            @if(session('success'))<div class="alert alert-success no-print">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger no-print">{{ session('error') }}</div>@endif

            <div class="rh-hero">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div>
                        <div class="text-uppercase" style="letter-spacing:.12em; font-size:.72rem; opacity:.85;">Synthèse hebdomadaire</div>
                        <h2>{{ $rapport->projet->nom ?? 'Projet' }}</h2>
                        <div class="meta">
                            Période {{ $rapport->date_debut?->format('d/m/Y') }} → {{ $rapport->date_fin?->format('d/m/Y') }}
                            · Généré le {{ $rapport->date_generation?->format('d/m/Y') }}
                            par {{ \App\Models\RapportHebdomadaire::userDisplayName($rapport->generateur) }}
                        </div>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-light text-dark" style="font-size:.85rem;">{{ $rapport->statut_label }}</span>
                        <div class="mt-2 small" style="opacity:.9;">Conducteur : {{ $rapport->conducteur_travaux ?: '—' }}</div>
                    </div>
                </div>
            </div>

            @if($isV2)
                <div class="rh-kpis">
                    <div class="rh-kpi"><div class="val">{{ $ind['nb_rj'] ?? 0 }}</div><div class="lbl">Rapports journaliers</div></div>
                    <div class="rh-kpi"><div class="val">{{ $ind['jours_ouvrables'] ?? 0 }}</div><div class="lbl">Jours ouvrables</div></div>
                    <div class="rh-kpi"><div class="val">{{ $ind['taux_couverture'] ?? 0 }}%</div><div class="lbl">Couverture RJ</div></div>
                    <div class="rh-kpi"><div class="val">{{ $ind['nb_reunions'] ?? 0 }}</div><div class="lbl">Réunions</div></div>
                    <div class="rh-kpi"><div class="val">{{ $ind['nb_receptions'] ?? 0 }}</div><div class="lbl">Réceptions</div></div>
                    <div class="rh-kpi"><div class="val">{{ $ind['nb_arrets'] ?? 0 }}</div><div class="lbl">Arrêts</div></div>
                    <div class="rh-kpi"><div class="val">{{ $ind['nb_incidents'] ?? 0 }}</div><div class="lbl">Incidents</div></div>
                    <div class="rh-kpi"><div class="val">{{ $ind['nb_lignes_travaux'] ?? $ind['nb_travaux'] ?? 0 }}</div><div class="lbl">Travaux</div></div>
                    <div class="rh-kpi"><div class="val">{{ $ind['nb_visiteurs'] ?? 0 }}</div><div class="lbl">Visiteurs</div></div>
                </div>

                <div class="rh-panel">
                    <h5><i class="fas fa-quote-left me-2"></i>Résumé exécutif</h5>
                    <div class="rh-narratif">{{ $contenu['narratif'] ?? '—' }}</div>
                </div>

                <div class="row">
                    <div class="col-lg-7">
                        <div class="rh-panel">
                            <h5><i class="fas fa-star me-2"></i>Faits marquants</h5>
                            @forelse($faits as $f)
                                <div class="rh-fact"><i class="fas fa-angle-right text-muted me-1"></i> {{ $f }}</div>
                            @empty
                                <div class="text-muted">Aucun fait marquant.</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="rh-panel">
                            <h5><i class="fas fa-bell me-2"></i>Alertes & points d’attention</h5>
                            @forelse($alertes as $a)
                                <div class="rh-alert {{ $a['niveau'] ?? 'info' }}">{{ $a['texte'] ?? '' }}</div>
                            @empty
                                <div class="text-muted">Aucune alerte.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="rh-panel">
                    <h5><i class="fas fa-calendar-week me-2"></i>Chronologie de la période</h5>
                    <div class="rh-timeline">
                        @foreach($chronologie as $day)
                            @php
                                $cls = !empty($day['locked']) ? 'lock' : (!empty($day['has_rj']) ? 'ok' : 'miss');
                            @endphp
                            <div class="rh-day {{ $cls }}" title="{{ $day['lock_reason'] ?? ($day['has_rj'] ? 'RJ présent' : 'Sans RJ') }}">
                                <div class="text-uppercase" style="opacity:.7;">{{ $day['jour'] }}</div>
                                <div class="d">{{ $day['date_fr'] }}</div>
                                <div>
                                    @if(!empty($day['locked']))
                                        <i class="fas fa-lock"></i>
                                    @elseif(!empty($day['has_rj']))
                                        <i class="fas fa-check text-success"></i>
                                    @else
                                        <i class="fas fa-minus text-warning"></i>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="small text-muted mt-2">
                        <span class="me-3"><i class="fas fa-check text-success"></i> RJ saisi</span>
                        <span class="me-3"><i class="fas fa-minus text-warning"></i> Jour ouvrable sans RJ</span>
                        <span><i class="fas fa-lock"></i> Dimanche / férié</span>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-5">
                        <div class="rh-panel">
                            <h5><i class="fas fa-cloud-sun me-2"></i>Climat de la semaine</h5>
                            @if(count($climats))
                                @php
                                    $palette = ['#033d71','#1a7a6d','#c9a227','#c45c26','#6c757d','#0dcaf0'];
                                @endphp
                                <div class="rh-climate-bar mb-3">
                                    @foreach($climats as $i => $c)
                                        <div class="rh-climate-seg" style="width:{{ $c['pct'] }}%; background:{{ $palette[$i % count($palette)] }};" title="{{ $c['label'] }} {{ $c['pct'] }}%"></div>
                                    @endforeach
                                </div>
                                @foreach($climats as $i => $c)
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:{{ $palette[$i % count($palette)] }};"></span> {{ $c['label'] }}</span>
                                        <strong>{{ $c['count'] }} ({{ $c['pct'] }}%)</strong>
                                    </div>
                                @endforeach
                            @else
                                <p class="text-muted mb-0">Pas de données climatiques sur la période.</p>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <div class="rh-panel">
                            <h5><i class="fas fa-users me-2"></i>Équipe & commentaire</h5>
                            <p class="mb-2"><strong>Conducteurs :</strong> {{ !empty($contenu['equipe']['conducteurs']) ? implode(', ', $contenu['equipe']['conducteurs']) : '—' }}</p>
                            <p class="mb-3"><strong>Chefs de chantier :</strong> {{ !empty($contenu['equipe']['chefs_chantier']) ? implode(', ', $contenu['equipe']['chefs_chantier']) : '—' }}</p>
                            <p class="mb-0"><strong>Commentaire du générateur :</strong><br>{{ $rapport->commentaire ?: '—' }}</p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="rh-panel">
                            <h5><i class="fas fa-handshake me-2"></i>Réunions ({{ count($contenu['reunions'] ?? []) }})</h5>
                            @forelse(($contenu['reunions'] ?? []) as $r)
                                <div class="rh-fact">
                                    <strong>{{ \Carbon\Carbon::parse($r['date'])->format('d/m') }}</strong>
                                    — {{ $r['type_reunion'] ?: 'Réunion' }}
                                    @if($r['lieu']) <span class="text-muted">({{ $r['lieu'] }})</span>@endif
                                    @if($r['commentaire'])<div class="small text-muted">{{ $r['commentaire'] }}</div>@endif
                                </div>
                            @empty
                                <div class="text-muted">Aucune réunion.</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="rh-panel">
                            <h5><i class="fas fa-clipboard-check me-2"></i>Réceptions ({{ count($contenu['receptions'] ?? []) }})</h5>
                            @forelse(($contenu['receptions'] ?? []) as $r)
                                <div class="rh-fact">
                                    <strong>{{ \Carbon\Carbon::parse($r['date'])->format('d/m') }}</strong>
                                    — {{ $r['ouvrage'] ?: 'Ouvrage' }}
                                    <span class="badge bg-light text-dark">{{ $r['receptionne'] ?: '—' }}</span>
                                    @if($r['details_reserves'])<div class="small text-muted">{{ $r['details_reserves'] }}</div>@endif
                                </div>
                            @empty
                                <div class="text-muted">Aucune réception.</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="rh-panel">
                            <h5><i class="fas fa-ban me-2"></i>Arrêts ({{ count($contenu['arrets'] ?? []) }})</h5>
                            @forelse(($contenu['arrets'] ?? []) as $r)
                                <div class="rh-fact">
                                    <strong>{{ \Carbon\Carbon::parse($r['date'])->format('d/m') }}</strong>
                                    — {{ $r['motif'] ?: 'Arrêt' }}
                                    <span class="small text-muted">({{ $r['demande_par'] ?: '—' }} / {{ $r['caractere'] ?: '—' }})</span>
                                </div>
                            @empty
                                <div class="text-muted">Aucun arrêt.</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="rh-panel">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i>Incidents / Accidents ({{ count($contenu['incidents'] ?? []) }})</h5>
                            @forelse(($contenu['incidents'] ?? []) as $r)
                                <div class="rh-fact">
                                    <strong>{{ \Carbon\Carbon::parse($r['date'])->format('d/m') }}</strong>
                                    — <span class="badge {{ strtolower((string)($r['type'] ?? '')) === 'accident' ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $r['type'] ?: 'événement' }}</span>
                                    {{ $r['lieu'] ?: '' }}
                                    @if($r['description'])<div class="small text-muted">{{ \Illuminate\Support\Str::limit($r['description'], 140) }}</div>@endif
                                </div>
                            @empty
                                <div class="text-muted">Aucun incident.</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="rh-panel">
                            @php
                                $travauxListe = collect($contenu['travaux'] ?? []);
                                $nbLignesTravaux = (int) ($ind['nb_lignes_travaux'] ?? $travauxListe->sum(fn ($t) => count($t['lignes'] ?? [])));
                                $travauxParCorps = $travauxListe->groupBy(fn ($r) => $r['corps_metier'] ?: 'Corps de métier');
                            @endphp
                            <h5>
                                <i class="fas fa-hard-hat me-2"></i>Travaux réalisés
                                ({{ $nbLignesTravaux ?: $travauxListe->count() }})
                            </h5>
                            <p class="small text-muted mb-2">
                                Format : Catégorie\Sous-catégorie\Rubrique\Commentaire\taux — par corps de métier et par jour.
                            </p>
                            @forelse($travauxParCorps as $corps => $itemsCorps)
                                <div class="rh-fact mb-3">
                                    <div class="fw-semibold mb-2">
                                        <i class="fas fa-briefcase me-1"></i>{{ $corps }}
                                    </div>
                                    @foreach($itemsCorps->groupBy('date') as $dateTravaux => $itemsJour)
                                        <div class="ms-1 mb-2">
                                            <div class="small fw-semibold text-primary mb-1">
                                                {{ \Carbon\Carbon::parse($dateTravaux)->format('d/m/Y') }}
                                                <span class="text-muted fw-normal">
                                                    · Ouvriers {{ (int) $itemsJour->sum('nbre_ouvriers') }}
                                                    / Aides {{ (int) $itemsJour->sum('nbre_aides') }}
                                                </span>
                                            </div>
                                            <ul class="list-unstyled mb-0 ms-2">
                                                @php $hasLigne = false; @endphp
                                                @foreach($itemsJour as $r)
                                                    @if(!empty($r['lignes']))
                                                        @foreach($r['lignes'] as $ligne)
                                                            @php $hasLigne = true; @endphp
                                                            <li class="small mb-1" style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; word-break: break-word;">
                                                                {{ $ligne['chemin'] ?? '' }}
                                                            </li>
                                                        @endforeach
                                                    @elseif(!empty($r['travaux_executes']))
                                                        @php $hasLigne = true; @endphp
                                                        <li class="small mb-1">
                                                            {{ $r['travaux_executes'] }}
                                                            @if(isset($r['taux_realisation']) && $r['taux_realisation'] !== null)
                                                                <span class="badge bg-warning text-dark">{{ number_format((float) $r['taux_realisation'], 1, ',', ' ') }} %</span>
                                                            @endif
                                                        </li>
                                                    @endif
                                                @endforeach
                                                @unless($hasLigne)
                                                    <li class="small text-muted">Aucune rubrique détaillée.</li>
                                                @endunless
                                            </ul>
                                        </div>
                                    @endforeach
                                </div>
                            @empty
                                <div class="text-muted">Aucun travail renseigné.</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="rh-panel">
                            <h5><i class="fas fa-user-friends me-2"></i>Visiteurs ({{ count($contenu['visiteurs'] ?? []) }})</h5>
                            @forelse(($contenu['visiteurs'] ?? []) as $r)
                                <div class="rh-fact">
                                    <strong>{{ \Carbon\Carbon::parse($r['date'])->format('d/m') }}</strong>
                                    — {{ $r['nom'] ?: 'Visiteur' }}
                                    <span class="small text-muted">({{ $r['entreprise'] ?: '—' }} · {{ $r['fonction'] ?: '—' }})</span>
                                    @if(!empty($r['motif']))
                                        <div class="small text-muted">{{ \Illuminate\Support\Str::limit($r['motif'], 120) }}</div>
                                    @endif
                                </div>
                            @empty
                                <div class="text-muted">Aucun visiteur.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            @else
                {{-- Anciens rapports générés avant la synthèse v2 --}}
                <div class="alert alert-info">
                    Ce rapport a été généré avant le moteur de synthèse enrichi.
                    @if($rapport->statut === 'en_cours')
                        Vous pouvez le régénérer depuis <a href="{{ route('rapports-hebdomadaires.edit', $rapport) }}">Modifier</a>.
                    @endif
                </div>
                <h5>Rapports journaliers ({{ $contenu['nb_rapports_journaliers'] ?? 0 }})</h5>
                @if(!empty($contenu['resume']))
                    <ul class="list-group">
                        @foreach($contenu['resume'] as $rj)
                            <li class="list-group-item d-flex justify-content-between">
                                <span>{{ \Carbon\Carbon::parse($rj['date'])->format('d/m/Y') }} — {{ $rj['conducteur'] ?: 'Conducteur N/A' }}</span>
                                <span class="badge bg-secondary">{{ $rj['statut'] ?? '' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-muted">Aucun rapport journalier sur la période.</p>
                @endif
            @endif

            <div class="small text-muted mt-3 no-print">
                Workflow : En cours → Soumis (RT) → Approuvé → Diffusé
                @if($rapport->date_soumission) · Soumis le {{ $rapport->date_soumission->format('d/m/Y') }} @endif
                @if($rapport->date_approbation) · Approuvé le {{ $rapport->date_approbation->format('d/m/Y') }}
                    par {{ \App\Models\RapportHebdomadaire::userDisplayName($rapport->approbateur) }} @endif
                @if($rapport->date_diffusion) · Diffusé le {{ $rapport->date_diffusion->format('d/m/Y') }} @endif
            </div>
        </div>
    </div>
</div>
@endsection
