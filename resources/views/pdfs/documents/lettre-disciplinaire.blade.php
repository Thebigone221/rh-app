<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lettre Disciplinaire - {{ $employe->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; line-height: 1.6; color: #333; }
        .content { padding: 0 10px; }
        .document-title { text-align: center; margin: 20px 0; }
        .document-title h2 { color: #c62828; margin: 0; font-size: 16px; text-transform: uppercase; }
        .document-body { margin: 15px 0; text-align: justify; }
        .document-body p { margin: 5px 0; }
        .motif-box { background: #ffebee; border: 1px solid #ffcdd2; border-left: 4px solid #c62828; padding: 10px; margin: 15px 0; }
        .sanction-box { background: #fce4ec; border: 1px solid #f8bbd0; border-left: 4px solid #c62828; padding: 10px; margin: 15px 0; }
        .signature-block { margin-top: 40px; }
        .signature-line { margin-top: 40px; }
        .signature-line span { border-top: 1px solid #333; padding-top: 5px; display: inline-block; width: 250px; text-align: center; }
    </style>
</head>
<body>
    @include('pdfs.documents._header')
    <div class="content">
        <div class="document-title">
            <h2>Lettre Disciplinaire</h2>
            <p>Notification de sanction</p>
        </div>

        <div class="document-body">
            <p><strong>Objet :</strong> Sanction disciplinaire</p>
            <br>
            <p>Madame, Monsieur,</p>
            <br>
            <p>Nous faisons suite à l'entretien préalable que vous avez eu avec la Direction des Ressources Humaines le <strong>{{ $data['date_entretien'] ?? '[date]' }}</strong>.</p>
            <br>
            <p>Les faits qui vous sont reprochés sont les suivants :</p>
        </div>

        <div class="motif-box">
            <p><strong>Faits reprochés :</strong></p>
            <p>{{ $data['motif'] ?? '[Description des faits]' }}</p>
        </div>

        <div class="document-body">
            <p>Ces faits constituent une violation de vos obligations contractuelles et du règlement intérieur de l'entreprise.</p>
            <br>
            <p>Compte tenu de la gravité des faits et après examen de vos explications, la Direction a décidé de prendre la sanction suivante :</p>
        </div>

        <div class="sanction-box">
            <p><strong>Sanction retenue :</strong></p>
            <p>{{ $data['sanction'] ?? '[Nature de la sanction]' }}</p>
        </div>

        <div class="document-body">
            <p>Cette sanction prend effet à compter du <strong>{{ $data['date_effet'] ?? now()->format('d/m/Y') }}</strong>.</p>
            <br>
            <p>Nous vous rappelons que tout nouveau manquement pourrait entraîner une sanction plus grave, pouvant aller jusqu'au licenciement.</p>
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
