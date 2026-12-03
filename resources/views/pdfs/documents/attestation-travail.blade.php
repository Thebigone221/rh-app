<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Attestation de Travail - {{ $employe->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; line-height: 1.6; color: #333; }
        .content { padding: 0 10px; }
        .document-title { text-align: center; margin: 20px 0; }
        .document-title h2 { color: #1a237e; margin: 0; font-size: 16px; text-transform: uppercase; }
        .document-body { margin: 20px 0; text-align: justify; }
        .document-body p { margin: 5px 0; }
        .employee-info { margin: 15px 0; }
        .employee-info td { padding: 3px 10px; }
        .employee-info .label { font-weight: bold; width: 200px; }
        .certification { margin: 20px 0; font-style: italic; color: #555; border-left: 3px solid #1a237e; padding-left: 10px; }
        .signature-block { margin-top: 40px; text-align: right; }
        .signature-line { margin-top: 40px; }
        .signature-line span { border-top: 1px solid #333; padding-top: 5px; display: inline-block; width: 250px; text-align: center; }
    </style>
</head>
<body>
    @include('pdfs.documents._header')
    <div class="content">
        <div class="document-title">
            <h2>Attestation de Travail</h2>
        </div>

        <div class="document-body">
            <p>Je soussigné, <strong>Directeur des Ressources Humaines</strong> de la Société <strong>SONATEL SA</strong>, atteste par la présente que :</p>
        </div>

        <table class="employee-info">
            <tr><td class="label">Nom et Prénom</td><td>: <strong>{{ $employe->full_name }}</strong></td></tr>
            <tr><td class="label">Matricule</td><td>: {{ $employe->matricule }}</td></tr>
            <tr><td class="label">Date de Naissance</td><td>: {{ $employe->date_naissance?->format('d/m/Y') ?? '-' }}</td></tr>
            <tr><td class="label">Nationalité</td><td>: {{ $employe->nationalite ?? '-' }}</td></tr>
        </table>

        <div class="document-body">
            <p>Est employé(e) au sein de notre société en qualité de <strong>{{ $employe->poste }}</strong> au sein du département <strong>{{ $employe->departement?->nom ?? '[département]' }}</strong> depuis le <strong>{{ $employe->date_embauche?->format('d/m/Y') ?? '[date]' }}</strong>.</p>
            <p>Son contrat de travail est actuellement <strong>{{ $employe->type_contrat ?? 'en cours' }}</strong> et son statut est <strong>{{ $employe->statut }}</strong>.</p>
        </div>

        <div class="document-body">
            <p>Le/La salarié(e) perçoit actuellement une rémunération mensuelle brute de <strong>{{ number_format($employe->salaire_base ?? 0, 0, ',', ' ') }} FCFA</strong>.</p>
        </div>

        <div class="certification">
            <p>La présente attestation est délivrée à l'intéressé(e) pour servir et valoir ce que de droit.</p>
        </div>

        <div class="signature-block">
            <p>Dakar, le {{ $date }}</p>
            <div class="signature-line">
                <span>Le Directeur des Ressources Humaines</span>
            </div>
        </div>
    </div>
    @include('pdfs.documents._footer')
</body>
</html>
