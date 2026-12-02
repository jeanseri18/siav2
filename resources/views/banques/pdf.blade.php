<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Compte bancaire — {{ $banque->nom }}</title>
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
            font-size: 14px;
            font-weight: bold;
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
        .section-title {
            margin: 18px 0 8px;
            font-size: 13px;
            font-weight: bold;
            color: #033d71;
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

    <div class="title">Fiche compte bancaire</div>
    <div class="subtitle">{{ $banque->nom }}</div>

    <div class="section-title">Identification</div>
    <table class="details">
        <tr>
            <th>Nom</th>
            <td>{{ $banque->nom }}</td>
        </tr>
        <tr>
            <th>Solde initial</th>
            <td>{{ number_format((float) $banque->solde_initial, 0, ',', ' ') }} FCFA</td>
        </tr>
        <tr>
            <th>Domiciliation</th>
            <td>{{ $banque->domiciliation ?: '—' }}</td>
        </tr>
        <tr>
            <th>Téléphone</th>
            <td>{{ $banque->telephone ?: '—' }}</td>
        </tr>
    </table>

    <div class="section-title">Coordonnées bancaires</div>
    <table class="details">
        <tr>
            <th>Code banque</th>
            <td>{{ $banque->code_banque ?: '—' }}</td>
        </tr>
        <tr>
            <th>Code guichet</th>
            <td>{{ $banque->code_guichet ?: '—' }}</td>
        </tr>
        <tr>
            <th>Numéro de compte</th>
            <td>{{ $banque->numero_compte ?: '—' }}</td>
        </tr>
        <tr>
            <th>Clé RIB</th>
            <td>{{ $banque->cle_rib ?: '—' }}</td>
        </tr>
        <tr>
            <th>IBAN</th>
            <td>{{ $banque->iban ?: '—' }}</td>
        </tr>
        <tr>
            <th>Code SWIFT</th>
            <td>{{ $banque->code_swift ?: '—' }}</td>
        </tr>
    </table>

    <div class="footer">
        Document généré le {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
