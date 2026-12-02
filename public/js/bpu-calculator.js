/**
 * Calculateur BPU - Calculs automatiques (précision 6 décimales)
 */

function parseBpuNumber(value) {
    if (value == null) return 0;
    let s = String(value).trim();
    if (s === '') return 0;
    // Accepte saisie FR (1 074,261445) et EN (1074.261445)
    s = s.replace(/\s/g, '').replace(/\u00A0/g, '').replace(/\u202F/g, '');
    if (s.indexOf(',') !== -1) {
        s = s.replace(/\./g, '').replace(',', '.');
    }
    const n = parseFloat(s);
    return Number.isFinite(n) ? n : 0;
}

function round6(value) {
    return Math.round((value + Number.EPSILON) * 1e6) / 1e6;
}

function calculateBpuValues() {
    const materiaux = parseBpuNumber(document.querySelector('input[name="materiaux"]')?.value);
    const tauxMo = parseBpuNumber(document.querySelector('input[name="taux_mo"]')?.value);
    const tauxMat = parseBpuNumber(document.querySelector('input[name="taux_mat"]')?.value);
    const tauxFc = parseBpuNumber(document.querySelector('input[name="taux_fc"]')?.value);
    const tauxFg = parseBpuNumber(document.querySelector('input[name="taux_fg"]')?.value);
    const tauxBenefice = parseBpuNumber(document.querySelector('input[name="taux_benefice"]')?.value);

    const mainOeuvre = round6((tauxMo / 100) * materiaux);
    const materiel = round6((tauxMat / 100) * materiaux);
    const debourseSec = round6(materiaux + mainOeuvre + materiel);
    const fraisChantier = round6((tauxFc / 100) * debourseSec);
    const fraisGeneraux = round6((tauxFg / 100) * debourseSec);
    const benefice = round6((tauxBenefice / 100) * debourseSec);
    const puHt = round6(debourseSec + fraisChantier + fraisGeneraux + benefice);

    updateCalculatedField('main_oeuvre_calc', mainOeuvre);
    updateCalculatedField('materiel_calc', materiel);
    updateCalculatedField('debourse_sec_calc', debourseSec);
    updateCalculatedField('frais_chantier_calc', fraisChantier);
    updateCalculatedField('frais_generaux_calc', fraisGeneraux);
    updateCalculatedField('benefice_calc', benefice);
    updateCalculatedField('pu_ht_calc', puHt);
}

function updateCalculatedField(fieldId, value) {
    const field = document.getElementById(fieldId);
    if (field) {
        field.textContent = formatNumber(value);
    }
}

/**
 * Affichage BPU : 2 décimales (ex. 12 585,24).
 * Les calculs / stockage restent en 6 décimales (round6).
 */
function formatNumber(value) {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
        useGrouping: true
    }).format(round6(Number(value) || 0));
}

document.addEventListener('DOMContentLoaded', function () {
    const inputFields = [
        'input[name="materiaux"]',
        'input[name="taux_mo"]',
        'input[name="taux_mat"]',
        'input[name="taux_fc"]',
        'input[name="taux_fg"]',
        'input[name="taux_benefice"]'
    ];

    inputFields.forEach(function (selector) {
        const field = document.querySelector(selector);
        if (field) {
            field.addEventListener('input', calculateBpuValues);
            field.addEventListener('change', calculateBpuValues);
        }
    });

    calculateBpuValues();
});
