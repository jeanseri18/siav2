@php
    $rapport = $rapport ?? null;
    $libelleContrat = function ($c) {
        $ref = trim((string) ($c->ref_contrat ?? ''));
        $nom = trim((string) ($c->nom_contrat ?? ''));
        if ($ref !== '' && $nom !== '') {
            return $ref.' — '.$nom;
        }

        return $ref !== '' ? $ref : ($nom !== '' ? $nom : ('Contrat #'.$c->id));
    };
    $chefsParContrat = [];
    $contratOptsHtml = '';
    foreach ($contrats as $c) {
        $chef = $c->chefChantier;
        $chefsParContrat[$c->id] = [
            'nom' => $chef->nom ?? '',
            'prenom' => $chef->prenom ?? '',
            'email' => $chef->email ?? '',
            'contact' => $chef->telephone ?? '',
        ];
        $contratOptsHtml .= '<option value="'.e($c->id).'">'.e($libelleContrat($c)).'</option>';
    }
    $corpsMetiers = $corpsMetiers ?? collect();
    $conducteurAuto = $conducteurAuto ?? ($rapport->conducteur_travaux ?? '');
    $chefsChantier = $chefsChantier ?? collect();
    $creePar = $creePar ?? ($rapport?->createdBy ?? auth()->user());
    $creeParLabel = $creePar
        ? (trim(($creePar->prenom ?? '').' '.($creePar->nom ?? '')) ?: ($creePar->email ?? '—'))
        : '—';
    $climats = old('conditions_climatiques', $rapport->conditions_climatiques ?? []);
    if (is_string($climats)) {
        $climats = [$climats];
    }
    $climatChoisi = old('condition_climatique', $climats[0] ?? '');
    $optionsClimat = [
        'Ensoleillé',
        'Pluvieux (sans arrêt travaux)',
        'Nuageux (sans pluie)',
        'Pluvieux orageux (arrêt des travaux)',
    ];
    $climatOrageux = 'Pluvieux orageux (arrêt des travaux)';
    $pluieDebut = old('pluie_heure_debut', isset($rapport->pluie_heure_debut) ? \Illuminate\Support\Str::substr((string) $rapport->pluie_heure_debut, 0, 5) : '');
    $pluieFin = old('pluie_heure_fin', isset($rapport->pluie_heure_fin) ? \Illuminate\Support\Str::substr((string) $rapport->pluie_heure_fin, 0, 5) : '');
    $typesReunion = ['Planifié', 'Extraordinaire', 'Autre'];
    $mapTypeReunion = [
        'chantier planifié' => 'Planifié',
        'extraordinaire (chantier)' => 'Extraordinaire',
        'autre' => 'Autre',
    ];
    $receptionneOpts = ['Réceptionné sans réserve', 'Réceptionné avec réserve', 'Refusé'];
    $mapReceptionne = [
        'sans réserve' => 'Réceptionné sans réserve',
        'avec réserve' => 'Réceptionné avec réserve',
        'non' => 'Refusé',
    ];
    $demandeParOpts = ['Le maitre d\'ouvrage (Client)', 'Le bureau de contrôle', 'SIA', 'Autre'];
    $mapDemandePar = [
        'Maitre d\'ouvrage (client)' => 'Le maitre d\'ouvrage (Client)',
        'bureau de contrôle' => 'Le bureau de contrôle',
    ];
    $caractereOpts = ['Temporaire', 'Définitif', 'Résiliation', 'Abandon'];
    $mapCaractere = [
        'temporaire' => 'Temporaire',
        'definitif' => 'Définitif',
        'resiliation' => 'Résiliation',
        'abandon' => 'Abandon',
    ];
    $typeIncidentOpts = ['Incident', 'Accident'];
    $mapTypeIncident = [
        'incident' => 'Incident',
        'accident' => 'Accident',
    ];
    $blessuresOpts = ['Coupure', 'Fracture', 'Brûlure', 'Malaise'];
    $mapBlessures = [
        'coupure' => 'Coupure',
        'fracture' => 'Fracture',
        'brulure' => 'Brûlure',
        'brûlure' => 'Brûlure',
        'malaise' => 'Malaise',
    ];
    $ouiNonOpts = ['Oui' => '1', 'Non' => '0'];
    $materiauxOpts = ['OUI', 'Partiel', 'NON'];
    $entrepriseVisiteurOpts = ['Maitre d\'ouvrage', 'bureau de contrôle', 'SIA', 'Autre'];

    $reunions = old('reunions', $rapport?->reunions?->toArray() ?? [['type_reunion' => '']]);
    $receptions = old('receptions', $rapport?->receptions?->toArray() ?? [['ouvrage' => '']]);
    $arrets = old('arrets', $rapport?->arrets?->toArray() ?? [['motif' => '']]);
    $incidents = old('incidents', $rapport?->incidents?->toArray() ?? [['description' => '']]);
    $travaux = old('travaux', $rapport?->travaux?->toArray() ?? [['travaux_executes' => '']]);
    $visiteurs = old('visiteurs', $rapport?->visiteurs?->toArray() ?? [['nom' => '']]);
@endphp

