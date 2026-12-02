<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Versement — Reversement de la retenue de garantie</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #000;
            margin: 24px;
        }
        h1 {
            font-size: 16px;
            text-align: center;
            margin: 0 0 18px 0;
            text-transform: uppercase;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .meta td {
            padding: 6px 8px;
            border: 1px solid #000;
            vertical-align: top;
        }
        .meta td.label {
            width: 35%;
            font-weight: bold;
            background: #f3f3f3;
        }
        .amount {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            padding: 16px;
            border: 2px solid #000;
            margin-top: 20px;
        }
        .footer {
            margin-top: 40px;
            font-size: 11px;
        }
        .brand {
            margin-bottom: 16px;
            font-size: 11px;
            color: #333;
        }
    </style>
</head>
<body>
    @php
        $raison = $configGlobal->raison_sociale
            ?? $pdfBranding['raison_sociale']
            ?? ($configGlobal->nom_entreprise ?? '—');
        $prestataire = $prestation->artisan
            ? trim(($prestation->artisan->nom ?? '').' '.($prestation->artisan->prenoms ?? ''))
            : ($prestation->fournisseur->nom_raison_sociale
                ?? $prestation->fournisseur->raison_social
                ?? '—');
    @endphp

    <div class="brand">{{ $raison }}</div>

    <h1>Versement — Reversement de la retenue de garantie</h1>

    <table class="meta">
        <tr>
            <td class="label">Prestation</td>
            <td>{{ $prestation->prestation_titre }}</td>
        </tr>
        <tr>
            <td class="label">Contrat</td>
            <td>{{ $prestation->contrat->nom_contrat ?? ($prestation->contrat->ref_contrat ?? '—') }}</td>
        </tr>
        <tr>
            <td class="label">Prestataire</td>
            <td>{{ $prestataire }}</td>
        </tr>
        <tr>
            <td class="label">Corps de métier</td>
            <td>{{ $prestation->corpMetier->nom ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Date de reversement</td>
            <td>{{ $dateReversement->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td class="label">Taux de retenue de garantie</td>
            <td>{{ number_format((float) $tauxGarantie, 2, ',', ' ') }} %</td>
        </tr>
    </table>

    <div class="amount">
        Montant du reversement :<br>
        {{ number_format((float) $montant, 2, ',', ' ') }} FCFA
    </div>

    <div class="footer">
        Document généré le {{ now()->format('d/m/Y à H:i') }}.
    </div>
</body>
</html>
