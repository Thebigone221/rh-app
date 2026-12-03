<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lettre de Fin de Contrat - {{ $employe->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; line-height: 1.6; color: #333; }
        .content { padding: 0 10px; }
        .document-title { text-align: center; margin: 20px 0; }
        .document-title h2 { color: #1a237e; margin: 0; font-size: 16px; text-transform: uppercase; }
        .document-body { margin: 15px 0; text-align: justify; }
        .document-body p { margin: 5px 0; }
        .info-block { background: #f5f5f5; padding: 8px 12px; margin: 10px 0; border-left: 3px solid #1a237e; }
        .signature-block { margin-top: 40px; }
        .signature-line { margin-top: 40px; }
        .signature-line span { border-top: 1px solid #333; padding-top: 5px; display: inline-block; width: 250px; text-align: center; }
    </style>
</head>
<body>
    @include('pdfs.documents._header')
    <div class="content">
        <div class="document-title">
            <h2>Lettre de Fin de Contrat</h2>
        </div>

        <div class="document-body">
            <p><strong>Objet :</strong> Notification de rupture de contrat de travail</p>
            <br>
            <p>Madame, Monsieur,</p>
            <br>
            <p>Nous faisons suite à l'entretien préalable que nous avons eu le {{ $data['date_entretien'] ?? '[date]' }} et avons le regret de vous informer de notre décision de mettre fin à votre contrat de travail.</p>
            <br>
            <p>Cette décision prend effet à compter du <strong>{{ $data['date_effet'] ?? now()->format('d/m/Y') }}</strong>.</p>
            <br>
            <p>Les motifs de cette décision vous ont été exposés lors de notre entretien et sont rappelés ci-dessous :</p>
            <br>
            <p><em>{{ $data['motif'] ?? '[Motif de la rupture]' }}</em></p>
        </div>

        <div class="info-block">
            <p><strong>Rappel des informations liées au contrat :</strong></p>
            <table>
                <tr><td><strong>Poste occupé :</strong></td><td>{{ $employe->poste }}</td></tr>
                <tr><td><strong>Ancienneté :</strong></td><td>Depuis le {{ $employe->date_embauche?->format('d/m/Y') ?? '[date]' }}</td></tr>
                <tr><td><strong>Dernier salaire :</strong></td><td>{{ number_format($employe->salaire_base ?? 0, 0, ',', ' ') }} FCFA</td></tr>
            </table>
        </div>

        <div class="document-body">
            <p>Vous recevrez prochainement l'ensemble des documents de fin de contrat (certificat d'emploi, attestation Pôle Emploi, solde de tout compte).</p>
            <br>
            <p>Nous vous prions d'agréer, Madame, Monsieur, l'expression de nos salutations distinguées.</p>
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
