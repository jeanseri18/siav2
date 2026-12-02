@php
    $moisNoms = $moisNoms ?? [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
        5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
        9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
    ];
    $moisCourant = $moisCourant ?? ($moisNoms[(int) date('n')] ?? 'Janvier');
    $canEditMois = $canEditMois ?? false;
    $employes = $employes ?? collect();
    $artisans = $artisans ?? collect();
    $fournisseurs = $fournisseurs ?? collect();
    $projets = $projets ?? collect();
    $unites = $unites ?? collect();
    $modesPaiement = $modesPaiement ?? collect();
    $banques = $banques ?? collect();
    $comptesJulaya = $comptesJulaya ?? collect();
    $responsables = $responsables ?? collect();
    $demandeurNom = $demandeurNom ?? trim((auth()->user()->prenom ?? '').' '.(auth()->user()->nom ?? ''));
@endphp

<style>
#demanderDepenseModal .modal-content-modern { max-width: 1280px; width: 96vw; }
#demanderDepenseModal .modal-dialog { max-width: 1280px; width: 96vw; }
#lignes_depense_table { min-width: 960px; table-layout: auto; }
#lignes_depense_table th, #lignes_depense_table td { vertical-align: middle; }
#lignes_depense_table .designation-input { min-width: 280px; width: 100%; min-height: 64px; resize: vertical; }
#lignes_depense_table .unite-input { min-width: 120px; }
#lignes_depense_table .quantite-input,
#lignes_depense_table .prix-input { min-width: 100px; }
#lignes_depense_table .col-num { width: 52px; }
</style>
<form action="{{ route('caisse.demandeDepense') }}" method="POST" class="modern-form" id="demandeDepenseForm">
    @csrf
    <div class="row g-2">
        <div class="col-md-4">
            <div class="form-group">
                <label for="mois_demande"><i class="fas fa-calendar-alt"></i> Mois</label>
                @if($canEditMois)
                    <select id="mois_demande" name="mois" class="form-control-modern" required>
                        @foreach($moisNoms as $m)
                            <option value="{{ $m }}" {{ $m === $moisCourant ? 'selected' : '' }}>{{ $m }}</option>
                        @endforeach
                    </select>
                @else
                    <input type="text" id="mois_demande_visible" class="form-control-modern" value="{{ $moisCourant }}" readonly>
                    <input type="hidden" name="mois" value="{{ $moisCourant }}">
                @endif
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label for="demandeur_nom"><i class="fas fa-user"></i> Nom du demandeur</label>
                <input type="text" id="demandeur_nom" class="form-control-modern" value="{{ $demandeurNom }}" readonly>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label for="projet_id"><i class="fas fa-project-diagram"></i> Projet <span class="text-danger">*</span></label>
                <select id="projet_id" name="projet_id" class="form-control-modern" onchange="ddToggleProjetAutre()" required>
                    <option value="">Sélectionner</option>
                    @foreach($projets as $p)
                        <option value="{{ $p->id }}">{{ $p->nom_projet }}@if($p->ref_projet) ({{ $p->ref_projet }})@endif</option>
                    @endforeach
                    <option value="autre">Autre (à préciser)</option>
                </select>
                <div id="projet_autre_wrap" style="display:none;" class="mt-2">
                    <label for="projet_autre">Désignation <span class="text-danger">*</span></label>
                    <input type="text" id="projet_autre" name="projet_autre" class="form-control-modern" placeholder="Ex. SIEGE SIA" maxlength="255">
                </div>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label for="objet_demande"><i class="fas fa-tag"></i> Objet de la demande <span class="text-danger">*</span></label>
        <input type="text" id="objet_demande" name="objet" class="form-control-modern" placeholder="Objet de la demande" required>
    </div>

    <div class="row g-2">
        <div class="col-md-4">
            <div class="form-group">
                <label for="type_beneficiaire"><i class="fas fa-user-tag"></i> Type de bénéficiaire <span class="text-danger">*</span></label>
                <select id="type_beneficiaire" name="type_beneficiaire" class="form-control-modern" required onchange="ddBeneficiaireOnTypeChange()">
                    <option value="">Sélectionner</option>
                    <option value="employe">Employé</option>
                    <option value="fournisseur">Fournisseur</option>
                    <option value="artisan">Artisan</option>
                </select>
            </div>
        </div>
        <div class="col-md-8">
            <div class="form-group">
                <label for="beneficiaire_id"><i class="fas fa-users"></i> Bénéficiaire <span class="text-danger">*</span></label>
                <select id="beneficiaire_id" name="beneficiaire_id" class="form-control-modern" required onchange="ddBeneficiaireOnSelect()">
                    <option value="">Sélectionner d'abord le type</option>
                </select>
            </div>
        </div>
    </div>
    <div id="beneficiaire_details_box" class="alert alert-light border small mb-3" style="display:none;"></div>

    <div class="form-group">
        <label><i class="fas fa-list"></i> Lignes de dépenses</label>
        <div class="table-responsive">
            <table class="table table-bordered" id="lignes_depense_table">
                <thead>
                    <tr>
                        <th>N° Ligne</th>
                        <th>Description de la dépense</th>
                        <th>Unité</th>
                        <th>Quantité</th>
                        <th>Prix unitaire HT</th>
                        <th>Montant HT</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="lignes_depense_body">
                    <tr id="ligne_template">
                        <td class="col-num"><span class="ligne-numero">1</span></td>
                        <td>
                            <textarea name="lignes[0][description]" class="form-control-modern designation-input" rows="2" placeholder="Description de la dépense" required></textarea>
                        </td>
                        <td>
                            <select name="lignes[0][unite]" class="form-control-modern unite-input">
                                <option value="">—</option>
                                @foreach($unites as $u)
                                    <option value="{{ $u->nom }}">{{ $u->nom }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input type="number" name="lignes[0][quantite]" class="form-control-modern quantite-input" value="1" min="0" step="0.001" required onchange="calculerTotal(this)" oninput="calculerTotal(this)">
                        </td>
                        <td>
                            <input type="number" name="lignes[0][prix_unitaire]" class="form-control-modern prix-input" value="0" min="0" step="0.01" required onchange="calculerTotal(this)" oninput="calculerTotal(this)">
                        </td>
                        <td>
                            <span class="ligne-total">0.00</span>
                        </td>
                        <td>
                            <button type="button" class="btn-modern btn-danger-modern btn-sm" onclick="supprimerLigne(this)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="text-end"><strong>Total HT :</strong></td>
                        <td colspan="2">
                            <span id="total_general">0.00</span>
                            <input type="hidden" name="montant_total" id="montant_total" value="0">
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <button type="button" class="btn-modern btn-info-modern" onclick="ajouterLigne()">
            <i class="fas fa-plus"></i> Ajouter une ligne
        </button>
    </div>

    <div class="row g-2">
        <div class="col-md-4">
            <div class="form-group">
                <label for="mode_paiement"><i class="fas fa-money-check-alt"></i> Mode de paiement <span class="text-danger">*</span></label>
                <select id="mode_paiement" name="mode_paiement" class="form-control-modern" required onchange="ddUpdateMoyenReglement()">
                    <option value="">Sélectionner</option>
                    @foreach($modesPaiement as $mode)
                        <option value="{{ $mode->nom }}">{{ $mode->nom }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label for="moyen_reglement"><i class="fas fa-university"></i> Moyen de règlement</label>
                <input type="text" id="moyen_reglement" name="moyen_reglement" class="form-control-modern" readonly>
            </div>
        </div>
        <div class="col-md-4" id="banque_wrap" style="display:none;">
            <div class="form-group">
                <label for="banque_id"><i class="fas fa-landmark"></i> Nom de la banque</label>
                <select id="banque_id" name="banque_id" class="form-control-modern">
                    <option value="">Sélectionner</option>
                    @foreach($banques as $b)
                        <option value="{{ $b->id }}">{{ $b->nom }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4" id="julaya_wrap" style="display:none;">
            <div class="form-group">
                <label for="compte_julaya_id"><i class="fas fa-mobile-alt"></i> Compte Julaya</label>
                <select id="compte_julaya_id" name="compte_julaya_id" class="form-control-modern">
                    <option value="">Sélectionner</option>
                    @foreach($comptesJulaya as $c)
                        <option value="{{ $c->id }}">{{ $c->nom }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="row g-2">
        <div class="col-md-6">
            <div class="form-group">
                <label for="date_emission"><i class="fas fa-calendar-alt"></i> Date d'émission</label>
                <input type="datetime-local" id="date_emission" name="date_emission" class="form-control-modern" value="{{ date('Y-m-d\TH:i') }}" required>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                @php
                    $responsableFiche = auth()->user()?->responsableHierarchique;
                    $responsableFicheLabel = $responsableFiche
                        ? trim(($responsableFiche->prenom ?? '').' '.($responsableFiche->nom ?? ''))
                        : '';
                    if ($responsableFiche && $responsableFiche->poste) {
                        $responsableFicheLabel .= ' — '.$responsableFiche->poste;
                    }
                @endphp
                <label for="responsable_hierarchique_nom"><i class="fas fa-user-check"></i> Responsable hiérarchique</label>
                <input type="text" id="responsable_hierarchique_nom" class="form-control-modern" value="{{ $responsableFicheLabel ?: 'Non renseigné sur la fiche employé' }}" readonly>
                <input type="hidden" id="responsable_hierarchique_id" name="responsable_hierarchique_id" value="{{ $responsableFiche->id ?? '' }}">
                <small class="text-muted">Repris automatiquement depuis la fiche employé.</small>
                @error('responsable_hierarchique_id')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <button type="submit" class="btn-modern btn-primary-modern" id="demandeDepenseSubmitBtn">
        <i class="fas fa-paper-plane"></i> <span id="demandeDepenseSubmitLabel">Envoyer la demande</span>
    </button>
</form>

@php
    $ddEmployes = collect($employes)->map(function ($e) {
        return [
            'id' => $e->id,
            'label' => trim(($e->prenom ?? '').' '.($e->nom ?? '')),
            'nom' => $e->nom,
            'prenom' => $e->prenom,
            'fonction' => $e->poste ?: $e->role,
            'tel' => $e->telephone,
        ];
    })->values();
    $ddArtisans = collect($artisans)->map(function ($a) {
        return [
            'id' => $a->id,
            'label' => trim(($a->prenoms ?? '').' '.($a->nom ?? '')),
            'nom' => $a->nom,
            'prenom' => $a->prenoms,
            'corps' => optional($a->corpMetier)->nom,
            'tel' => $a->tel1 ?: $a->tel2,
        ];
    })->values();
    $ddFournisseurs = collect($fournisseurs)->map(function ($f) {
        return [
            'id' => $f->id,
            'label' => trim(($f->nom_raison_sociale ?? '').' '.($f->prenoms ?? '')),
            'nom' => $f->nom_raison_sociale,
            'prenom' => $f->prenoms,
            'tel' => $f->telephone,
        ];
    })->values();
@endphp
<script>
window._ddBeneficiaires = {
    employe: @json($ddEmployes),
    artisan: @json($ddArtisans),
    fournisseur: @json($ddFournisseurs),
};

function ddBeneficiaireOnTypeChange() {
    const type = document.getElementById('type_beneficiaire').value;
    const sel = document.getElementById('beneficiaire_id');
    const box = document.getElementById('beneficiaire_details_box');
    sel.innerHTML = '<option value="">Sélectionner</option>';
    box.style.display = 'none';
    box.innerHTML = '';
    if (!type || !window._ddBeneficiaires[type]) return;
    window._ddBeneficiaires[type].forEach(function (item) {
        const opt = document.createElement('option');
        opt.value = item.id;
        opt.textContent = item.label || ('#' + item.id);
        sel.appendChild(opt);
    });
}

function ddBeneficiaireOnSelect() {
    const type = document.getElementById('type_beneficiaire').value;
    const id = document.getElementById('beneficiaire_id').value;
    const box = document.getElementById('beneficiaire_details_box');
    box.style.display = 'none';
    box.innerHTML = '';
    if (!type || !id) return;
    const item = (window._ddBeneficiaires[type] || []).find(x => String(x.id) === String(id));
    if (!item) return;
    let html = '';
    if (type === 'employe') {
        html = `<strong>Nom :</strong> ${item.nom || '—'} &nbsp;|&nbsp;
                <strong>Prénom :</strong> ${item.prenom || '—'} &nbsp;|&nbsp;
                <strong>Fonction :</strong> ${item.fonction || '—'} &nbsp;|&nbsp;
                <strong>N° Cel :</strong> ${item.tel || '—'}`;
    } else if (type === 'artisan') {
        html = `<strong>Nom :</strong> ${item.nom || '—'} &nbsp;|&nbsp;
                <strong>Prénom :</strong> ${item.prenom || '—'} &nbsp;|&nbsp;
                <strong>Corps de métier :</strong> ${item.corps || '—'} &nbsp;|&nbsp;
                <strong>N° Cel :</strong> ${item.tel || '—'}`;
    } else {
        html = `<strong>Raison sociale :</strong> ${item.nom || '—'} &nbsp;|&nbsp;
                <strong>Téléphone :</strong> ${item.tel || '—'}`;
    }
    box.innerHTML = html;
    box.style.display = 'block';
}

function ddToggleProjetAutre() {
    const sel = document.getElementById('projet_id');
    const wrap = document.getElementById('projet_autre_wrap');
    const input = document.getElementById('projet_autre');
    const autre = sel && sel.value === 'autre';
    if (wrap) wrap.style.display = autre ? 'block' : 'none';
    if (!input) return;
    if (autre) {
        input.setAttribute('required', 'required');
    } else {
        input.removeAttribute('required');
        input.value = '';
    }
}

function ddUpdateMoyenReglement() {
    const mode = (document.getElementById('mode_paiement').value || '').toLowerCase();
    const moyen = document.getElementById('moyen_reglement');
    const banqueWrap = document.getElementById('banque_wrap');
    const julayaWrap = document.getElementById('julaya_wrap');
    const banqueSel = document.getElementById('banque_id');
    const julayaSel = document.getElementById('compte_julaya_id');

    banqueWrap.style.display = 'none';
    julayaWrap.style.display = 'none';
    if (banqueSel) banqueSel.removeAttribute('required');
    if (julayaSel) julayaSel.removeAttribute('required');

    if (mode.includes('espèce') || mode.includes('espece') || mode.includes('cash')) {
        moyen.value = 'CAISSE PHYSIQUE';
    } else if (mode.includes('mobile') || mode.includes('julaya')) {
        moyen.value = 'JULAYA';
        julayaWrap.style.display = 'block';
        if (julayaSel) julayaSel.setAttribute('required', 'required');
    } else if (mode.includes('chèque') || mode.includes('cheque') || mode.includes('virement') || mode.includes('traite')) {
        moyen.value = 'BANQUE';
        banqueWrap.style.display = 'block';
        if (banqueSel) banqueSel.setAttribute('required', 'required');
    } else {
        moyen.value = '';
    }
}
</script>
