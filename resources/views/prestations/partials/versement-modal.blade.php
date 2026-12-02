<div class="modal fade" id="modalVersement" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formVersement" method="POST" action="">
                @csrf
                <input type="hidden" name="action" id="versement-action" value="pdf">
                <div class="modal-header">
                    <h5 class="modal-title">Document de versement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">Le mode de paiement et le moyen de règlement seront repris sur la fiche de versement et sur la demande de dépense.</p>
                    <div class="mb-3">
                        <label class="form-label" for="versement-mode">Mode de paiement</label>
                        <select class="form-select" name="mode_paiement" id="versement-mode" required onchange="versementMajMoyen()">
                            <option value="">Sélectionner</option>
                            @foreach(($optionsVersement['modes'] ?? []) as $mode)
                                <option value="{{ $mode->nom }}">{{ $mode->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="versement-moyen">Moyen de règlement</label>
                        <input type="text" class="form-control" id="versement-moyen" readonly>
                    </div>
                    <div class="mb-3" id="versement-banque-wrap" style="display:none;">
                        <label class="form-label" for="versement-banque">Banque</label>
                        <select class="form-select" name="banque_id" id="versement-banque">
                            <option value="">Sélectionner</option>
                            @foreach(($optionsVersement['banques'] ?? []) as $banque)
                                <option value="{{ $banque->id }}">{{ $banque->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3" id="versement-julaya-wrap" style="display:none;">
                        <label class="form-label" for="versement-julaya">Compte Julaya</label>
                        <select class="form-select" name="compte_julaya_id" id="versement-julaya">
                            <option value="">Sélectionner</option>
                            @foreach(($optionsVersement['comptesJulaya'] ?? []) as $compte)
                                <option value="{{ $compte->id }}">{{ $compte->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" onclick="soumettreVersement('pdf')">
                        <i class="fas fa-file-pdf me-1"></i>Générer le versement
                    </button>
                    <button type="button" class="btn btn-success" id="versement-demande" onclick="soumettreVersement('demande')">
                        <i class="fas fa-file-invoice me-1"></i>Demande de dépense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function versementMajMoyen() {
    const mode = (document.getElementById('versement-mode').value || '').toLowerCase();
    const moyen = document.getElementById('versement-moyen');
    const banqueWrap = document.getElementById('versement-banque-wrap');
    const julayaWrap = document.getElementById('versement-julaya-wrap');
    banqueWrap.style.display = 'none';
    julayaWrap.style.display = 'none';
    if (mode.includes('espèce') || mode.includes('espece') || mode.includes('cash')) {
        moyen.value = 'CAISSE PHYSIQUE';
    } else if (mode.includes('mobile') || mode.includes('julaya')) {
        moyen.value = 'JULAYA';
        julayaWrap.style.display = 'block';
    } else if (mode.includes('chèque') || mode.includes('cheque') || mode.includes('virement') || mode.includes('traite')) {
        moyen.value = 'BANQUE';
        banqueWrap.style.display = 'block';
    } else {
        moyen.value = '';
    }
}

function ouvrirVersement(url, mode, banqueId, julayaId, demandeExistante) {
    const form = document.getElementById('formVersement');
    form.action = url;
    const select = document.getElementById('versement-mode');
    select.value = mode || '';
    document.getElementById('versement-banque').value = banqueId || '';
    document.getElementById('versement-julaya').value = julayaId || '';
    versementMajMoyen();
    const boutonDemande = document.getElementById('versement-demande');
    if (demandeExistante) {
        boutonDemande.disabled = true;
        boutonDemande.title = 'Une demande de dépense existe déjà pour ce versement.';
    } else {
        boutonDemande.disabled = false;
        boutonDemande.title = '';
    }
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalVersement')).show();
}

function soumettreVersement(action) {
    const form = document.getElementById('formVersement');
    document.getElementById('versement-action').value = action;
    form.target = action === 'pdf' ? '_blank' : '_self';
    form.requestSubmit();
}
</script>
