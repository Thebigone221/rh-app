<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lettre d'Avertissement - {{ $employe->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; line-height: 1.6; color: #333; }
        .content { padding: 0 10px; }
        .document-title { text-align: center; margin: 20px 0; }
        .document-title h2 { color: #e65100; margin: 0; font-size: 16px; text-transform: uppercase; }
        .document-body { margin: 15px 0; text-align: justify; }
        .document-body p { margin: 5px 0; }
        .motif-box { background: #fff3e0; border: 1px solid #ffe0b2; border-left: 4px solid #e65100; padding: 10px; margin: 15px 0; }
        .signature-block { margin-top: 40px; }
        .signature-line { margin-top: 40px; }
        .signature-line span { border-top: 1px solid #333; padding-top: 5px; display: inline-block; width: 250px; text-align: center; }
    </style>
</head>
<body>
    @include('pdfs.documents._header')
    <div class="content">
        <div class="document-title">
            <h2>Lettre d'Avertissement</h2>
        </div>

        <div class="document-body">
            <p><strong>Objet :</strong> Avertissement</p>
            <br>
            <p>Madame, Monsieur,</p>
            <br>
            <p>Nous avons constaté les faits suivants qui appellent de notre part les observations ci-après :</p>
        </div>

        <div class="motif-box">
            <p>{{ $data['motif'] ?? '[Motif de l\'avertissement]' }}</p>
        </div>

        <div class="document-body">
            <p>Ces faits constituent un manquement à vos obligations professionnelles et au règlement intérieur de l'entreprise.</p>
            <br>
            <p>En conséquence, nous vous notifions par la présente un <strong>avertissement</strong> et vous demandons de bien vouloir vous conformer strictement à vos obligations à l'avenir.</p>
            <br>
            <p>En cas de récidive, nous pourrions être amenés à envisager des sanctions plus graves, pouvant aller jusqu'au licenciement.</p>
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
