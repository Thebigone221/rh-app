<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lettre d'Embauche - {{ $employe->full_name }}</title>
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
            <h2>Lettre d'Embauche</h2>
            <p>Offre Formelle de Recrutement</p>
        </div>

        <div class="document-body">
            <p><strong>Objet :</strong> Proposition d'embauche</p>
            <br>
            <p>Madame, Monsieur,</p>
            <br>
            <p>Suite à notre processus de recrutement et aux entretiens que nous avons eus, nous avons le plaisir de vous informer que votre candidature a été retenue pour le poste de <strong>{{ $employe->poste }}</strong> au sein du département <strong>{{ $employe->departement?->nom ?? '[département]' }}</strong>.</p>
            <br>
            <p>Nous sommes heureux de vous proposer un contrat de travail dans les conditions suivantes :</p>
        </div>

        <div class="info-block">
            <table>
                <tr><td><strong>Poste :</strong></td><td>{{ $employe->poste }}</td></tr>
                <tr><td><strong>Département :</strong></td><td>{{ $employe->departement?->nom ?? '[département]' }}</td></tr>
                <tr><td><strong>Type de contrat :</strong></td><td>{{ $employe->type_contrat ?? 'CDI' }}</td></tr>
                <tr><td><strong>Date d'entrée :</strong></td><td>{{ $employe->date_embauche?->format('d/m/Y') ?? '[date]' }}</td></tr>
                <tr><td><strong>Rémunération brute :</strong></td><td>{{ number_format($employe->salaire_base ?? 0, 0, ',', ' ') }} FCFA / mois</td></tr>
            </table>
        </div>

        <div class="document-body">
            <p>Les conditions détaillées de votre emploi vous seront communiquées dans le contrat de travail qui vous sera soumis pour signature.</p>
            <br>
            <p>Dans l'attente de vous compter parmi nos collaborateurs, nous vous prions d'agréer, Madame, Monsieur, l'expression de nos salutations distinguées.</p>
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
