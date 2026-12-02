<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche d'expression de besoin #{{ $demande->id }}</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #111; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: top; border: none; padding: 0 4px; }
        .logo { display: inline-block; border: 0; }
        .doc-title { text-align: center; font-size: 14px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        .company-name { text-align: center; font-size: 11px; font-weight: bold; margin-top: 2px; }
        .company-addr { text-align: center; font-size: 9px; color: #333; margin-top: 2px; }
        .contact-right { text-align: right; font-size: 9px; line-height: 1.4; }
        .meta-table { margin-top: 10px; margin-bottom: 8px; }
        .meta-table td { border: 1px solid #222; padding: 5px 6px; vertical-align: top; width: 50%; }
        .meta-label { font-weight: bold; display: inline-block; min-width: 120px; }
        .section-title { font-weight: bold; text-transform: uppercase; margin: 10px 0 4px; font-size: 11px; }
        .lines-table th, .lines-table td { border: 1px solid #222; padding: 4px 5px; }
        .lines-table th { background: #f0f0f0; font-size: 9px; text-align: center; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bottom-grid { margin-top: 8px; }
        .bottom-grid td { border: 1px solid #222; padding: 6px; vertical-align: top; }
        .totals-row td { padding: 3px 6px; }
        .imputations td { border: 1px solid #222; padding: 8px 6px; height: 28px; font-size: 9px; }
        .sign-table { margin-top: 14px; }
        .sign-table td { border: none; width: 50%; vertical-align: top; padding: 6px; height: 70px; }
        .muted { color: #555; }
    </style>
</head>
<body>
@php
    $pdfBranding = $pdfBranding ?? \App\Support\PdfBranding::forBu($demande->bus_id ?? null);
    $company = $pdfBranding['company'] ?? [];
    $lignes = $demande->relationLoaded('lignes') ? $demande->lignes : $demande->lignes()->get();
    $demandeur = $demande->user;
    $demandeurNom = $demandeur
        ? trim(($demandeur->prenom ?? '').' '.($demandeur->nom ?? ''))
        : '—';
    $dateDoc = optional($demande->date_emission)->format('d/m/Y') ?: optional($demande->created_at)->format('d/m/Y');
    $service = $demandeur->poste ?? ($demandeur->role ?? '—');
    $projetNom = $demande->projet?->nom_projet ?: ($demande->projet_autre ?: '—');
    $beneficiaire = $demande->beneficiaire_libelle ?: '—';
    $modePaiement = $demande->mode_paiement ?: '—';
    $banqueOuJulaya = '—';
    if ($demande->moyen_reglement === 'BANQUE') {
        $banqueOuJulaya = $demande->banque?->nom ?: 'BANQUE';
    } elseif ($demande->moyen_reglement === 'JULAYA') {
        $banqueOuJulaya = $demande->compteJulaya?->nom ?: 'JULAYA';
    } elseif ($demande->moyen_reglement === 'CAISSE PHYSIQUE') {
        $banqueOuJulaya = 'CAISSE PHYSIQUE';
    }
    $montantTotal = (float) $demande->montant;
    $raison = $company['raison_sociale'] ?? null;
    $adresse = collect([
        $company['localisation'] ?? null,
        $company['adresse_postale'] ?? null,
    ])->filter()->implode(', ');
    $tel = collect([$company['tel1'] ?? null, $company['tel2'] ?? null])->filter()->implode(' / ');
    $isValideeDg = in_array($demande->statut, ['valide_dg', 'validée', 'validee'], true);
    $dg = $demande->valideParDg;
    $dgNom = $dg ? trim(($dg->prenom ?? '').' '.($dg->nom ?? '')) : '';
    $dateAccord = optional($demande->date_approbation_dg)->format('d/m/Y');
@endphp

<table class="header-table">
    <tr>
        <td style="width: 18%;">
            @include('partials.pdf-logo', ['pdfBranding' => $pdfBranding, 'logoClass' => 'logo'])
        </td>
        <td style="width: 54%;">
            <div class="doc-title">Fiche d'expression de besoin</div>
            <div class="company-name">
                {{ $pdfBranding['nom_entreprise'] ?? 'SIA' }}
                @if($raison)
                    ({{ $raison }})
                @endif
            </div>
            @if($adresse)
                <div class="company-addr">{{ $adresse }}</div>
            @endif
        </td>
        <td style="width: 28%;" class="contact-right">
            @if($tel)<div>Tel : {{ $tel }}</div>@endif
            @if(!empty($company['email']))<div>Email : {{ $company['email'] }}</div>@endif
        </td>
    </tr>
</table>

<table class="meta-table">
    <tr>
        <td>
            <div><span class="meta-label">Date :</span> {{ $dateDoc }}</div>
            <div><span class="meta-label">Service :</span> {{ $service }}</div>
            <div><span class="meta-label">Nom du demandeur :</span> {{ $demandeurNom }}</div>
            <div><span class="meta-label">Objet de la demande :</span> {{ $demande->objet ?: $demande->motif }}</div>
            <div style="margin-top: 10px;"><span class="meta-label">Signature du demandeur :</span></div>
        </td>
        <td>
            <div><span class="meta-label">Projet :</span> {{ $projetNom }}</div>
            <div><span class="meta-label">Phase d'exécution :</span> —</div>
            <div><span class="meta-label">Ouvrage :</span> —</div>
            <div style="margin-top: 10px;"><span class="meta-label">Visa responsable :</span>
                @if($demande->responsableHierarchique)
                    {{ trim(($demande->responsableHierarchique->prenom ?? '').' '.($demande->responsableHierarchique->nom ?? '')) }}
                @endif
            </div>
        </td>
    </tr>
</table>

<div class="section-title">Détails du besoin</div>
<div style="margin-bottom: 4px;"><strong>Fournisseurs / Bénéficiaire :</strong> {{ $beneficiaire }}
    @if($demande->type_beneficiaire)
        <span class="muted">({{ ucfirst($demande->type_beneficiaire) }})</span>
    @endif
</div>

<table class="lines-table">
    <thead>
        <tr>
            <th style="width: 5%;">N°</th>
            <th style="width: 12%;">Article</th>
            <th style="width: 33%;">Description de l'article</th>
            <th style="width: 8%;">Unité</th>
            <th style="width: 12%;">Quantité</th>
            <th style="width: 15%;">Prix unitaire HT</th>
            <th style="width: 15%;">Montant HT</th>
        </tr>
    </thead>
    <tbody>
        @forelse($lignes as $ligne)
            <tr>
                <td class="text-center">{{ $ligne->numero_ligne }}</td>
                <td class="text-center">—</td>
                <td>{{ $ligne->description }}</td>
                <td class="text-center">{{ $ligne->unite ?: '—' }}</td>
                <td class="text-right">{{ number_format((float) $ligne->quantite, 3, ',', ' ') }}</td>
                <td class="text-right">{{ number_format((float) $ligne->prix_unitaire_ht, 2, ',', ' ') }}</td>
                <td class="text-right">{{ number_format((float) $ligne->montant_ht, 2, ',', ' ') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="text-center">Aucune ligne</td>
            </tr>
        @endforelse
    </tbody>
</table>

<table class="bottom-grid">
    <tr>
        <td style="width: 55%;">
            <div><strong>Mode de règlement :</strong> {{ $modePaiement }}
                @if($demande->moyen_reglement)
                    <span class="muted"> ({{ $demande->moyen_reglement }})</span>
                @endif
            </div>
            <div style="margin-top: 6px;"><strong>Banque / Compte de règlement :</strong> {{ $banqueOuJulaya }}</div>
        </td>
        <td style="width: 45%; padding: 0;">
            <table style="width:100%; border-collapse: collapse;">
                <tr class="totals-row">
                    <td>Montant Total Hors Taxe</td>
                    <td class="text-right">{{ number_format($montantTotal, 2, ',', ' ') }}</td>
                </tr>
                <tr class="totals-row">
                    <td>Remise %</td>
                    <td class="text-right">0</td>
                </tr>
                <tr class="totals-row">
                    <td>Montant Total HT Net</td>
                    <td class="text-right">{{ number_format($montantTotal, 2, ',', ' ') }}</td>
                </tr>
                <tr class="totals-row">
                    <td>TVA %</td>
                    <td class="text-right">0</td>
                </tr>
                <tr class="totals-row">
                    <td><strong>Montant TTC</strong></td>
                    <td class="text-right"><strong>{{ number_format($montantTotal, 2, ',', ' ') }}</strong></td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<table class="imputations" style="margin-top: 8px;">
    <tr>
        <td style="width:25%;"><strong>Imputation budgétaire</strong></td>
        <td style="width:25%;"><strong>Imputation technique</strong></td>
        <td style="width:25%;"><strong>Budget avant engagement</strong></td>
        <td style="width:25%;"><strong>Budget après engagement</strong></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
    </tr>
</table>

<table class="sign-table">
    <tr>
        <td>
            <strong>Visa Resp. Financier :</strong>
            @if($demande->raf)
                <div class="muted" style="margin-top:4px;">{{ trim(($demande->raf->prenom ?? '').' '.($demande->raf->nom ?? '')) }}</div>
            @endif
            @if($demande->date_approbation_raf)
                <div class="muted">Le {{ $demande->date_approbation_raf->format('d/m/Y') }}</div>
            @endif
        </td>
        <td class="text-right">
            <strong>Signature D.G :</strong>
            @if($dgNom !== '')
                <div style="margin-top: 4px;">{{ $dgNom }}</div>
            @endif
            @if($isValideeDg)
                <div style="width: 214px; margin-top: 8px; margin-left: auto;">
                    @include('partials.pdf-cachet-accord-dg', ['dateCachet' => $dateAccord])
                </div>
            @endif
        </td>
    </tr>
</table>
</body>
</html>
