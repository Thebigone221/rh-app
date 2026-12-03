<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lettre de Promotion - {{ $employe->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; line-height: 1.6; color: #333; }
        .content { padding: 0 10px; }
        .document-title { text-align: center; margin: 20px 0; }
        .document-title h2 { color: #2e7d32; margin: 0; font-size: 16px; text-transform: uppercase; }
        .document-body { margin: 15px 0; text-align: justify; }
        .document-body p { margin: 5px 0; }
        .info-block { background: #e8f5e9; border: 1px solid #c8e6c9; border-left: 4px solid #2e7d32; padding: 10px; margin: 15px 0; }
        .signature-block { margin-top: 40px; }
        .signature-line { margin-top: 40px; }
        .signature-line span { border-top: 1px solid #333; padding-top: 5px; display: inline-block; width: 250px; text-align: center; }
    </style>
</head>
<body>
    @include('pdfs.documents._header')
    <div class="content">
        <div class="document-title">
            <h2>Lettre de Promotion</h2>
        </div>

        <div class="document-body">
            <p><strong>Objet :</strong> Notification de promotion</p>
            <br>
            <p>Madame, Monsieur,</p>
            <br>
            <p>Nous avons le plaisir de vous informer de votre <strong>promotion</strong> au sein de notre société.</p>
            <br>
            <p>En reconnaissance de vos compétences et de votre engagement, nous avons décidé de vous confier de nouvelles responsabilités.</p>
        </div>

        <div class="info-block">
            <table>
                <tr><td><strong>Poste actuel :</strong></td><td>{{ $employe->poste }}</td></tr>
                <tr><td><strong>Nouveau poste :</strong></td><td>{{ $data['nouveau_poste'] ?? '[Nouveau poste]' }}</td></tr>
                <tr><td><strong>Date d'effet :</strong></td><td>{{ $data['date_effet'] ?? now()->format('d/m/Y') }}</td></tr>
                @if(!empty($data['nouveau_salaire']))
                <tr><td><strong>Nouveau salaire :</strong></td><td>{{ number_format($data['nouveau_salaire'], 0, ',', ' ') }} FCFA</td></tr>
                @endif
            </table>
        </div>

        <div class="document-body">
            <p><strong>Motif de la promotion :</strong></p>
            <p><em>{{ $data['motif'] ?? '[Motif de la promotion]' }}</em></p>
            <br>
            <p>Nous vous renouvelons toute notre confiance pour l'exercice de vos nouvelles fonctions et vous prions d'agréer, Madame, Monsieur, l'expression de nos sincères félicitations.</p>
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