<style>
.rj-nav {
    position: sticky; top: 0; z-index: 20;
    background: #fff; border: 1px solid #e5e7eb; border-radius: .5rem;
    padding: .65rem .75rem; margin-bottom: 1.25rem;
    display: flex; flex-wrap: wrap; gap: .4rem;
}
.rj-nav a {
    font-size: .78rem; font-weight: 600; text-decoration: none;
    padding: .35rem .65rem; border-radius: 999px; color: #1f2937;
    border: 1px solid transparent; white-space: nowrap;
}
.rj-nav a:hover { filter: brightness(.96); }
.rj-section {
    border: 1px solid transparent; border-radius: .75rem;
    margin-bottom: 1.25rem; overflow: hidden;
    box-shadow: 0 1px 2px rgba(15,23,42,.06);
}
.rj-section-head {
    display: flex; align-items: center; gap: .75rem;
    padding: .85rem 1.1rem; color: #fff; font-weight: 700;
    letter-spacing: .02em; text-transform: uppercase; font-size: .95rem;
}
.rj-section-head .rj-ico {
    width: 2rem; height: 2rem; border-radius: .5rem;
    background: rgba(255,255,255,.2); display: inline-flex;
    align-items: center; justify-content: center;
}
.rj-section-body { padding: 1rem 1.1rem 1.15rem; background: #fff; }
.rj-section-hint { font-size: .85rem; color: #64748b; margin-bottom: .85rem; }
.rj-row-card {
    border: 1px dashed #cbd5e1; border-radius: .5rem;
    padding: .85rem; margin-bottom: .65rem; background: #fafafa;
}
.rj-sec-identite { --rj: #334155; }
.rj-sec-reunion { --rj: #4f46e5; }
.rj-sec-reception { --rj: #0d9488; }
.rj-sec-climat { --rj: #0284c7; }
.rj-sec-arret { --rj: #ea580c; }
.rj-sec-incident { --rj: #dc2626; }
.rj-sec-travaux { --rj: #ca8a04; }
.rj-sec-visiteurs { --rj: #16a34a; }
.rj-sec-identite .rj-section-head,
.rj-sec-reunion .rj-section-head,
.rj-sec-reception .rj-section-head,
.rj-sec-climat .rj-section-head,
.rj-sec-arret .rj-section-head,
.rj-sec-incident .rj-section-head,
.rj-sec-travaux .rj-section-head,
.rj-sec-visiteurs .rj-section-head { background: var(--rj); }
.rj-nav a.nav-identite { background: #e2e8f0; }
.rj-nav a.nav-reunion { background: #e0e7ff; color: #3730a3; }
.rj-nav a.nav-reception { background: #ccfbf1; color: #115e59; }
.rj-nav a.nav-climat { background: #e0f2fe; color: #075985; }
.rj-nav a.nav-arret { background: #ffedd5; color: #9a3412; }
.rj-nav a.nav-incident { background: #fee2e2; color: #991b1b; }
.rj-nav a.nav-travaux { background: #fef9c3; color: #854d0e; }
.rj-nav a.nav-visiteurs { background: #dcfce7; color: #166534; }
.rj-climat-grid { display: flex; flex-wrap: wrap; gap: .75rem 1.25rem; }
.rj-climat-grid label {
    display: inline-flex; align-items: center; gap: .4rem;
    padding: .45rem .75rem; border-radius: .5rem; background: #f0f9ff;
    border: 1px solid #bae6fd; cursor: pointer;
}
.rj-pluie-heures {
    display: inline-flex; align-items: center; gap: .5rem;
    padding: .35rem .6rem; border: 2px solid #2563eb; border-radius: .5rem; background: #eff6ff;
}
.rj-pluie-heures input { min-width: 120px; }
</style>

<nav class="rj-nav" aria-label="Sections du rapport">
    <a class="nav-identite" href="#rj-identite">1. Identité</a>
    <a class="nav-reunion" href="#rj-reunion">2. Réunion</a>
    <a class="nav-reception" href="#rj-reception">3. Réception</a>
    <a class="nav-climat" href="#rj-climat">4. Climat</a>
    <a class="nav-arret" href="#rj-arret">5. Arrêt</a>
    <a class="nav-incident" href="#rj-incident">6. Incident</a>
    <a class="nav-travaux" href="#rj-travaux">7. Travaux réalisés</a>
    <a class="nav-visiteurs" href="#rj-visiteurs">8. Visiteurs</a>
</nav>

{{-- IDENTITÉ --}}
<section id="rj-identite" class="rj-section rj-sec-identite">
    <div class="rj-section-head"><span class="rj-ico"><i class="fas fa-id-card"></i></span> Identité du rapport</div>
    <div class="rj-section-body">
        <div class="row">
            <div class="col-md-3">
                <div class="form-group mb-3">
                    <label class="form-label">Date du rapport <span class="text-danger">*</span></label>
                    <input type="date" name="date_rapport" class="form-control"
                           value="{{ old('date_rapport', optional($rapport?->date_rapport)->format('Y-m-d') ?? date('Y-m-d')) }}" required>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group mb-3">
                    <label class="form-label">Conducteur des travaux</label>
                    <input type="text" class="form-control bg-light" value="{{ $conducteurAuto ?: '—' }}" readonly
                           title="Renseigné automatiquement depuis le projet">
                    <div class="form-text">Automatique (projet)</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group mb-3">
                    <label class="form-label">Créé par</label>
                    <input type="text" class="form-control bg-light" value="{{ $creeParLabel }}" readonly>
                    <div class="form-text">Automatique</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group mb-3">
                    <label class="form-label">Statut</label>
                    <select name="statut" class="form-select">
                        @foreach(['brouillon' => 'Brouillon', 'soumis' => 'Soumis', 'approuve' => 'Approuvé', 'valide' => 'Validé'] as $val => $label)
                            <option value="{{ $val }}" {{ old('statut', $rapport->statut ?? 'brouillon') === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="mt-2">
            <label class="form-label mb-2">Chefs chantier du projet</label>
            @if($chefsChantier->isEmpty())
                <div class="alert alert-light border mb-0 py-2 small">
                    Aucun chef chantier renseigné sur les contrats de ce projet.
                </div>
            @else
                <div class="row g-2">
                    @foreach($chefsChantier as $chef)
                        <div class="col-md-6">
                            <div class="border rounded p-2 h-100" style="background:#fff7ed;border-color:#fdba74!important;">
                                <div class="fw-semibold">{{ $chef['nom'] ?: 'Chef chantier' }}</div>
                                <div class="small text-muted">
                                    @if(!empty($chef['telephone']))<div><i class="fas fa-phone me-1"></i>{{ $chef['telephone'] }}</div>@endif
                                    @if(!empty($chef['email']))<div><i class="fas fa-envelope me-1"></i>{{ $chef['email'] }}</div>@endif
                                    @if(!empty($chef['contrats']))
                                        <div><i class="fas fa-file-contract me-1"></i>{{ implode(', ', $chef['contrats']) }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="form-text mt-1">Automatique — issus des contrats du projet</div>
            @endif
        </div>
    </div>
</section>

{{-- RÉUNION --}}
<section id="rj-reunion" class="rj-section rj-sec-reunion">
    <div class="rj-section-head"><span class="rj-ico"><i class="fas fa-users"></i></span> Réunion</div>
    <div class="rj-section-body">
        <p class="rj-section-hint">Type, lieu, horaires, participants et commentaire sur l’ordre du jour.</p>
        <div id="reunions-wrap">
            @foreach($reunions as $i => $r)
                <div class="rj-row-card reunion-row">
                    <div class="row">
                        @php
                            $typeReunionVal = $r['type_reunion'] ?? '';
                            $typeReunionVal = $mapTypeReunion[$typeReunionVal] ?? $typeReunionVal;
                        @endphp
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Type de réunion</label>
                            <select name="reunions[{{ $i }}][type_reunion]" class="form-select">
                                <option value="">Sélectionner</option>
                                @foreach($typesReunion as $opt)
                                    <option value="{{ $opt }}" {{ $typeReunionVal === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Lieu</label>
                            <input type="text" name="reunions[{{ $i }}][lieu]" class="form-control" placeholder="Lieu" value="{{ $r['lieu'] ?? '' }}">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label small mb-0">Heure de début</label>
                            <input type="time" name="reunions[{{ $i }}][heure_debut]" class="form-control"
                                   value="{{ isset($r['heure_debut']) ? \Illuminate\Support\Str::substr($r['heure_debut'], 0, 5) : '' }}">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label small mb-0">Heure de fin</label>
                            <input type="time" name="reunions[{{ $i }}][heure_fin]" class="form-control"
                                   value="{{ isset($r['heure_fin']) ? \Illuminate\Support\Str::substr($r['heure_fin'], 0, 5) : '' }}">
                        </div>
                        <div class="col-md-12 mb-2">
                            <textarea name="reunions[{{ $i }}][participants]" class="form-control" rows="1"
                                      placeholder="Participants (MO, BC, conducteur, chef chantier, autres…)">{{ $r['participants'] ?? '' }}</textarea>
                        </div>
                        <div class="col-md-12">
                            <textarea name="reunions[{{ $i }}][commentaire]" class="form-control" rows="1"
                                      placeholder="Commentaire (ordre du jour / contenu)">{{ $r['commentaire'] ?? '' }}</textarea>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addBlock('reunions')">+ Réunion</button>
    </div>
</section>

{{-- RÉCEPTION --}}
<section id="rj-reception" class="rj-section rj-sec-reception">
    <div class="rj-section-head"><span class="rj-ico"><i class="fas fa-clipboard-check"></i></span> Réception</div>
    <div class="rj-section-body">
        <p class="rj-section-hint">Plusieurs réceptions possibles (contrats / ouvrages différents) dans le même rapport.</p>
        <div id="receptions-wrap">
            @foreach($receptions as $i => $r)
                <div class="rj-row-card reception-row">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Contrat</label>
                            <select name="receptions[{{ $i }}][contrat_id]" class="form-select">
                                <option value="">Sélectionner</option>
                                @foreach($contrats as $c)
                                    <option value="{{ $c->id }}" {{ (string)($r['contrat_id'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $libelleContrat($c) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <input type="text" name="receptions[{{ $i }}][representant_mo]" class="form-control" placeholder="Représentant maître d'ouvrage" value="{{ $r['representant_mo'] ?? '' }}">
                        </div>
                        <div class="col-md-3 mb-2">
                            <input type="text" name="receptions[{{ $i }}][representant_bc]" class="form-control" placeholder="Représentant bureau de contrôle" value="{{ $r['representant_bc'] ?? '' }}">
                        </div>
                        <div class="col-md-3 mb-2">
                            <input type="text" name="receptions[{{ $i }}][representant_sia]" class="form-control" placeholder="Représentant SIA" value="{{ $r['representant_sia'] ?? '' }}">
                        </div>
                        <div class="col-md-4 mb-2">
                            <input type="text" name="receptions[{{ $i }}][ouvrage]" class="form-control" placeholder="Ouvrage concerné" value="{{ $r['ouvrage'] ?? '' }}">
                        </div>
                        @php
                            $receptionneVal = $r['receptionne'] ?? '';
                            $receptionneVal = $mapReceptionne[$receptionneVal] ?? $receptionneVal;
                        @endphp
                        <div class="col-md-4 mb-2">
                            <label class="form-label small mb-0">Réceptionné</label>
                            <select name="receptions[{{ $i }}][receptionne]" class="form-select">
                                <option value="">Sélectionner</option>
                                @foreach($receptionneOpts as $opt)
                                    <option value="{{ $opt }}" {{ $receptionneVal === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label small mb-0">Heure de début</label>
                            <input type="time" name="receptions[{{ $i }}][heure_debut]" class="form-control" value="{{ isset($r['heure_debut']) ? \Illuminate\Support\Str::substr($r['heure_debut'], 0, 5) : '' }}">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label small mb-0">Heure de fin</label>
                            <input type="time" name="receptions[{{ $i }}][heure_fin]" class="form-control" value="{{ isset($r['heure_fin']) ? \Illuminate\Support\Str::substr($r['heure_fin'], 0, 5) : '' }}">
                        </div>
                        <div class="col-md-12">
                            <textarea name="receptions[{{ $i }}][details_reserves]" class="form-control" rows="1"
                                      placeholder="Réserves ou motifs de refus">{{ $r['details_reserves'] ?? '' }}</textarea>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-outline-teal" style="border-color:#0d9488;color:#0d9488" onclick="addBlock('receptions')">+ Réception</button>
    </div>
</section>

{{-- CONDITIONS CLIMATIQUES --}}
<section id="rj-climat" class="rj-section rj-sec-climat">
    <div class="rj-section-head"><span class="rj-ico"><i class="fas fa-cloud-sun"></i></span> Conditions climatiques</div>
    <div class="rj-section-body">
        <p class="rj-section-hint">Un seul choix possible.</p>
        <div class="rj-climat-grid">
            @foreach($optionsClimat as $opt)
                <label>
                    <input type="radio" class="form-check-input js-climat-radio" name="condition_climatique" value="{{ $opt }}"
                        {{ $climatChoisi === $opt ? 'checked' : '' }}>
                    {{ $opt }}
                </label>
            @endforeach
            <div id="pluie-heures" class="rj-pluie-heures" style="{{ $climatChoisi === $climatOrageux ? '' : 'display:none;' }}">
                <label class="mb-0">
                    Début pluie
                    <input type="time" name="pluie_heure_debut" id="pluie_heure_debut" class="form-control form-control-sm" value="{{ $pluieDebut }}" {{ $climatChoisi === $climatOrageux ? 'required' : '' }}>
                </label>
                <label class="mb-0">
                    Fin pluie
                    <input type="time" name="pluie_heure_fin" id="pluie_heure_fin" class="form-control form-control-sm" value="{{ $pluieFin }}" {{ $climatChoisi === $climatOrageux ? 'required' : '' }}>
                </label>
            </div>
        </div>
        <script>
        document.querySelectorAll('.js-climat-radio').forEach(function (radio) {
            radio.addEventListener('change', function () {
                const orageux = this.value === @json($climatOrageux);
                const box = document.getElementById('pluie-heures');
                const debut = document.getElementById('pluie_heure_debut');
                const fin = document.getElementById('pluie_heure_fin');
                box.style.display = orageux ? '' : 'none';
                debut.required = orageux;
                fin.required = orageux;
                if (!orageux) { debut.value = ''; fin.value = ''; }
            });
        });
        </script>
    </div>
</section>

{{-- ARRÊT DES TRAVAUX --}}
<section id="rj-arret" class="rj-section rj-sec-arret">
    <div class="rj-section-head"><span class="rj-ico"><i class="fas fa-hand-paper"></i></span> Arrêt des travaux</div>
    <div class="rj-section-body">
        <p class="rj-section-hint">Plusieurs arrêts possibles (contrats différents) dans le même rapport.</p>
        <div id="arrets-wrap">
            @foreach($arrets as $i => $r)
                <div class="rj-row-card arret-row">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Contrat</label>
                            <select name="arrets[{{ $i }}][contrat_id]" class="form-select">
                                <option value="">Sélectionner</option>
                                @foreach($contrats as $c)
                                    <option value="{{ $c->id }}" {{ (string)($r['contrat_id'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $libelleContrat($c) }}</option>
                                @endforeach
                            </select>
                        </div>
                        @php
                            $demandeParVal = $r['demande_par'] ?? '';
                            $demandeParVal = $mapDemandePar[$demandeParVal] ?? $demandeParVal;
                        @endphp
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Demandé par</label>
                            <select name="arrets[{{ $i }}][demande_par]" class="form-select">
                                <option value="">Sélectionner</option>
                                @foreach($demandeParOpts as $opt)
                                    <option value="{{ $opt }}" {{ $demandeParVal === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <input type="text" name="arrets[{{ $i }}][demande_par_autre]" class="form-control" placeholder="Si Autre, préciser" value="{{ $r['demande_par_autre'] ?? '' }}">
                        </div>
                        @php
                            $caractereVal = $r['caractere'] ?? '';
                            $caractereVal = $mapCaractere[$caractereVal] ?? $caractereVal;
                        @endphp
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Caractère</label>
                            <select name="arrets[{{ $i }}][caractere]" class="form-select">
                                <option value="">Sélectionner</option>
                                @foreach($caractereOpts as $opt)
                                    <option value="{{ $opt }}" {{ $caractereVal === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Heure de début</label>
                            <input type="time" name="arrets[{{ $i }}][heure_debut]" class="form-control" value="{{ isset($r['heure_debut']) ? \Illuminate\Support\Str::substr($r['heure_debut'], 0, 5) : '' }}">
                        </div>
                        <div class="col-md-9 mb-2">
                            <label class="form-label small mb-0">Motif de l'arrêt</label>
                            <textarea name="arrets[{{ $i }}][motif]" class="form-control" rows="1" placeholder="Motif de l'arrêt">{{ $r['motif'] ?? '' }}</textarea>
                        </div>
                        <div class="col-md-8 mb-2">
                            <label class="form-label small mb-0">Condition de reprise</label>
                            <textarea name="arrets[{{ $i }}][condition_reprise]" class="form-control" rows="1" placeholder="Condition à remplir pour reprise">{{ $r['condition_reprise'] ?? '' }}</textarea>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label small mb-0">Heure de reprise</label>
                            <input type="time" name="arrets[{{ $i }}][heure_reprise]" class="form-control" value="{{ isset($r['heure_reprise']) ? \Illuminate\Support\Str::substr($r['heure_reprise'], 0, 5) : '' }}">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-outline-warning" onclick="addBlock('arrets')">+ Arrêt</button>
    </div>
</section>

{{-- INCIDENT / ACCIDENT --}}
<section id="rj-incident" class="rj-section rj-sec-incident">
    <div class="rj-section-head"><span class="rj-ico"><i class="fas fa-exclamation-triangle"></i></span> Incident / Accident</div>
    <div class="rj-section-body">
        <p class="rj-section-hint">Faits, personnes concernées, blessures, dégâts et prise en charge.</p>
        <div id="incidents-wrap">
            @foreach($incidents as $i => $r)
                <div class="rj-row-card incident-row">
                    <div class="row">
                        <div class="col-md-2 mb-2">
                            <label class="form-label small mb-0">Heure exacte</label>
                            <input type="time" name="incidents[{{ $i }}][heure_exacte]" class="form-control" value="{{ isset($r['heure_exacte']) ? \Illuminate\Support\Str::substr($r['heure_exacte'], 0, 5) : '' }}">
                        </div>
                        <div class="col-md-3 mb-2">
                            <input type="text" name="incidents[{{ $i }}][lieu]" class="form-control" placeholder="Lieu (périmètre)" value="{{ $r['lieu'] ?? '' }}">
                        </div>
                        @php
                            $typeIncidentVal = $r['type'] ?? '';
                            $typeIncidentVal = $mapTypeIncident[$typeIncidentVal] ?? $typeIncidentVal;
                        @endphp
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Type</label>
                            <select name="incidents[{{ $i }}][type]" class="form-select">
                                <option value="">Sélectionner</option>
                                @foreach($typeIncidentOpts as $opt)
                                    <option value="{{ $opt }}" {{ $typeIncidentVal === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-2">
                            <input type="text" name="incidents[{{ $i }}][personnes]" class="form-control" placeholder="Personnes concernées" value="{{ $r['personnes'] ?? '' }}">
                        </div>
                        <div class="col-md-12 mb-2">
                            <textarea name="incidents[{{ $i }}][description]" class="form-control" rows="2" placeholder="Description des faits / circonstances">{{ $r['description'] ?? '' }}</textarea>
                        </div>
                        @php
                            $blessureVal = $r['nature_blessures'] ?? '';
                            $blessureVal = $mapBlessures[$blessureVal] ?? $blessureVal;
                        @endphp
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Nature des blessures</label>
                            <select name="incidents[{{ $i }}][nature_blessures]" class="form-select">
                                <option value="">Sélectionner</option>
                                @foreach($blessuresOpts as $opt)
                                    <option value="{{ $opt }}" {{ $blessureVal === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Dégâts matériels</label>
                            <input type="text" name="incidents[{{ $i }}][degats_materiels]" class="form-control" placeholder="Préciser" value="{{ $r['degats_materiels'] ?? '' }}">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label small mb-0">Premiers soins</label>
                            <select name="incidents[{{ $i }}][premiers_soins]" class="form-select">
                                <option value="">Sélectionner</option>
                                @foreach($ouiNonOpts as $label => $val)
                                    <option value="{{ $val }}" {{ (string)($r['premiers_soins'] ?? '') === (string)$val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label small mb-0">Prise en charge médicale</label>
                            <select name="incidents[{{ $i }}][prise_en_charge_medicale]" class="form-select">
                                <option value="">Sélectionner</option>
                                @foreach($ouiNonOpts as $label => $val)
                                    <option value="{{ $val }}" {{ (string)($r['prise_en_charge_medicale'] ?? '') === (string)$val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label small mb-0">Lieu prise en charge</label>
                            <input type="text" name="incidents[{{ $i }}][lieu_prise_en_charge]" class="form-control" placeholder="Préciser" value="{{ $r['lieu_prise_en_charge'] ?? '' }}">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-outline-danger" onclick="addBlock('incidents')">+ Incident</button>
    </div>
</section>

{{-- TRAVAUX RÉALISÉS --}}
<section id="rj-travaux" class="rj-section rj-sec-travaux">
    <div class="rj-section-head"><span class="rj-ico"><i class="fas fa-hard-hat"></i></span> Travaux réalisés</div>
    <div class="rj-section-body">
        <p class="rj-section-hint">
            Une ligne par corps de métier. Choisissez le contrat pour charger le chef chantier et le déboursé chantier
            (catégorie → sous-catégorie → rubrique → articles consommés). Les rubriques déclarées apparaissent ensuite
            dans « Travaux exécutés » avec commentaire et taux d’avancement.
        </p>
        <div id="travaux-wrap">
            @foreach($travaux as $i => $r)
                @php
                    $consos = $r['consommations_json'] ?? $r['consommations'] ?? [];
                    if (is_string($consos)) {
                        $consos = json_decode($consos, true) ?: [];
                    }
                    if (! is_array($consos)) {
                        $consos = [];
                    }
                @endphp
                <div class="rj-row-card travail-row" data-travail-index="{{ $i }}">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Contrat <span class="text-danger">*</span></label>
                            <select name="travaux[{{ $i }}][contrat_id]" class="form-select rj-contrat-select">
                                <option value="">Sélectionner</option>
                                @foreach($contrats as $c)
                                    <option value="{{ $c->id }}" {{ (string)($r['contrat_id'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $libelleContrat($c) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Corps de métier <span class="text-danger">*</span></label>
                            <select name="travaux[{{ $i }}][corps_metier_id]" class="form-select">
                                <option value="">Corps de métier</option>
                                @foreach($corpsMetiers as $cm)
                                    <option value="{{ $cm->id }}" {{ (string)($r['corps_metier_id'] ?? '') === (string)$cm->id ? 'selected' : '' }}>{{ $cm->nom }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Matériaux disponibles <span class="text-danger">*</span></label>
                            <select name="travaux[{{ $i }}][materiaux_disponible]" class="form-select">
                                <option value="">Matériaux</option>
                                @foreach($materiauxOpts as $opt)
                                    <option value="{{ $opt }}" {{ ($r['materiaux_disponible'] ?? '') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Taux de réalisation (%) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" max="100" name="travaux[{{ $i }}][taux_realisation]" class="form-control"
                                   value="{{ $r['taux_realisation'] ?? '' }}" placeholder="%">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Chef chantier — Nom</label>
                            <input type="text" name="travaux[{{ $i }}][chef_chantier_nom]" class="form-control" placeholder="Nom" value="{{ $r['chef_chantier_nom'] ?? '' }}" readonly>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Prénoms</label>
                            <input type="text" name="travaux[{{ $i }}][chef_chantier_prenom]" class="form-control" placeholder="Prénoms" value="{{ $r['chef_chantier_prenom'] ?? '' }}" readonly>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Email</label>
                            <input type="email" name="travaux[{{ $i }}][chef_chantier_email]" class="form-control" placeholder="Email" value="{{ $r['chef_chantier_email'] ?? '' }}" readonly>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Contact</label>
                            <input type="text" name="travaux[{{ $i }}][chef_chantier_contact]" class="form-control" placeholder="Contact" value="{{ $r['chef_chantier_contact'] ?? '' }}" readonly>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label small mb-0">Nbre ouvriers</label>
                            <input type="number" min="0" name="travaux[{{ $i }}][nbre_ouvriers]" class="form-control" placeholder="Nbre ouvriers" value="{{ $r['nbre_ouvriers'] ?? '' }}">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label small mb-0">Nbre aides</label>
                            <input type="number" min="0" name="travaux[{{ $i }}][nbre_aides]" class="form-control" placeholder="Nbre aides" value="{{ $r['nbre_aides'] ?? '' }}">
                        </div>

                        <div class="col-12 mt-2">
                            <div class="border rounded p-2 bg-white">
                                <div class="fw-semibold small mb-2" style="color:#854d0e;">
                                    <i class="fas fa-boxes me-1"></i>Consommation de matériaux (déboursé chantier)
                                </div>
                                <div class="row g-2 align-items-end rj-conso-builder">
                                    <div class="col-md-3">
                                        <label class="form-label small mb-0">Catégorie</label>
                                        <select class="form-select form-select-sm rj-cat" disabled>
                                            <option value="">Choisir un contrat…</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small mb-0">Sous-catégorie</label>
                                        <select class="form-select form-select-sm rj-sous" disabled>
                                            <option value="">—</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small mb-0">Rubrique</label>
                                        <select class="form-select form-select-sm rj-rub" disabled>
                                            <option value="">—</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <button type="button" class="btn btn-sm btn-outline-warning w-100 rj-add-conso" disabled>
                                            + Ajouter la rubrique
                                        </button>
                                    </div>
                                    <div class="col-12 rj-autre-wrap" style="display:none;">
                                        <label class="form-label small mb-0">Libellé de la tâche / rubrique (Autre) <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm rj-autre-libelle" maxlength="255" placeholder="Ex. : Nettoyage de chantier, reprise hors déboursé…">
                                        <div class="form-text small">Pour un travail sans consommation de matériaux ou hors déboursé chantier.</div>
                                    </div>
                                </div>
                                <div class="rj-articles-picker mt-2" style="display:none;"></div>
                                <div class="rj-consommations-list mt-2" data-initial='@json($consos)'></div>
                            </div>
                        </div>

                        <div class="col-12 mt-3">
                            <div class="fw-semibold small mb-2">Travaux exécutés</div>
                            <div class="rj-travaux-executes table-responsive">
                                <table class="table table-sm table-bordered mb-0 bg-white">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width:38%;">Catégorie / Sous-catégorie / Rubrique</th>
                                            <th>Commentaire</th>
                                            <th style="width:16%;">Taux d’avancement (%)</th>
                                            <th style="width:8%;"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="rj-exec-body">
                                        <tr class="rj-exec-empty"><td colspan="4" class="text-muted text-center small">Aucune rubrique déclarée pour les consommations.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-sm" style="border:1px solid #ca8a04;color:#854d0e;background:#fef9c3" onclick="addBlock('travaux')">+ Ligne travaux</button>
        @if($corpsMetiers->isEmpty())
            <div class="alert alert-warning mt-3 mb-0 py-2 small">
                Aucun corps de métier disponible : créez d’abord des prestations liées à un corps de métier sur les contrats du projet.
            </div>
        @endif
    </div>
</section>

{{-- VISITEURS --}}
<section id="rj-visiteurs" class="rj-section rj-sec-visiteurs">
    <div class="rj-section-head"><span class="rj-ico"><i class="fas fa-user-friends"></i></span> Visiteurs</div>
    <div class="rj-section-body">
        <p class="rj-section-hint">Identité, entreprise, durée, motif et observation de chaque visite.</p>
        <div id="visiteurs-wrap">
            @foreach($visiteurs as $i => $r)
                <div class="rj-row-card visiteur-row">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Contrat</label>
                            <select name="visiteurs[{{ $i }}][contrat_id]" class="form-select">
                                <option value="">Sélectionner</option>
                                @foreach($contrats as $c)
                                    <option value="{{ $c->id }}" {{ (string)($r['contrat_id'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $libelleContrat($c) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <input type="text" name="visiteurs[{{ $i }}][nom]" class="form-control" placeholder="Nom" value="{{ $r['nom'] ?? '' }}">
                        </div>
                        <div class="col-md-3 mb-2">
                            <input type="text" name="visiteurs[{{ $i }}][prenom]" class="form-control" placeholder="Prénom" value="{{ $r['prenom'] ?? '' }}">
                        </div>
                        <div class="col-md-3 mb-2">
                            <input type="text" name="visiteurs[{{ $i }}][fonction]" class="form-control" placeholder="Fonction" value="{{ $r['fonction'] ?? '' }}">
                        </div>
                        <div class="col-md-3 mb-2">
                            <select name="visiteurs[{{ $i }}][entreprise]" class="form-select">
                                <option value="">Entreprise</option>
                                @foreach($entrepriseVisiteurOpts as $opt)
                                    <option value="{{ $opt }}" {{ ($r['entreprise'] ?? '') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <input type="text" name="visiteurs[{{ $i }}][entreprise_autre]" class="form-control" placeholder="Si Autre, préciser" value="{{ $r['entreprise_autre'] ?? '' }}">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Heure de début</label>
                            <input type="time" name="visiteurs[{{ $i }}][heure_debut]" class="form-control" value="{{ isset($r['heure_debut']) ? \Illuminate\Support\Str::substr($r['heure_debut'], 0, 5) : '' }}">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small mb-0">Heure de fin</label>
                            <input type="time" name="visiteurs[{{ $i }}][heure_fin]" class="form-control" value="{{ isset($r['heure_fin']) ? \Illuminate\Support\Str::substr($r['heure_fin'], 0, 5) : '' }}">
                        </div>
                        <div class="col-md-6 mb-2">
                            <textarea name="visiteurs[{{ $i }}][motif]" class="form-control" rows="1" placeholder="Motif de la visite">{{ $r['motif'] ?? '' }}</textarea>
                        </div>
                        <div class="col-md-6 mb-2">
                            <textarea name="visiteurs[{{ $i }}][observation]" class="form-control" rows="1" placeholder="Observation">{{ $r['observation'] ?? '' }}</textarea>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="addBlock('visiteurs')">+ Visiteur</button>
    </div>
</section>

@push('scripts')
<script>
window._rjIdx = {
    reunions: {{ count($reunions) }},
    receptions: {{ count($receptions) }},
    arrets: {{ count($arrets) }},
    incidents: {{ count($incidents) }},
    travaux: {{ count($travaux) }},
    visiteurs: {{ count($visiteurs) }}
};
window._rjChefs = @json($chefsParContrat);
window._rjDebourseCache = {};
window._rjDebourseUrlTpl = @json(rtrim(request()->getBasePath(), '/').'/rapports-journaliers/debourse-hierarchie/__ID__');
window._rjContratOpts = @json($contratOptsHtml);
window._rjCorpsOpts = `@foreach($corpsMetiers as $cm)<option value="{{ $cm->id }}">{{ addslashes($cm->nom) }}</option>@endforeach`;

function rjEsc(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

function addBlock(type) {
    var i = window._rjIdx[type]++;
    var html = '';
    var contratOpts = window._rjContratOpts;
    var corpsOpts = window._rjCorpsOpts;

    if (type === 'reunions') {
        html = `<div class="rj-row-card reunion-row"><div class="row">
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Type de réunion</label><select name="reunions[${i}][type_reunion]" class="form-select"><option value="">Sélectionner</option><option>Planifié</option><option>Extraordinaire</option><option>Autre</option></select></div>
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Lieu</label><input type="text" name="reunions[${i}][lieu]" class="form-control" placeholder="Lieu"></div>
            <div class="col-md-2 mb-2"><label class="form-label small mb-0">Heure de début</label><input type="time" name="reunions[${i}][heure_debut]" class="form-control"></div>
            <div class="col-md-2 mb-2"><label class="form-label small mb-0">Heure de fin</label><input type="time" name="reunions[${i}][heure_fin]" class="form-control"></div>
            <div class="col-md-12 mb-2"><textarea name="reunions[${i}][participants]" class="form-control" rows="1" placeholder="Participants"></textarea></div>
            <div class="col-md-12"><textarea name="reunions[${i}][commentaire]" class="form-control" rows="1" placeholder="Commentaire"></textarea></div>
        </div></div>`;
    } else if (type === 'receptions') {
        html = `<div class="rj-row-card reception-row"><div class="row">
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Contrat</label><select name="receptions[${i}][contrat_id]" class="form-select"><option value="">Sélectionner</option>${contratOpts}</select></div>
            <div class="col-md-3 mb-2"><input type="text" name="receptions[${i}][representant_mo]" class="form-control" placeholder="Représentant maître d'ouvrage"></div>
            <div class="col-md-3 mb-2"><input type="text" name="receptions[${i}][representant_bc]" class="form-control" placeholder="Représentant bureau de contrôle"></div>
            <div class="col-md-3 mb-2"><input type="text" name="receptions[${i}][representant_sia]" class="form-control" placeholder="Représentant SIA"></div>
            <div class="col-md-4 mb-2"><input type="text" name="receptions[${i}][ouvrage]" class="form-control" placeholder="Ouvrage concerné"></div>
            <div class="col-md-4 mb-2"><label class="form-label small mb-0">Réceptionné</label><select name="receptions[${i}][receptionne]" class="form-select"><option value="">Sélectionner</option><option>Réceptionné sans réserve</option><option>Réceptionné avec réserve</option><option>Refusé</option></select></div>
            <div class="col-md-2 mb-2"><label class="form-label small mb-0">Heure de début</label><input type="time" name="receptions[${i}][heure_debut]" class="form-control"></div>
            <div class="col-md-2 mb-2"><label class="form-label small mb-0">Heure de fin</label><input type="time" name="receptions[${i}][heure_fin]" class="form-control"></div>
            <div class="col-md-12"><textarea name="receptions[${i}][details_reserves]" class="form-control" rows="1" placeholder="Réserves ou motifs de refus"></textarea></div>
        </div></div>`;
    } else if (type === 'arrets') {
        html = `<div class="rj-row-card arret-row"><div class="row">
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Contrat</label><select name="arrets[${i}][contrat_id]" class="form-select"><option value="">Sélectionner</option>${contratOpts}</select></div>
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Demandé par</label><select name="arrets[${i}][demande_par]" class="form-select"><option value="">Sélectionner</option><option>Le maitre d'ouvrage (Client)</option><option>Le bureau de contrôle</option><option>SIA</option><option>Autre</option></select></div>
            <div class="col-md-3 mb-2"><input type="text" name="arrets[${i}][demande_par_autre]" class="form-control" placeholder="Si Autre, préciser"></div>
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Caractère</label><select name="arrets[${i}][caractere]" class="form-select"><option value="">Sélectionner</option><option>Temporaire</option><option>Définitif</option><option>Résiliation</option><option>Abandon</option></select></div>
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Heure de début</label><input type="time" name="arrets[${i}][heure_debut]" class="form-control"></div>
            <div class="col-md-9 mb-2"><label class="form-label small mb-0">Motif de l'arrêt</label><textarea name="arrets[${i}][motif]" class="form-control" rows="1" placeholder="Motif de l'arrêt"></textarea></div>
            <div class="col-md-8 mb-2"><label class="form-label small mb-0">Condition de reprise</label><textarea name="arrets[${i}][condition_reprise]" class="form-control" rows="1" placeholder="Condition à remplir pour reprise"></textarea></div>
            <div class="col-md-4 mb-2"><label class="form-label small mb-0">Heure de reprise</label><input type="time" name="arrets[${i}][heure_reprise]" class="form-control"></div>
        </div></div>`;
    } else if (type === 'incidents') {
        html = `<div class="rj-row-card incident-row"><div class="row">
            <div class="col-md-2 mb-2"><label class="form-label small mb-0">Heure exacte</label><input type="time" name="incidents[${i}][heure_exacte]" class="form-control"></div>
            <div class="col-md-3 mb-2"><input type="text" name="incidents[${i}][lieu]" class="form-control" placeholder="Lieu (périmètre)"></div>
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Type</label><select name="incidents[${i}][type]" class="form-select"><option value="">Sélectionner</option><option>Incident</option><option>Accident</option></select></div>
            <div class="col-md-4 mb-2"><input type="text" name="incidents[${i}][personnes]" class="form-control" placeholder="Personnes concernées"></div>
            <div class="col-md-12 mb-2"><textarea name="incidents[${i}][description]" class="form-control" rows="2" placeholder="Description des faits"></textarea></div>
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Nature des blessures</label><select name="incidents[${i}][nature_blessures]" class="form-select"><option value="">Sélectionner</option><option>Coupure</option><option>Fracture</option><option>Brûlure</option><option>Malaise</option></select></div>
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Dégâts matériels</label><input type="text" name="incidents[${i}][degats_materiels]" class="form-control" placeholder="Préciser"></div>
            <div class="col-md-2 mb-2"><label class="form-label small mb-0">Premiers soins</label><select name="incidents[${i}][premiers_soins]" class="form-select"><option value="">Sélectionner</option><option value="1">Oui</option><option value="0">Non</option></select></div>
            <div class="col-md-2 mb-2"><label class="form-label small mb-0">Prise en charge médicale</label><select name="incidents[${i}][prise_en_charge_medicale]" class="form-select"><option value="">Sélectionner</option><option value="1">Oui</option><option value="0">Non</option></select></div>
            <div class="col-md-2 mb-2"><label class="form-label small mb-0">Lieu prise en charge</label><input type="text" name="incidents[${i}][lieu_prise_en_charge]" class="form-control" placeholder="Préciser"></div>
        </div></div>`;
    } else if (type === 'travaux') {
        html = buildTravailRowHtml(i, {});
    } else if (type === 'visiteurs') {
        html = `<div class="rj-row-card visiteur-row"><div class="row">
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Contrat</label><select name="visiteurs[${i}][contrat_id]" class="form-select"><option value="">Sélectionner</option>${contratOpts}</select></div>
            <div class="col-md-3 mb-2"><input type="text" name="visiteurs[${i}][nom]" class="form-control" placeholder="Nom"></div>
            <div class="col-md-3 mb-2"><input type="text" name="visiteurs[${i}][prenom]" class="form-control" placeholder="Prénom"></div>
            <div class="col-md-3 mb-2"><input type="text" name="visiteurs[${i}][fonction]" class="form-control" placeholder="Fonction"></div>
            <div class="col-md-3 mb-2"><select name="visiteurs[${i}][entreprise]" class="form-select"><option value="">Entreprise</option><option>Maitre d'ouvrage</option><option>bureau de contrôle</option><option>SIA</option><option>Autre</option></select></div>
            <div class="col-md-3 mb-2"><input type="text" name="visiteurs[${i}][entreprise_autre]" class="form-control" placeholder="Si Autre, préciser"></div>
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Heure de début</label><input type="time" name="visiteurs[${i}][heure_debut]" class="form-control"></div>
            <div class="col-md-3 mb-2"><label class="form-label small mb-0">Heure de fin</label><input type="time" name="visiteurs[${i}][heure_fin]" class="form-control"></div>
            <div class="col-md-6 mb-2"><textarea name="visiteurs[${i}][motif]" class="form-control" rows="1" placeholder="Motif de la visite"></textarea></div>
            <div class="col-md-6 mb-2"><textarea name="visiteurs[${i}][observation]" class="form-control" rows="1" placeholder="Observation"></textarea></div>
        </div></div>`;
    }
    document.getElementById(type + '-wrap').insertAdjacentHTML('beforeend', html);
    if (type === 'travaux') {
        var card = document.querySelector('#travaux-wrap .travail-row[data-travail-index="' + i + '"]');
        if (card) initTravailRow(card);
    }
}

function buildTravailRowHtml(i) {
    return `<div class="rj-row-card travail-row" data-travail-index="${i}"><div class="row">
        <div class="col-md-3 mb-2"><label class="form-label small mb-0">Contrat <span class="text-danger">*</span></label>
            <select name="travaux[${i}][contrat_id]" class="form-select rj-contrat-select"><option value="">Sélectionner</option>${window._rjContratOpts}</select></div>
        <div class="col-md-3 mb-2"><label class="form-label small mb-0">Corps de métier <span class="text-danger">*</span></label>
            <select name="travaux[${i}][corps_metier_id]" class="form-select"><option value="">Corps de métier</option>${window._rjCorpsOpts}</select></div>
        <div class="col-md-3 mb-2"><label class="form-label small mb-0">Matériaux disponibles <span class="text-danger">*</span></label>
            <select name="travaux[${i}][materiaux_disponible]" class="form-select"><option value="">Matériaux</option><option>OUI</option><option>Partiel</option><option>NON</option></select></div>
        <div class="col-md-3 mb-2"><label class="form-label small mb-0">Taux de réalisation (%) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0" max="100" name="travaux[${i}][taux_realisation]" class="form-control" placeholder="%"></div>
        <div class="col-md-3 mb-2"><label class="form-label small mb-0">Chef chantier — Nom</label>
            <input type="text" name="travaux[${i}][chef_chantier_nom]" class="form-control" placeholder="Nom" readonly></div>
        <div class="col-md-3 mb-2"><label class="form-label small mb-0">Prénoms</label>
            <input type="text" name="travaux[${i}][chef_chantier_prenom]" class="form-control" placeholder="Prénoms" readonly></div>
        <div class="col-md-3 mb-2"><label class="form-label small mb-0">Email</label>
            <input type="email" name="travaux[${i}][chef_chantier_email]" class="form-control" placeholder="Email" readonly></div>
        <div class="col-md-3 mb-2"><label class="form-label small mb-0">Contact</label>
            <input type="text" name="travaux[${i}][chef_chantier_contact]" class="form-control" placeholder="Contact" readonly></div>
        <div class="col-md-2 mb-2"><label class="form-label small mb-0">Nbre ouvriers</label>
            <input type="number" min="0" name="travaux[${i}][nbre_ouvriers]" class="form-control" placeholder="Nbre ouvriers"></div>
        <div class="col-md-2 mb-2"><label class="form-label small mb-0">Nbre aides</label>
            <input type="number" min="0" name="travaux[${i}][nbre_aides]" class="form-control" placeholder="Nbre aides"></div>
        <div class="col-12 mt-2"><div class="border rounded p-2 bg-white">
            <div class="fw-semibold small mb-2" style="color:#854d0e;"><i class="fas fa-boxes me-1"></i>Consommation de matériaux (déboursé chantier)</div>
            <div class="row g-2 align-items-end rj-conso-builder">
                <div class="col-md-3"><label class="form-label small mb-0">Catégorie</label><select class="form-select form-select-sm rj-cat" disabled><option value="">Choisir un contrat…</option></select></div>
                <div class="col-md-3"><label class="form-label small mb-0">Sous-catégorie</label><select class="form-select form-select-sm rj-sous" disabled><option value="">—</option></select></div>
                <div class="col-md-3"><label class="form-label small mb-0">Rubrique</label><select class="form-select form-select-sm rj-rub" disabled><option value="">—</option></select></div>
                <div class="col-md-3"><button type="button" class="btn btn-sm btn-outline-warning w-100 rj-add-conso" disabled>+ Ajouter la rubrique</button></div>
                <div class="col-12 rj-autre-wrap" style="display:none;">
                    <label class="form-label small mb-0">Libellé de la tâche / rubrique (Autre) <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm rj-autre-libelle" maxlength="255" placeholder="Ex. : Nettoyage de chantier, reprise hors déboursé…">
                    <div class="form-text small">Pour un travail sans consommation de matériaux ou hors déboursé chantier.</div>
                </div>
            </div>
            <div class="rj-articles-picker mt-2" style="display:none;"></div>
            <div class="rj-consommations-list mt-2" data-initial="[]"></div>
        </div></div>
        <div class="col-12 mt-3">
            <div class="fw-semibold small mb-2">Travaux exécutés</div>
            <div class="rj-travaux-executes table-responsive">
                <table class="table table-sm table-bordered mb-0 bg-white">
                    <thead class="table-light"><tr>
                        <th style="width:38%;">Catégorie / Sous-catégorie / Rubrique</th>
                        <th>Commentaire</th>
                        <th style="width:16%;">Taux d’avancement (%)</th>
                        <th style="width:8%;"></th>
                    </tr></thead>
                    <tbody class="rj-exec-body">
                        <tr class="rj-exec-empty"><td colspan="4" class="text-muted text-center small">Aucune rubrique déclarée pour les consommations.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div></div>`;
}

function remplirChefTravaux(select, seulementSiVide) {
    var card = select.closest('.travail-row');
    if (!card) return;
    var chef = (window._rjChefs || {})[select.value] || { nom: '', prenom: '', email: '', contact: '' };
    [
        ['chef_chantier_nom', 'nom'],
        ['chef_chantier_prenom', 'prenom'],
        ['chef_chantier_email', 'email'],
        ['chef_chantier_contact', 'contact']
    ].forEach(function (pair) {
        var input = card.querySelector('[name$="[' + pair[0] + ']"]');
        if (!input) return;
        if (seulementSiVide && input.value) return;
        input.value = chef[pair[1]] || '';
    });
}

function travailIndex(card) {
    return card.getAttribute('data-travail-index');
}

function getTravailState(card) {
    if (!card._rjState) {
        card._rjState = { categories: [], consommations: [], pendingArticles: [] };
    }
    return card._rjState;
}

function loadDebourseForCard(card, contratId) {
    var state = getTravailState(card);
    var catSel = card.querySelector('.rj-cat');
    var sousSel = card.querySelector('.rj-sous');
    var rubSel = card.querySelector('.rj-rub');
    var addBtn = card.querySelector('.rj-add-conso');
    var picker = card.querySelector('.rj-articles-picker');
    picker.style.display = 'none';
    picker.innerHTML = '';
    state.pendingArticles = [];
    sousSel.innerHTML = '<option value="">—</option>';
    rubSel.innerHTML = '<option value="">—</option>';
    sousSel.disabled = true;
    rubSel.disabled = true;
    addBtn.disabled = true;

    if (!contratId) {
        catSel.innerHTML = '<option value="">Choisir un contrat…</option>';
        catSel.disabled = true;
        state.categories = [];
        return Promise.resolve();
    }

    catSel.innerHTML = '<option value="">Chargement…</option>';
    catSel.disabled = true;

    var fetcher = window._rjDebourseCache[contratId]
        ? Promise.resolve(window._rjDebourseCache[contratId])
        : fetch(window._rjDebourseUrlTpl.replace('__ID__', contratId), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) { return r.json(); }).then(function (data) {
            window._rjDebourseCache[contratId] = data;
            return data;
        });

    return fetcher.then(function (data) {
        if (data.chef) {
            window._rjChefs[contratId] = data.chef;
            var sel = card.querySelector('.rj-contrat-select');
            if (sel) remplirChefTravaux(sel, false);
        }
        state.categories = data.categories || [];
        catSel.innerHTML = '<option value="">Sélectionner</option>';
        state.categories.forEach(function (c) {
            catSel.innerHTML += '<option value="' + c.id + '">' + rjEsc(c.nom) + '</option>';
        });
        catSel.innerHTML += '<option value="__autre__">Autre (hors déboursé / sans matériaux)</option>';
        catSel.disabled = false;
        hideAutreLibelle(card);
    }).catch(function () {
        catSel.innerHTML = '<option value="">Erreur de chargement</option>';
        catSel.innerHTML += '<option value="__autre__">Autre (hors déboursé / sans matériaux)</option>';
        catSel.disabled = false;
    });
}

function hideAutreLibelle(card) {
    var wrap = card.querySelector('.rj-autre-wrap');
    var input = card.querySelector('.rj-autre-libelle');
    if (wrap) wrap.style.display = 'none';
    if (input) input.value = '';
}

function showAutreLibelle(card) {
    var wrap = card.querySelector('.rj-autre-wrap');
    var input = card.querySelector('.rj-autre-libelle');
    if (wrap) wrap.style.display = 'block';
    if (input) {
        input.focus();
    }
}

function onCatChange(card) {
    var state = getTravailState(card);
    var catId = card.querySelector('.rj-cat').value;
    var sousSel = card.querySelector('.rj-sous');
    var rubSel = card.querySelector('.rj-rub');
    var addBtn = card.querySelector('.rj-add-conso');
    var picker = card.querySelector('.rj-articles-picker');
    picker.style.display = 'none';
    picker.innerHTML = '';
    state.pendingArticles = [];
    state.pendingMeta = null;
    rubSel.innerHTML = '<option value="">—</option>';
    rubSel.disabled = true;
    addBtn.disabled = true;
    sousSel.innerHTML = '<option value="">Sélectionner</option>';
    hideAutreLibelle(card);

    if (catId === '__autre__') {
        sousSel.innerHTML = '<option value="__autre__">Autre</option>';
        sousSel.value = '__autre__';
        sousSel.disabled = true;
        rubSel.innerHTML = '<option value="__autre__">Autre</option>';
        rubSel.value = '__autre__';
        rubSel.disabled = true;
        state.pendingMeta = {
            categorie_id: null, categorie_libelle: 'Autre',
            sous_categorie_id: null, sous_categorie_libelle: 'Autre',
            rubrique_id: null, rubrique_libelle: '',
            is_autre: true
        };
        showAutreLibelle(card);
        addBtn.disabled = false;
        return;
    }

    var cat = state.categories.find(function (c) { return String(c.id) === String(catId); });
    if (!cat) {
        sousSel.disabled = true;
        return;
    }
    (cat.sous_categories || []).forEach(function (s) {
        sousSel.innerHTML += '<option value="' + s.id + '">' + rjEsc(s.nom) + '</option>';
    });
    sousSel.disabled = false;
}

function onSousChange(card) {
    var state = getTravailState(card);
    var catId = card.querySelector('.rj-cat').value;
    var sousId = card.querySelector('.rj-sous').value;
    var rubSel = card.querySelector('.rj-rub');
    var addBtn = card.querySelector('.rj-add-conso');
    var picker = card.querySelector('.rj-articles-picker');
    picker.style.display = 'none';
    picker.innerHTML = '';
    state.pendingArticles = [];
    state.pendingMeta = null;
    addBtn.disabled = true;
    hideAutreLibelle(card);
    rubSel.innerHTML = '<option value="">Sélectionner</option>';
    var cat = state.categories.find(function (c) { return String(c.id) === String(catId); });
    var sous = cat ? (cat.sous_categories || []).find(function (s) { return String(s.id) === String(sousId); }) : null;
    if (!sous) {
        rubSel.disabled = true;
        return;
    }
    (sous.rubriques || []).forEach(function (r) {
        rubSel.innerHTML += '<option value="' + r.id + '">' + rjEsc(r.nom) + '</option>';
    });
    rubSel.innerHTML += '<option value="__autre__">Autre</option>';
    rubSel.disabled = false;
}

function onRubChange(card) {
    var state = getTravailState(card);
    var catId = card.querySelector('.rj-cat').value;
    var sousId = card.querySelector('.rj-sous').value;
    var rubId = card.querySelector('.rj-rub').value;
    var picker = card.querySelector('.rj-articles-picker');
    var addBtn = card.querySelector('.rj-add-conso');
    state.pendingArticles = [];
    state.pendingMeta = null;
    addBtn.disabled = true;
    hideAutreLibelle(card);
    if (!rubId) {
        picker.style.display = 'none';
        picker.innerHTML = '';
        return;
    }

    var cat = state.categories.find(function (c) { return String(c.id) === String(catId); });
    var sous = cat ? (cat.sous_categories || []).find(function (s) { return String(s.id) === String(sousId); }) : null;

    if (rubId === '__autre__') {
        picker.style.display = 'none';
        picker.innerHTML = '';
        state.pendingMeta = {
            categorie_id: cat ? cat.id : null,
            categorie_libelle: cat ? cat.nom : 'Autre',
            sous_categorie_id: sous ? sous.id : null,
            sous_categorie_libelle: sous ? sous.nom : 'Autre',
            rubrique_id: null,
            rubrique_libelle: '',
            is_autre: true
        };
        showAutreLibelle(card);
        addBtn.disabled = false;
        return;
    }

    var rub = sous ? (sous.rubriques || []).find(function (r) { return String(r.id) === String(rubId); }) : null;
    var articles = rub ? (rub.articles || []) : [];
    if (!articles.length) {
        picker.style.display = 'block';
        picker.innerHTML = '<div class="alert alert-warning py-2 mb-0 small">Aucune ligne article pour cette rubrique dans le déboursé. Choisissez « Autre » pour une tâche sans matériaux.</div>';
        return;
    }
    var html = '<div class="border rounded p-2 bg-light"><div class="small fw-semibold mb-2">Cochez les articles consommés et indiquez la quantité :</div>';
    articles.forEach(function (a, idx) {
        html += `<div class="row g-2 align-items-center mb-1 rj-art-row" data-idx="${idx}">
            <div class="col-md-7">
                <div class="form-check">
                    <input class="form-check-input rj-art-check" type="checkbox" id="rj-art-${travailIndex(card)}-${a.debourse_ligne_id}">
                    <label class="form-check-label" for="rj-art-${travailIndex(card)}-${a.debourse_ligne_id}">
                        ${rjEsc(a.designation)} <span class="text-muted">(${rjEsc(a.unite || '—')})</span>
                    </label>
                </div>
            </div>
            <div class="col-md-5">
                <input type="number" min="0.01" step="0.01" class="form-control form-control-sm rj-art-qte" placeholder="Quantité consommée *" disabled
                       data-ligne="${a.debourse_ligne_id}" data-article="${a.article_id || ''}" data-des="${rjEsc(a.designation)}" data-unite="${rjEsc(a.unite || '')}">
            </div>
        </div>`;
    });
    html += '</div>';
    picker.innerHTML = html;
    picker.style.display = 'block';
    state.pendingMeta = {
        categorie_id: cat.id, categorie_libelle: cat.nom,
        sous_categorie_id: sous.id, sous_categorie_libelle: sous.nom,
        rubrique_id: rub.id, rubrique_libelle: rub.nom,
        is_autre: false
    };
    addBtn.disabled = false;
}

function collectPendingArticles(card) {
    var rows = card.querySelectorAll('.rj-art-row');
    var selected = [];
    var error = null;
    rows.forEach(function (row) {
        var check = row.querySelector('.rj-art-check');
        var qte = row.querySelector('.rj-art-qte');
        if (!check || !check.checked) return;
        var val = qte.value;
        if (val === '' || Number(val) <= 0) {
            error = 'Indiquez la quantité consommée pour chaque article coché.';
            return;
        }
        selected.push({
            debourse_ligne_id: qte.getAttribute('data-ligne'),
            article_id: qte.getAttribute('data-article') || null,
            designation: qte.getAttribute('data-des'),
            unite: qte.getAttribute('data-unite'),
            quantite: Number(val)
        });
    });
    return { selected: selected, error: error };
}

function addConsommationFromBuilder(card) {
    var state = getTravailState(card);
    if (!state.pendingMeta) {
        alert('Sélectionnez une rubrique.');
        return;
    }
    syncConsoFieldsFromDom(card);

    var isAutre = !!state.pendingMeta.is_autre;
    var autreInput = card.querySelector('.rj-autre-libelle');
    var autreLibelle = autreInput ? autreInput.value.trim() : '';
    if (isAutre) {
        if (!autreLibelle) {
            alert('Saisissez le libellé de la tâche (Autre).');
            if (autreInput) autreInput.focus();
            return;
        }
        state.pendingMeta.rubrique_libelle = autreLibelle;
    }

    var collected = collectPendingArticles(card);
    if (collected.error) {
        alert(collected.error);
        return;
    }
    if (!isAutre && !collected.selected.length) {
        alert('Cochez au moins un article et saisissez sa quantité, ou choisissez « Autre » pour une tâche sans matériaux.');
        return;
    }

    var key = isAutre
        ? ('autre:' + (state.pendingMeta.rubrique_libelle || '').toLowerCase())
        : String(state.pendingMeta.rubrique_id);
    var exists = state.consommations.find(function (c) {
        if (isAutre) {
            return !!c.is_autre && String(c.rubrique_libelle || '').toLowerCase() === String(state.pendingMeta.rubrique_libelle || '').toLowerCase();
        }
        return String(c.rubrique_id) === key;
    });
    if (exists) {
        if (!confirm('Cette rubrique est déjà déclarée. Remplacer ?')) return;
        exists.articles = collected.selected;
        exists.rubrique_libelle = state.pendingMeta.rubrique_libelle;
        exists.is_autre = isAutre;
    } else {
        state.consommations.push(Object.assign({}, state.pendingMeta, {
            articles: collected.selected,
            commentaire: '',
            taux_avancement: ''
        }));
    }
    renderConsommations(card);
    card.querySelector('.rj-articles-picker').style.display = 'none';
    card.querySelector('.rj-articles-picker').innerHTML = '';
    hideAutreLibelle(card);
    if (card.querySelector('.rj-cat').value === '__autre__') {
        card.querySelector('.rj-cat').value = '';
        card.querySelector('.rj-sous').innerHTML = '<option value="">—</option>';
        card.querySelector('.rj-sous').disabled = true;
        card.querySelector('.rj-rub').innerHTML = '<option value="">—</option>';
        card.querySelector('.rj-rub').disabled = true;
    } else {
        card.querySelector('.rj-rub').value = '';
    }
    card.querySelector('.rj-add-conso').disabled = true;
    state.pendingMeta = null;
}

function renderConsommations(card) {
    var state = getTravailState(card);
    var i = travailIndex(card);
    var list = card.querySelector('.rj-consommations-list');
    var body = card.querySelector('.rj-exec-body');
    if (!state.consommations.length) {
        list.innerHTML = '<div class="text-muted small">Aucune consommation ajoutée.</div>';
        body.innerHTML = '<tr class="rj-exec-empty"><td colspan="4" class="text-muted text-center small">Aucune rubrique déclarée pour les consommations.</td></tr>';
        return;
    }
    var listHtml = '';
    var execHtml = '';
    state.consommations.forEach(function (c, idx) {
        var path = [c.categorie_libelle, c.sous_categorie_libelle, c.rubrique_libelle].filter(Boolean).join(' / ');
        var arts = (c.articles || []).map(function (a) {
            return rjEsc(a.designation) + ' × ' + a.quantite + ' ' + rjEsc(a.unite || '');
        }).join('<br>');
        listHtml += `<div class="border rounded p-2 mb-2 bg-light">
            <div class="d-flex justify-content-between gap-2">
                <div><strong class="small">${rjEsc(path)}</strong><div class="small mt-1">${arts}</div></div>
                <button type="button" class="btn btn-sm btn-outline-danger rj-remove-conso" data-idx="${idx}"><i class="fas fa-trash"></i></button>
            </div>
            <input type="hidden" name="travaux[${i}][consommations][${idx}][categorie_id]" value="${c.categorie_id || ''}">
            <input type="hidden" name="travaux[${i}][consommations][${idx}][categorie_libelle]" value="${rjEsc(c.categorie_libelle || '')}">
            <input type="hidden" name="travaux[${i}][consommations][${idx}][sous_categorie_id]" value="${c.sous_categorie_id || ''}">
            <input type="hidden" name="travaux[${i}][consommations][${idx}][sous_categorie_libelle]" value="${rjEsc(c.sous_categorie_libelle || '')}">
            <input type="hidden" name="travaux[${i}][consommations][${idx}][rubrique_id]" value="${c.rubrique_id || ''}">
            <input type="hidden" name="travaux[${i}][consommations][${idx}][rubrique_libelle]" value="${rjEsc(c.rubrique_libelle || '')}">
            <input type="hidden" name="travaux[${i}][consommations][${idx}][is_autre]" value="${c.is_autre ? '1' : '0'}">
            ${(c.articles || []).map(function (a, ai) {
                return `<input type="hidden" name="travaux[${i}][consommations][${idx}][articles][${ai}][selected]" value="1">
                    <input type="hidden" name="travaux[${i}][consommations][${idx}][articles][${ai}][debourse_ligne_id]" value="${a.debourse_ligne_id || ''}">
                    <input type="hidden" name="travaux[${i}][consommations][${idx}][articles][${ai}][article_id]" value="${a.article_id || ''}">
                    <input type="hidden" name="travaux[${i}][consommations][${idx}][articles][${ai}][designation]" value="${rjEsc(a.designation || '')}">
                    <input type="hidden" name="travaux[${i}][consommations][${idx}][articles][${ai}][unite]" value="${rjEsc(a.unite || '')}">
                    <input type="hidden" name="travaux[${i}][consommations][${idx}][articles][${ai}][quantite]" value="${a.quantite}">`;
            }).join('')}
        </div>`;

        execHtml += `<tr data-idx="${idx}">
            <td class="small"><strong>${rjEsc(path)}</strong></td>
            <td><textarea class="form-control form-control-sm" name="travaux[${i}][consommations][${idx}][commentaire]" rows="2" placeholder="Commentaire">${rjEsc(c.commentaire || '')}</textarea></td>
            <td><input type="number" min="0" max="100" step="0.01" class="form-control form-control-sm" name="travaux[${i}][consommations][${idx}][taux_avancement]" value="${c.taux_avancement ?? ''}" placeholder="%"></td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger rj-remove-conso" data-idx="${idx}"><i class="fas fa-trash"></i></button></td>
        </tr>`;
    });
    list.innerHTML = listHtml;
    body.innerHTML = execHtml;
}

function syncConsoFieldsFromDom(card) {
    var state = getTravailState(card);
    card.querySelectorAll('.rj-exec-body tr[data-idx]').forEach(function (tr) {
        var idx = Number(tr.getAttribute('data-idx'));
        if (!state.consommations[idx]) return;
        var com = tr.querySelector('textarea');
        var taux = tr.querySelector('input[type="number"]');
        state.consommations[idx].commentaire = com ? com.value : '';
        state.consommations[idx].taux_avancement = taux ? taux.value : '';
    });
}

function initTravailRow(card) {
    var list = card.querySelector('.rj-consommations-list');
    var initial = [];
    try { initial = JSON.parse(list.getAttribute('data-initial') || '[]') || []; } catch (e) { initial = []; }
    var state = getTravailState(card);
    state.consommations = Array.isArray(initial) ? initial : [];
    renderConsommations(card);

    var contratSel = card.querySelector('.rj-contrat-select');
    if (contratSel && contratSel.value) {
        remplirChefTravaux(contratSel, true);
        loadDebourseForCard(card, contratSel.value);
    }
}

document.addEventListener('change', function (e) {
    var t = e.target;
    if (!t) return;
    if (t.matches && t.matches('select[name^="travaux["][name$="[contrat_id]"]')) {
        var card = t.closest('.travail-row');
        remplirChefTravaux(t, false);
        if (card) {
            getTravailState(card).consommations = [];
            renderConsommations(card);
            loadDebourseForCard(card, t.value);
        }
    }
    if (t.classList.contains('rj-cat')) onCatChange(t.closest('.travail-row'));
    if (t.classList.contains('rj-sous')) onSousChange(t.closest('.travail-row'));
    if (t.classList.contains('rj-rub')) onRubChange(t.closest('.travail-row'));
    if (t.classList.contains('rj-art-check')) {
        var qte = t.closest('.rj-art-row').querySelector('.rj-art-qte');
        qte.disabled = !t.checked;
        if (!t.checked) qte.value = '';
        else qte.focus();
    }
});

document.addEventListener('click', function (e) {
    var btn = e.target.closest('.rj-add-conso');
    if (btn) {
        e.preventDefault();
        addConsommationFromBuilder(btn.closest('.travail-row'));
        return;
    }
    var rm = e.target.closest('.rj-remove-conso');
    if (rm) {
        e.preventDefault();
        var card = rm.closest('.travail-row');
        syncConsoFieldsFromDom(card);
        var idx = Number(rm.getAttribute('data-idx'));
        getTravailState(card).consommations.splice(idx, 1);
        renderConsommations(card);
    }
});

document.querySelectorAll('#travaux-wrap .travail-row').forEach(function (card) {
    initTravailRow(card);
});
</script>
@endpush
