<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mouvement bancaire #{{ $mouvementBancaire->id }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 12px;
            color: #222;
            margin: 24px;
        }
        .header {
            width: 100%;
            border-bottom: 2px solid #033d71;
            padding-bottom: 12px;
            margin-bottom: 24px;
        }
        .header td { vertical-align: middle; }
        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #033d71;
        }
        .company-meta {
            font-size: 10px;
            color: #555;
            line-height: 1.4;
        }
        .title {
            text-align: center;
            margin: 18px 0 8px;
            font-size: 18px;
            font-weight: bold;
            color: #033d71;
            text-transform: uppercase;
        }
        .subtitle {
            text-align: center;
            margin-bottom: 24px;
            font-size: 13px;
        }
        .section-title {
            margin: 18px 0 8px;
            font-size: 13px;
            font-weight: bold;
            color: #033d71;
        }
        table.details {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        table.details th,
        table.details td {
            border: 1px solid #d0d7de;
            padding: 8px 10px;
            text-align: left;
        }
        table.details th {
            width: 38%;
            background: #f3f6f9;
            color: #033d71;
            font-weight: bold;
        }
        .footer {
            margin-top: 36px;
            font-size: 10px;
            color: #777;
            border-top: 1px solid #ddd;
            padding-top: 8px;
        }
    </style>
</head>
<body>
@php
    $mvt = $mouvementBancaire;
    $typeLabel = $mvt->type === 'entree' ? 'Entrée' : 'Sortie';
    $modeLabel = match ($mvt->mode) {
        'virement' => 'Virement',
        'cheque' => 'Chèque',
        'espece' => 'Espèce',
        default => ucfirst((string) $mvt->mode),
    };
@endphp

    <table class="header" cellspacing="0" cellpadding="0">
        <tr>
            <td style="width: 30%;">
                @if(!empty($pdfBranding['logo_src']))
                    <img src="{{ $pdfBranding['logo_src'] }}" alt="Logo"
                         width="{{ $pdfBranding['logo_width'] ?? 90 }}"
                         height="{{ $pdfBranding['logo_height'] ?? 60 }}">
                @endif
            </td>
            <td style="width: 70%; text-align: right;">
                <div class="company-name">{{ $pdfBranding['nom_entreprise'] ?? '' }}</div>
                <div class="company-meta">
                    @if(!empty($pdfBranding['company']['adresse']))
                        {{ $pdfBranding['company']['adresse'] }}<br>
                    @endif
                    @if(!empty($pdfBranding['company']['telephone']))
                        Tél. : {{ $pdfBranding['company']['telephone'] }}<br>
                    @endif
                    @if(!empty($pdfBranding['company']['email']))
                        {{ $pdfBranding['company']['email'] }}
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="title">Fiche mouvement bancaire</div>
    <div class="subtitle">
        {{ $mvt->date_operation?->format('d/m/Y') }} — {{ $mvt->banque?->nom ?: 'Banque' }}
        ({{ $typeLabel }} / {{ $mvt->est_passe ? 'Réel' : 'Prévisionnel' }})
    </div>

    <div class="section-title">Informations générales</div>
    <table class="details">
        <tr>
            <th>Date d'opération</th>
            <td>{{ $mvt->date_operation?->format('d/m/Y') ?: '—' }}</td>
        </tr>
        <tr>
            <th>Banque</th>
            <td>{{ $mvt->banque?->nom ?: '—' }}</td>
        </tr>
        <tr>
            <th>Type</th>
            <td>{{ $typeLabel }}</td>
        </tr>
        <tr>
            <th>Mode</th>
            <td>{{ $modeLabel }}</td>
        </tr>
        <tr>
            <th>Montant</th>
            <td>{{ number_format((float) $mvt->montant, 0, ',', ' ') }} FCFA</td>
        </tr>
        <tr>
            <th>Statut</th>
            <td>{{ $mvt->est_passe ? 'Réel' : 'Prévisionnel' }}</td>
        </tr>
        <tr>
            <th>Date de passage</th>
            <td>{{ $mvt->date_passage?->format('d/m/Y') ?: '—' }}</td>
        </tr>
    </table>

    <div class="section-title">Détails de l'opération</div>
    <table class="details">
        <tr>
            <th>Bénéficiaire</th>
            <td>{{ $mvt->beneficiaire ?: '—' }}</td>
        </tr>
        <tr>
            <th>Libellé</th>
            <td>{{ $mvt->libelle ?: '—' }}</td>
        </tr>
        <tr>
            <th>N° pièce / chèque</th>
            <td>{{ $mvt->numero_piece ?: '—' }}</td>
        </tr>
        <tr>
            <th>Chèque barré</th>
            <td>
                @if($mvt->mode === 'cheque')
                    {{ $mvt->cheque_barre ? 'Oui' : 'Non' }}
                @else
                    —
                @endif
            </td>
        </tr>
    </table>

    <div class="footer">
        Document généré le {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
